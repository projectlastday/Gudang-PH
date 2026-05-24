from __future__ import annotations

import re
import sqlite3
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
SQLITE_PATH = ROOT / "database" / "database.sqlite"
OUTPUT_PATH = ROOT / "database" / "gudang_ph_mysql.sql"
DB_NAME = "gudang_ph"


def q(name: str) -> str:
    return "`" + str(name).replace("`", "``") + "`"


def normalize_default(val):
    if val is None:
        return None
    s = str(val)
    if s.upper() == "NULL":
        return None
    if s.startswith("'") and s.endswith("'"):
        return s
    if s.startswith('"') and s.endswith('"'):
        return "'" + s[1:-1].replace("'", "''") + "'"
    if re.fullmatch(r"-?\d+(\.\d+)?", s):
        return s
    if s.upper() in {"CURRENT_TIMESTAMP", "CURRENT_DATE", "CURRENT_TIME"}:
        return s.upper()
    return "'" + s.replace("'", "''") + "'"


def sql_value(v):
    if v is None:
        return "NULL"
    if isinstance(v, bytes):
        return "0x" + v.hex()
    if isinstance(v, (int, float)):
        return str(v)
    return "'" + str(v).replace("\\", "\\\\").replace("'", "''") + "'"


def sqlite_decl_to_mysql(col_type: str, *, pk: bool = False) -> str:
    t = (col_type or "").lower().strip()

    if pk and t in {"integer", "int", "bigint", ""}:
        return "BIGINT UNSIGNED"
    if "tinyint(1)" in t:
        return "TINYINT(1)"
    if t in {"integer", "int"}:
        return "INT"
    if "bigint" in t:
        return "BIGINT"
    if "varchar" in t:
        m = re.search(r"varchar\((\d+)\)", t)
        return f"VARCHAR({m.group(1)})" if m else "VARCHAR(255)"
    if t == "varchar":
        return "VARCHAR(255)"
    if "char(" in t:
        return t.upper()
    if "datetime" in t:
        return "DATETIME"
    if t == "date":
        return "DATE"
    if t == "text":
        return "TEXT"
    if t == "blob":
        return "LONGBLOB"
    if t in {"real", "float", "double"}:
        return "DOUBLE"
    if t.startswith("decimal") or t.startswith("numeric"):
        return t.upper()
    return "TEXT"


def main() -> None:
    conn = sqlite3.connect(SQLITE_PATH)
    conn.row_factory = sqlite3.Row
    cur = conn.cursor()

    cur.execute("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")
    tables = [r[0] for r in cur.fetchall()]

    table_meta: dict[str, dict] = {}
    for table in tables:
        cur.execute(f"PRAGMA table_info({q(table)})")
        cols = cur.fetchall()

        cur.execute(f"PRAGMA foreign_key_list({q(table)})")
        fk_rows = cur.fetchall()
        fk_groups: dict[int, list] = {}
        for fk in fk_rows:
            fk_groups.setdefault(fk["id"], []).append(fk)

        table_meta[table] = {
            "columns": cols,
            "fk_groups": fk_groups,
        }

    # referenced PK types
    pk_types: dict[tuple[str, str], str] = {}
    for table, meta in table_meta.items():
        for col in meta["columns"]:
            if col["pk"]:
                pk_types[(table, col["name"])] = sqlite_decl_to_mysql(col["type"], pk=True)

    lines: list[str] = []
    lines.append("-- Gudang PH MySQL import file")
    lines.append("-- Generated from SQLite database")
    lines.append("SET NAMES utf8mb4;")
    lines.append("SET FOREIGN_KEY_CHECKS = 0;")
    lines.append(f"CREATE DATABASE IF NOT EXISTS {q(DB_NAME)} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;")
    lines.append(f"USE {q(DB_NAME)};")
    lines.append("")

    for table in tables:
        lines.append(f"DROP TABLE IF EXISTS {q(table)};")
    lines.append("")

    for table in tables:
        meta = table_meta[table]
        cols = meta["columns"]
        fk_groups = meta["fk_groups"]

        fk_type_overrides: dict[str, str] = {}
        for _, group in fk_groups.items():
            for fk in group:
                ref_type = pk_types.get((fk["table"], fk["to"]))
                if ref_type:
                    fk_type_overrides[fk["from"]] = ref_type

        col_defs = []
        pk_cols = []
        auto_inc_col = None
        for col in cols:
            name = col["name"]
            declared = fk_type_overrides.get(name) or sqlite_decl_to_mysql(col["type"], pk=bool(col["pk"]))
            nullable = " NOT NULL" if col["notnull"] or col["pk"] else " NULL"

            if col["pk"]:
                pk_cols.append(name)
                if (col["type"] or "").lower().strip() in {"integer", "int", "bigint", ""} and col["pk"] == 1:
                    auto_inc_col = name

            default = normalize_default(col["dflt_value"])
            default_sql = f" DEFAULT {default}" if default is not None and name != auto_inc_col else ""
            extra = " AUTO_INCREMENT" if name == auto_inc_col else ""
            col_defs.append(f"  {q(name)} {declared}{nullable}{default_sql}{extra}")

        cur.execute(f"PRAGMA index_list({q(table)})")
        indexes = cur.fetchall()
        index_defs = []
        for idx in indexes:
            idx_name = idx["name"]
            if idx["origin"] == "pk":
                continue
            cur.execute(f"PRAGMA index_info({q(idx_name)})")
            idx_cols = [q(r["name"]) for r in cur.fetchall()]
            if not idx_cols:
                continue
            kind = "UNIQUE KEY" if idx["unique"] else "KEY"
            index_defs.append(f"  {kind} {q(idx_name)} ({', '.join(idx_cols)})")

        fk_defs = []
        for _, group in sorted(fk_groups.items()):
            group = sorted(group, key=lambda r: r["seq"])
            ref_table = group[0]["table"]
            from_cols = ", ".join(q(r["from"]) for r in group)
            to_cols = ", ".join(q(r["to"]) for r in group)
            on_delete = (group[0]["on_delete"] or "NO ACTION").upper()
            on_update = (group[0]["on_update"] or "NO ACTION").upper()
            fk_name = f"{table}_{'_'.join(r['from'] for r in group)}_foreign"
            clause = f"  CONSTRAINT {q(fk_name)} FOREIGN KEY ({from_cols}) REFERENCES {q(ref_table)} ({to_cols})"
            if on_delete != "NO ACTION":
                clause += f" ON DELETE {on_delete}"
            if on_update != "NO ACTION":
                clause += f" ON UPDATE {on_update}"
            fk_defs.append(clause)

        parts = col_defs[:]
        if pk_cols:
            parts.append(f"  PRIMARY KEY ({', '.join(q(c) for c in pk_cols)})")
        parts.extend(index_defs)
        parts.extend(fk_defs)

        lines.append(f"CREATE TABLE {q(table)} (")
        lines.append(",\n".join(parts))
        lines.append(") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;")
        lines.append("")

        cur.execute(f"SELECT * FROM {q(table)}")
        rows = cur.fetchall()
        if rows:
            col_names = [q(c["name"]) for c in cols]
            lines.append(f"INSERT INTO {q(table)} ({', '.join(col_names)}) VALUES")
            values = []
            for row in rows:
                vals = ", ".join(sql_value(row[c["name"]]) for c in cols)
                values.append(f"  ({vals})")
            lines.append(",\n".join(values) + ";")
            lines.append("")

    lines.append("SET FOREIGN_KEY_CHECKS = 1;")
    OUTPUT_PATH.write_text("\n".join(lines), encoding="utf-8")
    print(f"Wrote {OUTPUT_PATH}")


if __name__ == "__main__":
    main()
