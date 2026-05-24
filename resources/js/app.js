import "./bootstrap";
import "./dashboard";

window.initRichAutocomplete = function (root = document) {
    const inputs = root.querySelectorAll("[data-rich-autocomplete]");

    inputs.forEach(function (input) {
        if (
            input.dataset.richAutocompleteReady === "true" ||
            input.hasAttribute("readonly")
        ) {
            return;
        }

        const listId = input.getAttribute("data-rich-autocomplete");
        const datalist = listId ? document.getElementById(listId) : null;
        const wrapper = input.closest(".relative");
        const hiddenInput = input
            .closest("label")
            ?.querySelector('input[type="hidden"]');

        if (!datalist || !wrapper) {
            return;
        }

        input.dataset.richAutocompleteReady = "true";
        input.setAttribute("autocomplete", "off");
        wrapper.classList.add("rich-autocomplete-host");

        let options = [];
        const buildOptions = function () {
            options = Array.from(datalist.querySelectorAll("option")).map(
                function (option) {
                    const value = option.value || "";
                    const label = option.getAttribute("label") || "";
                    const prefix = value ? `${value} — ` : "";

                    return {
                        value,
                        meta: label.startsWith(prefix)
                            ? label.slice(prefix.length)
                            : label,
                        optionId:
                            option.getAttribute("data-id") ||
                            option.getAttribute("data-barang-id") ||
                            "",
                    };
                },
            );
        };

        buildOptions();

        const emptyMessage = function () {
            const explicit = input.getAttribute("data-empty-message");
            if (explicit) {
                return explicit;
            }

            const context =
                `${listId || ""} ${input.name || ""} ${input.id || ""} ${input.placeholder || ""}`.toLocaleLowerCase(
                    "id-ID",
                );

            if (context.includes("kategori")) {
                return "Kategori tidak ditemukan.";
            }

            if (context.includes("ruangan")) {
                return "Ruangan tidak ditemukan.";
            }

            if (
                context.includes("akun") ||
                context.includes("pic") ||
                context.includes("user") ||
                context.includes("pelaku") ||
                context.includes("target")
            ) {
                return "Akun tidak ditemukan.";
            }

            return "Barang tidak ditemukan.";
        };

        const panel = document.createElement("div");
        panel.className = "rich-autocomplete hidden";
        wrapper.appendChild(panel);

        let activeIndex = -1;
        let currentResults = [];

        function syncHiddenValue(selectedValue = "") {
            if (!hiddenInput) {
                return;
            }

            const exact = options.find(function (item) {
                return item.value === selectedValue;
            });

            hiddenInput.value = exact?.optionId || "";
        }

        function closePanel() {
            panel.classList.add("hidden");
            activeIndex = -1;
        }

        function openPanel() {
            if (!currentResults.length) {
                closePanel();
                return;
            }

            panel.classList.remove("hidden");
        }

        function renderResults(results) {
            currentResults = results;
            panel.innerHTML = "";
            panel.scrollTop = 0;

            if (!currentResults.length) {
                const empty = document.createElement("div");
                empty.className = "rich-autocomplete__empty";
                empty.textContent = emptyMessage();
                panel.appendChild(empty);
                panel.classList.remove("hidden");
                activeIndex = -1;
                return;
            }

            currentResults.forEach(function (item, index) {
                const button = document.createElement("button");
                button.type = "button";
                button.className = "rich-autocomplete__option";

                if (index === activeIndex) {
                    button.classList.add("rich-autocomplete__option--active");
                }

                const title = document.createElement("span");
                title.className = "rich-autocomplete__title";
                title.textContent = item.value;

                const meta = document.createElement("span");
                meta.className = "rich-autocomplete__meta";
                meta.textContent = item.meta;

                button.appendChild(title);
                if (item.meta) {
                    button.appendChild(meta);
                }

                button.addEventListener("mousedown", function (event) {
                    event.preventDefault();
                    input.value = item.value;
                    syncHiddenValue(item.value);
                    input.dispatchEvent(new Event("input", { bubbles: true }));
                    input.dispatchEvent(new Event("change", { bubbles: true }));
                    closePanel();
                });

                panel.appendChild(button);
            });

            openPanel();
        }

        function updateResults() {
            buildOptions();
            const query = input.value.trim().toLocaleLowerCase("id-ID");
            syncHiddenValue(input.value.trim());

            const ranked = options
                .map(function (item, index) {
                    const value = item.value.toLocaleLowerCase("id-ID");
                    const startsAt = value.indexOf(query);
                    const startsWith = startsAt === 0;
                    const contains = startsAt > 0;

                    return {
                        ...item,
                        index,
                        rank: !query ? 0 : startsWith ? 0 : contains ? 1 : 2,
                        startsAt:
                            startsAt === -1
                                ? Number.MAX_SAFE_INTEGER
                                : startsAt,
                    };
                })
                .filter(function (item) {
                    return !query || item.rank < 2;
                })
                .sort(function (a, b) {
                    if (!query) {
                        return a.value.localeCompare(b.value, "id-ID");
                    }

                    if (a.rank !== b.rank) {
                        return a.rank - b.rank;
                    }

                    if (a.startsAt !== b.startsAt) {
                        return a.startsAt - b.startsAt;
                    }

                    if (a.value.length !== b.value.length) {
                        return a.value.length - b.value.length;
                    }

                    return (
                        a.value
                            .toLocaleLowerCase("id-ID")
                            .localeCompare(
                                b.value.toLocaleLowerCase("id-ID"),
                            ) || a.index - b.index
                    );
                })
                .map(function ({ index, rank, startsAt, ...item }) {
                    return item;
                });

            activeIndex = ranked.length ? 0 : -1;
            renderResults(ranked);
        }

        input.addEventListener("focus", updateResults);
        input.addEventListener("click", updateResults);
        input.addEventListener("input", updateResults);
        input.addEventListener("keydown", function (event) {
            if (panel.classList.contains("hidden") || !currentResults.length) {
                return;
            }

            if (event.key === "ArrowDown") {
                event.preventDefault();
                activeIndex = Math.min(
                    activeIndex + 1,
                    currentResults.length - 1,
                );
                renderResults(currentResults);
                return;
            }

            if (event.key === "ArrowUp") {
                event.preventDefault();
                activeIndex = Math.max(activeIndex - 1, 0);
                renderResults(currentResults);
                return;
            }

            if (event.key === "Enter") {
                event.preventDefault();

                if (currentResults[activeIndex]) {
                    input.value = currentResults[activeIndex].value;
                    syncHiddenValue(currentResults[activeIndex].value);
                    input.dispatchEvent(new Event("input", { bubbles: true }));
                    input.dispatchEvent(new Event("change", { bubbles: true }));
                }

                closePanel();
                return;
            }

            if (event.key === "Escape") {
                closePanel();
            }
        });

        input.addEventListener("blur", function () {
            window.setTimeout(closePanel, 120);
        });
    });
};

window.initSmartDatalist = function (root = document) {
    const inputs = root.querySelectorAll("input[list]");

    inputs.forEach(function (input) {
        if (input.dataset.smartDatalistReady === "true") {
            return;
        }

        const listId = input.getAttribute("list");
        const datalist = listId ? document.getElementById(listId) : null;

        if (!datalist) {
            return;
        }

        input.dataset.smartDatalistReady = "true";

        const originalOptions = Array.from(
            datalist.querySelectorAll("option"),
        ).map(function (option) {
            const dataAttrs = {};
            Array.from(option.attributes).forEach(function (attr) {
                if (attr.name.startsWith("data-")) {
                    dataAttrs[attr.name] = attr.value;
                }
            });

            return {
                value: option.value,
                label: option.getAttribute("label") || "",
                text: option.textContent || "",
                dataAttrs,
            };
        });

        function renderOptions(options) {
            datalist.innerHTML = "";

            options.forEach(function (item) {
                const option = document.createElement("option");
                option.value = item.value;

                if (item.label) {
                    option.setAttribute("label", item.label);
                }

                if (item.text) {
                    option.textContent = item.text;
                }

                if (item.dataAttrs) {
                    Object.entries(item.dataAttrs).forEach(function ([
                        name,
                        value,
                    ]) {
                        option.setAttribute(name, value);
                    });
                }

                datalist.appendChild(option);
            });
        }

        input.addEventListener("input", function () {
            const query = input.value.trim().toLocaleLowerCase("id-ID");

            if (!query) {
                renderOptions(originalOptions);
                return;
            }

            const ranked = originalOptions
                .map(function (item, index) {
                    const value = item.value.toLocaleLowerCase("id-ID");
                    const startsAt = value.indexOf(query);
                    const startsWith = startsAt === 0;
                    const contains = startsAt > 0;

                    return {
                        ...item,
                        index,
                        rank: startsWith ? 0 : contains ? 1 : 2,
                        startsAt:
                            startsAt === -1
                                ? Number.MAX_SAFE_INTEGER
                                : startsAt,
                    };
                })
                .sort(function (a, b) {
                    if (!query) {
                        return a.value.localeCompare(b.value, "id-ID");
                    }

                    if (a.rank !== b.rank) {
                        return a.rank - b.rank;
                    }

                    if (a.startsAt !== b.startsAt) {
                        return a.startsAt - b.startsAt;
                    }

                    if (a.value.length !== b.value.length) {
                        return a.value.length - b.value.length;
                    }

                    return (
                        a.value
                            .toLocaleLowerCase("id-ID")
                            .localeCompare(
                                b.value.toLocaleLowerCase("id-ID"),
                            ) || a.index - b.index
                    );
                })
                .map(function ({ index, rank, startsAt, ...item }) {
                    return item;
                });

            renderOptions(ranked);
        });
    });
};

window.initAutoFilterForms = function (root = document) {
    const forms = root.querySelectorAll(
        'form.filter-panel[method="GET"], form.filter-panel[method="get"]',
    );

    if (!window.__autoFilterDelegationReady) {
        window.__autoFilterDelegationReady = true;

        document.addEventListener(
            "submit",
            function (event) {
                const form = event.target?.closest?.(
                    'form.filter-panel[method="GET"], form.filter-panel[method="get"]',
                );
                if (!form || form.dataset.autoFilterReady !== "true") {
                    return;
                }

                const submitter = event.submitter || null;
                if (submitter && submitter.form === form) {
                    form.__autoFilterSubmitter = {
                        name: submitter.getAttribute("name") || "",
                        value: submitter.getAttribute("value") || "",
                    };
                }

                event.preventDefault();
                const handler = form.__autoFilterRefresh;
                if (typeof handler === "function") {
                    handler(
                        document.activeElement instanceof HTMLElement
                            ? document.activeElement
                            : null,
                    );
                }
            },
            true,
        );
    }

    function escapeSelectorValue(value) {
        if (window.CSS && typeof window.CSS.escape === "function") {
            return window.CSS.escape(value);
        }

        return String(value).replace(/(["\\])/g, "\\$1");
    }

    forms.forEach(function (form) {
        if (form.dataset.autoFilterReady === "true") {
            return;
        }

        form.dataset.autoFilterReady = "true";

        let timeoutId = null;
        let requestId = 0;
        let activeController = null;
        let lastSubmitter = null;

        function buildUrl() {
            const action =
                form.getAttribute("action") || window.location.pathname;
            const params = new URLSearchParams();
            const formData = new FormData(form);

            formData.forEach(function (value, key) {
                const normalized =
                    typeof value === "string" ? value.trim() : value;

                if (
                    normalized === "" ||
                    normalized === null ||
                    normalized === undefined
                ) {
                    return;
                }

                params.append(key, normalized);
            });

            if (lastSubmitter && lastSubmitter.name) {
                params.set(lastSubmitter.name, lastSubmitter.value || "");
            }

            const query = params.toString();
            return query ? `${action}?${query}` : action;
        }

        async function refreshSection(activeField = null) {
            const section = form.closest("section");
            const targetSelector =
                form.getAttribute("data-auto-filter-target") || "";
            const updateTarget = targetSelector
                ? section?.querySelector(targetSelector) ||
                  document.querySelector(targetSelector)
                : section;

            if (
                !section ||
                !updateTarget ||
                !window.fetch ||
                !window.DOMParser
            ) {
                return;
            }

            const currentRequestId = ++requestId;
            const url = buildUrl();
            const focusState = activeField
                ? {
                      id: activeField.id || "",
                      name: activeField.getAttribute("name") || "",
                      selectionStart:
                          typeof activeField.selectionStart === "number"
                              ? activeField.selectionStart
                              : null,
                      selectionEnd:
                          typeof activeField.selectionEnd === "number"
                              ? activeField.selectionEnd
                              : null,
                  }
                : null;

            if (activeController) {
                activeController.abort();
            }

            activeController = new AbortController();
            updateTarget.classList.add("pointer-events-none", "opacity-80");

            try {
                const response = await window.fetch(url, {
                    headers: {
                        "X-Requested-With": "XMLHttpRequest",
                    },
                    signal: activeController.signal,
                });

                if (!response.ok) {
                    throw new Error("Auto filter request failed.");
                }

                const html = await response.text();

                if (currentRequestId !== requestId) {
                    return;
                }

                const parsed = new window.DOMParser().parseFromString(
                    html,
                    "text/html",
                );
                const incomingTarget = targetSelector
                    ? parsed.querySelector(targetSelector)
                    : parsed.querySelector("section");

                if (!incomingTarget) {
                    return;
                }

                updateTarget.innerHTML = incomingTarget.innerHTML;
                window.history.replaceState({}, "", url);
                window.initPageEnhancements?.(updateTarget);
                window.initTableTruncateControls?.(updateTarget);

                if (focusState) {
                    let nextField = null;

                    if (focusState.id) {
                        nextField = document.querySelector(
                            `#${escapeSelectorValue(focusState.id)}`,
                        );
                    }

                    if (!nextField && focusState.name) {
                        nextField =
                            form.querySelector(
                                `[name="${escapeSelectorValue(focusState.name)}"]`,
                            ) ||
                            document.querySelector(
                                `[name="${escapeSelectorValue(focusState.name)}"]`,
                            );
                    }

                    if (nextField && typeof nextField.focus === "function") {
                        nextField.focus({ preventScroll: true });

                        if (
                            typeof nextField.setSelectionRange === "function" &&
                            focusState.selectionStart !== null &&
                            focusState.selectionEnd !== null
                        ) {
                            nextField.setSelectionRange(
                                focusState.selectionStart,
                                focusState.selectionEnd,
                            );
                        }
                    }
                }
            } catch (error) {
                if (error.name === "AbortError") {
                    return;
                }

                console.error("Auto filter refresh failed:", error);
            } finally {
                if (currentRequestId === requestId) {
                    updateTarget.classList.remove(
                        "pointer-events-none",
                        "opacity-80",
                    );
                }
            }
        }

        function scheduleSubmit(delay = 350, activeField = null) {
            window.clearTimeout(timeoutId);
            timeoutId = window.setTimeout(function () {
                refreshSection(activeField);
            }, delay);
        }

        form.__autoFilterRefresh = function (activeField = null) {
            lastSubmitter = form.__autoFilterSubmitter || null;
            refreshSection(activeField);
            form.__autoFilterSubmitter = null;
        };

        form.querySelectorAll("input, select, textarea").forEach(
            function (field) {
                if (field.closest(".column-visibility-panel")) {
                    return;
                }

                const type = (field.getAttribute("type") || "").toLowerCase();

                if (
                    ["hidden", "submit", "button", "reset", "file"].includes(
                        type,
                    )
                ) {
                    return;
                }

                if (
                    field.hasAttribute("readonly") ||
                    field.hasAttribute("disabled")
                ) {
                    return;
                }

                field.addEventListener("change", function () {
                    const isInstantField =
                        ["checkbox", "radio", "date"].includes(type) ||
                        field.tagName === "SELECT";
                    scheduleSubmit(isInstantField ? 0 : 250, field);
                });

                if (
                    ["checkbox", "radio", "date"].includes(type) ||
                    field.tagName === "SELECT"
                ) {
                    return;
                }

                field.addEventListener("input", function () {
                    scheduleSubmit(900, field);
                });

                field.addEventListener("keydown", function (event) {
                    if (event.key !== "Enter") {
                        return;
                    }

                    event.preventDefault();
                    scheduleSubmit(0, field);
                });
            },
        );
    });
};

window.initBarangKeluarAjaxFilter = function (root = document) {
    if (!window.fetch || !window.DOMParser) return;

    const forms = root.querySelectorAll(
        'form[data-ajax-filter="barang-keluar"]',
    );

    forms.forEach(function (form) {
        if (form.dataset.ajaxFilterReady === "true") return;
        form.dataset.ajaxFilterReady = "true";

        let timeoutId = null;
        let activeController = null;

        const buildUrl = function () {
            const action =
                form.getAttribute("action") || window.location.pathname;
            const params = new URLSearchParams();
            const formData = new FormData(form);
            formData.forEach(function (value, key) {
                if (value === null || value === undefined) return;
                const normalized =
                    typeof value === "string" ? value.trim() : value;
                if (normalized === "") return;
                params.append(key, normalized);
            });
            const query = params.toString();
            return query ? `${action}?${query}` : action;
        };

        const refresh = async function () {
            const target = document.querySelector("#barang-keluar-table-area");
            if (!target) return;

            if (activeController) activeController.abort();
            activeController = new AbortController();
            target.classList.add("pointer-events-none", "opacity-80");

            try {
                const url = buildUrl();
                const response = await fetch(url, {
                    headers: { "X-Requested-With": "XMLHttpRequest" },
                    signal: activeController.signal,
                });

                if (!response.ok) return;
                const html = await response.text();
                const parsed = new DOMParser().parseFromString(
                    html,
                    "text/html",
                );
                const incoming = parsed.querySelector(
                    "#barang-keluar-table-area",
                );
                if (!incoming) return;

                target.innerHTML = incoming.innerHTML;
                window.history.replaceState({}, "", url);
                window.initPageEnhancements?.(target);
                window.initTableTruncateControls?.(target);
            } catch (error) {
                if (error?.name !== "AbortError") {
                    console.error("Barang keluar filter AJAX failed:", error);
                }
            } finally {
                target.classList.remove("pointer-events-none", "opacity-80");
            }
        };

        form.addEventListener("submit", function (event) {
            event.preventDefault();
            refresh();
        });

        form.querySelectorAll("input, select, textarea").forEach(
            function (field) {
                const type = (field.getAttribute("type") || "").toLowerCase();
                if (
                    ["hidden", "submit", "button", "reset", "file"].includes(
                        type,
                    )
                )
                    return;
                if (
                    field.hasAttribute("readonly") ||
                    field.hasAttribute("disabled") ||
                    field.hasAttribute("data-local-filter-only")
                )
                    return;

                field.addEventListener("change", function () {
                    clearTimeout(timeoutId);
                    timeoutId = setTimeout(
                        refresh,
                        ["checkbox", "radio", "date"].includes(type) ||
                            field.tagName === "SELECT"
                            ? 0
                            : 250,
                    );
                });

                if (
                    ["checkbox", "radio", "date"].includes(type) ||
                    field.tagName === "SELECT"
                )
                    return;
                field.addEventListener("input", function () {
                    clearTimeout(timeoutId);
                    const wait = field.hasAttribute("data-immediate-filter")
                        ? 0
                        : 500;
                    timeoutId = setTimeout(refresh, wait);
                });
            },
        );
    });
};

window.initRuanganFilterMultiPickers = function (root = document) {
    const pickers = root.querySelectorAll("[data-ruangan-filter-multi]");

    pickers.forEach(function (picker) {
        if (picker.dataset.ruanganFilterReady === "true") return;
        picker.dataset.ruanganFilterReady = "true";

        const summary = picker.querySelector("[data-ruangan-filter-summary]");
        const options = Array.from(
            picker.querySelectorAll("[data-ruangan-filter-option]"),
        );
        const searchInput = picker.querySelector(
            "[data-ruangan-filter-search]",
        );
        const form = picker.closest("form");
        const tanpaRuangan = form?.querySelector('input[name="tanpa_ruangan"]');

        const renderSummary = function () {
            if (!summary) return;
            const selected = options
                .filter((option) => option.checked)
                .map(
                    (option) =>
                        option
                            .closest(".secondary-room-option")
                            ?.querySelector("[data-ruangan-filter-name]")
                            ?.textContent?.trim() || "",
                )
                .filter(Boolean);

            summary.innerHTML = "";

            if (!selected.length) {
                summary.textContent = "Pilih satu atau lebih ruangan...";
                return;
            }

            selected.forEach(function (name) {
                const chip = document.createElement("span");
                chip.className = "secondary-room-selected__chip";
                chip.textContent = name;
                summary.appendChild(chip);
            });
        };

        const applyOptionFilter = function () {
            const keyword = (searchInput?.value || "").trim().toLowerCase();
            options.forEach((option) => {
                const row = option.closest(".secondary-room-option");
                if (!row) return;
                const name =
                    row
                        .querySelector("[data-ruangan-filter-name]")
                        ?.textContent?.trim()
                        .toLowerCase() || "";
                row.style.display =
                    Boolean(keyword) && !name.includes(keyword) ? "none" : "";
            });
        };

        options.forEach((option) => {
            option.addEventListener("change", function () {
                if (option.checked && tanpaRuangan) {
                    tanpaRuangan.checked = false;
                }
                renderSummary();
            });
        });

        if (tanpaRuangan) {
            tanpaRuangan.addEventListener("change", function () {
                if (!tanpaRuangan.checked) {
                    return;
                }

                options.forEach((option) => {
                    option.checked = false;
                });
                renderSummary();
            });
        }

        searchInput?.addEventListener("input", applyOptionFilter);

        applyOptionFilter();
        searchInput?.addEventListener("change", applyOptionFilter);
        renderSummary();
    });
};

window.initInlineTogglePanels = function (root = document) {
    const buttons = root.querySelectorAll("[data-toggle-target]");

    buttons.forEach(function (button) {
        if (button.dataset.toggleReady === "true") {
            return;
        }

        const targetSelector = button.getAttribute("data-toggle-target");
        const panel = targetSelector
            ? root.querySelector(targetSelector) ||
              document.querySelector(targetSelector)
            : null;

        if (!panel) {
            return;
        }

        button.dataset.toggleReady = "true";

        function setOpen(isOpen, options = {}) {
            panel.classList.toggle("hidden", !isOpen);
            button.setAttribute("aria-expanded", isOpen ? "true" : "false");

            const openText =
                button.getAttribute("data-toggle-open-text") || "Tutup";
            const closedText =
                button.getAttribute("data-toggle-closed-text") || "Tambah";
            button.textContent = isOpen ? openText : closedText;

            if (isOpen && options.focus !== false) {
                const firstField = panel.querySelector(
                    'input:not([type="hidden"]):not([disabled]), textarea:not([disabled]), select:not([disabled])',
                );

                window.requestAnimationFrame(function () {
                    firstField?.focus({ preventScroll: true });
                });
            }
        }

        button.addEventListener("click", function () {
            const isOpen = !panel.classList.contains("hidden");
            setOpen(!isOpen);
        });

        panel
            .querySelectorAll(
                "[data-kategori-toggle-close], [data-toggle-close]",
            )
            .forEach(function (closeButton) {
                closeButton.addEventListener("click", function () {
                    setOpen(false, { focus: false });
                });
            });

        setOpen(!panel.classList.contains("hidden"), { focus: false });
    });
};

window.initTableTruncateControls = function (root = document) {
    const tableWraps = Array.from(root.querySelectorAll(".brand-table-wrap")).filter(
        (wrap) => !wrap.matches('[data-no-pagination="true"]'),
    );
    if (!tableWraps.length) return;

    const storageKey = "gudangph-table-rows-per-page";
    const savedRaw = window.localStorage.getItem(storageKey);
    const saved = Number.parseInt(savedRaw || "", 10);
    const hasSavedRowsPerPage =
        savedRaw !== null && Number.isFinite(saved) && saved >= 0;
    const defaultRowsPerPage = hasSavedRowsPerPage ? saved : 10;

    const renderToolbar = (toolbar) => {
        if (!toolbar) return;

        const wrap = toolbar.previousElementSibling?.matches(
            ".brand-table-wrap",
        )
            ? toolbar.previousElementSibling
            : toolbar.parentElement?.querySelector(".brand-table-wrap");
        const table = wrap?.querySelector(".brand-table");
        const input = toolbar.querySelector(".table-truncate-toolbar__input");
        const prevButton = toolbar.querySelector("[data-page-prev]");
        const nextButton = toolbar.querySelector("[data-page-next]");
        const pageLabel = toolbar.querySelector("[data-page-label]");
        if (!table || !input || !prevButton || !nextButton || !pageLabel)
            return;

        const rows = Array.from(table.querySelectorAll("tbody tr"));
        const totalRows = rows.length;
        const rowsPerPageRaw = Number.parseInt(
            toolbar.dataset.rowsPerPage ||
                input.value ||
                String(defaultRowsPerPage),
            10,
        );
        const rowsPerPage =
            Number.isFinite(rowsPerPageRaw) && rowsPerPageRaw >= 0
                ? rowsPerPageRaw
                : defaultRowsPerPage;
        const pageRaw = Number.parseInt(toolbar.dataset.currentPage || "1", 10);
        let currentPage = Number.isFinite(pageRaw) && pageRaw > 0 ? pageRaw : 1;

        if (rowsPerPage <= 0 || totalRows === 0) {
            rows.forEach((row) => {
                row.style.removeProperty("display");
                row.querySelectorAll("[data-bulk-check-item]").forEach(
                    (checkbox) => {
                        if (!checkbox.dataset.bulkOriginalDisabled) {
                            checkbox.dataset.bulkOriginalDisabled =
                                checkbox.disabled ? "true" : "false";
                        }
                        checkbox.disabled =
                            checkbox.dataset.bulkOriginalDisabled === "true";
                    },
                );
            });
            table
                .querySelectorAll("[data-bulk-check-all]")
                .forEach((master) => {
                    master.checked = false;
                });
            toolbar.dataset.currentPage = "1";
            toolbar.dataset.rowsPerPage = String(rowsPerPage);
            prevButton.disabled = true;
            nextButton.disabled = true;
            pageLabel.textContent = totalRows === 0 ? "0 / 0" : "1 / 1";
            input.value = String(rowsPerPage);
            return;
        }

        const totalPages = Math.max(1, Math.ceil(totalRows / rowsPerPage));
        currentPage = Math.min(Math.max(currentPage, 1), totalPages);
        const startIndex = (currentPage - 1) * rowsPerPage;
        const endIndex = startIndex + rowsPerPage;

        rows.forEach((row, index) => {
            const visible = index >= startIndex && index < endIndex;
            row.style.display = visible ? "" : "none";
            row.querySelectorAll("[data-bulk-check-item]").forEach(
                (checkbox) => {
                    if (!checkbox.dataset.bulkOriginalDisabled) {
                        checkbox.dataset.bulkOriginalDisabled =
                            checkbox.disabled ? "true" : "false";
                    }
                    const originallyDisabled =
                        checkbox.dataset.bulkOriginalDisabled === "true";
                    checkbox.disabled = originallyDisabled || !visible;
                    if (!visible) {
                        checkbox.checked = false;
                    }
                },
            );
        });

        table.querySelectorAll("[data-bulk-check-all]").forEach((master) => {
            master.checked = false;
        });

        toolbar.dataset.currentPage = String(currentPage);
        toolbar.dataset.rowsPerPage = String(rowsPerPage);
        prevButton.disabled = currentPage <= 1;
        nextButton.disabled = currentPage >= totalPages;
        pageLabel.textContent = `${currentPage} / ${totalPages}`;
        input.value = String(rowsPerPage);
    };

    tableWraps.forEach((wrap) => {
        const table = wrap.querySelector(".brand-table");
        if (!table) return;

        let toolbar = wrap.nextElementSibling?.matches(
            "[data-table-truncate-toolbar]",
        )
            ? wrap.nextElementSibling
            : null;

        if (!toolbar) {
            toolbar = document.createElement("div");
            toolbar.className = "table-truncate-toolbar";
            toolbar.setAttribute("data-table-truncate-toolbar", "true");
            toolbar.innerHTML = `
                <div class="table-truncate-toolbar__field">
                    <span class="table-truncate-toolbar__hint">Baris 0 = semua data</span>
                    <button type="button" class="table-truncate-toolbar__button" data-page-prev>Sebelumnya</button>
                    <input type="number" min="0" step="1" inputmode="numeric" class="table-truncate-toolbar__input" value="${defaultRowsPerPage}" aria-label="Jumlah baris, isi 0 untuk semua data">
                    <span class="table-truncate-toolbar__page" data-page-label>1 / 1</span>
                    <button type="button" class="table-truncate-toolbar__button" data-page-next>Berikutnya</button>
                </div>
            `;
            wrap.insertAdjacentElement("afterend", toolbar);
        }

        const toolbarField = toolbar.querySelector(".table-truncate-toolbar__field");
        if (toolbarField && !toolbarField.querySelector(".table-truncate-toolbar__hint")) {
            const hint = document.createElement("span");
            hint.className = "table-truncate-toolbar__hint";
            hint.textContent = "Baris 0 = semua data";
            toolbarField.insertBefore(hint, toolbarField.firstChild);
        }

        toolbar.querySelectorAll(".table-truncate-toolbar__input").forEach((input) => {
            input.setAttribute("aria-label", "Jumlah baris, isi 0 untuk semua data");
        });

        const extraToolbar = toolbar.nextElementSibling?.matches(
            "[data-table-toolbar-extra]",
        )
            ? toolbar.nextElementSibling
            : wrap.parentElement?.querySelector?.(
                  '[data-table-toolbar-extra]:not([data-toolbar-attached="true"])',
              ) ||
              (wrap.parentElement?.nextElementSibling?.matches?.(
                  '[data-table-toolbar-extra]:not([data-toolbar-attached="true"])',
              )
                  ? wrap.parentElement.nextElementSibling
                  : null);
        if (extraToolbar?.matches("[data-table-toolbar-extra]")) {
            toolbar.appendChild(extraToolbar);
            extraToolbar.setAttribute("data-toolbar-attached", "true");
        }

        if (!toolbar.dataset.rowsPerPage) {
            const fallback = Number.parseInt(
                toolbar.querySelector(".table-truncate-toolbar__input")
                    ?.value || "",
                10,
            );
            const rowsPerPage = hasSavedRowsPerPage
                ? saved
                : Number.isFinite(fallback) && fallback >= 0
                  ? fallback
                  : defaultRowsPerPage;
            toolbar.dataset.rowsPerPage = String(rowsPerPage);
        }
        if (!toolbar.dataset.currentPage) {
            toolbar.dataset.currentPage = "1";
        }

        renderToolbar(toolbar);
    });

    if (!window.__truncateDelegationReady) {
        window.__truncateDelegationReady = true;

        document.addEventListener(
            "input",
            (event) => {
                const input = event.target?.closest?.(
                    ".table-truncate-toolbar__input",
                );
                if (!input) return;
                const toolbar = input.closest("[data-table-truncate-toolbar]");
                if (!toolbar) return;
                const parsed = Number.parseInt(input.value || "0", 10);
                const rowsPerPage =
                    Number.isFinite(parsed) && parsed >= 0 ? parsed : 0;
                toolbar.dataset.rowsPerPage = String(rowsPerPage);
                toolbar.dataset.currentPage = "1";
                window.localStorage.setItem(storageKey, String(rowsPerPage));
                renderToolbar(toolbar);
            },
            true,
        );

        document.addEventListener(
            "click",
            (event) => {
                const prev = event.target?.closest?.("[data-page-prev]");
                const next = event.target?.closest?.("[data-page-next]");
                if (!prev && !next) return;

                const toolbar = (prev || next).closest(
                    "[data-table-truncate-toolbar]",
                );
                if (!toolbar) return;

                const currentPage =
                    Number.parseInt(toolbar.dataset.currentPage || "1", 10) ||
                    1;
                if (prev)
                    toolbar.dataset.currentPage = String(
                        Math.max(1, currentPage - 1),
                    );
                if (next) toolbar.dataset.currentPage = String(currentPage + 1);
                renderToolbar(toolbar);
            },
            true,
        );
    }

    if (!window.__truncateObserverReady) {
        window.__truncateObserverReady = true;
        let observerTimer = null;
        const observer = new MutationObserver(() => {
            window.clearTimeout(observerTimer);
            observerTimer = window.setTimeout(() => {
                window.initTableTruncateControls?.(document);
            }, 60);
        });
        observer.observe(document.body, { childList: true, subtree: true });

        window.addEventListener("load", () => {
            window.initTableTruncateControls?.(document);
        });
    }
};

function isBulkItemVisible(item) {
    const row = item?.closest?.("tr");
    return !row || row.style.display !== "none";
}

function visibleBulkItems(items) {
    return Array.from(items).filter(function (item) {
        return !item.disabled && isBulkItemVisible(item);
    });
}

function uncheckHiddenBulkItems(key) {
    document
        .querySelectorAll(`[data-bulk-check-item="${key}"]`)
        .forEach(function (item) {
            if (!isBulkItemVisible(item)) {
                item.checked = false;
            }
        });
}

function sanitizeBulkSelection(key, form = null) {
    const visibleIds = [];
    document
        .querySelectorAll(`[data-bulk-check-item="${key}"]`)
        .forEach(function (item) {
            if (!item.dataset.bulkOriginalDisabled) {
                item.dataset.bulkOriginalDisabled = item.disabled
                    ? "true"
                    : "false";
            }

            const originallyDisabled =
                item.dataset.bulkOriginalDisabled === "true";
            if (!isBulkItemVisible(item)) {
                item.checked = false;
                item.disabled = true;
                return;
            }

            item.disabled = originallyDisabled;
            if (!originallyDisabled) {
                visibleIds.push(item.value);
            }
        });

    if (form) {
        form.querySelectorAll('input[name="visible_ids[]"]').forEach(
            function (el) {
                el.remove();
            },
        );
        visibleIds.forEach(function (value) {
            const hidden = document.createElement("input");
            hidden.type = "hidden";
            hidden.name = "visible_ids[]";
            hidden.value = value;
            form.appendChild(hidden);
        });
    }
}

window.submitBulkCheckedIds = function (form, key) {
    if (!form || !key) return false;
    form.querySelectorAll('input[name="ids[]"]').forEach(function (el) {
        el.remove();
    });
    uncheckHiddenBulkItems(key);
    const checked = Array.from(
        document.querySelectorAll(`[data-bulk-check-item="${key}"]:checked`),
    ).filter(isBulkItemVisible);
    checked.forEach(function (el) {
        const hidden = document.createElement("input");
        hidden.type = "hidden";
        hidden.name = "ids[]";
        hidden.value = el.value;
        form.appendChild(hidden);
    });
    if (!form.querySelector('input[name="ids[]"]')) {
        alert("Pilih minimal satu data terlebih dahulu.");
        return false;
    }
    return true;
};

window.initBulkDeleteControls = function (root = document) {
    root.querySelectorAll("[data-bulk-toggle]").forEach(function (button) {
        if (button.dataset.bulkReady === "true") {
            return;
        }

        const key = button.getAttribute("data-bulk-toggle");
        const scope = button.closest('[id$="-table-area"]') || root;
        const panel =
            scope.querySelector(`[data-bulk-delete-panel="${key}"]`) ||
            document.querySelector(`[data-bulk-delete-panel="${key}"]`);
        const cells = scope.querySelectorAll(`[data-bulk-check-cell="${key}"]`);
        const master = scope.querySelector(`[data-bulk-check-all="${key}"]`);
        const items = scope.querySelectorAll(`[data-bulk-check-item="${key}"]`);
        const openText =
            button.getAttribute("data-bulk-open-text") || "Batal Hapus Massal";
        const closedText =
            button.getAttribute("data-bulk-closed-text") || "Hapus Massal";

        if (!panel) {
            return;
        }

        button.dataset.bulkReady = "true";

        function getDynamicTargets() {
            const dynamicScope = scope?.isConnected ? scope : document;
            const dynamicCells = dynamicScope.querySelectorAll(
                `[data-bulk-check-cell="${key}"]`,
            );
            const dynamicMaster = dynamicScope.querySelector(
                `[data-bulk-check-all="${key}"]`,
            );
            const dynamicItems = dynamicScope.querySelectorAll(
                `[data-bulk-check-item="${key}"]`,
            );
            const dynamicSelectableItems = visibleBulkItems(dynamicItems);

            return {
                dynamicCells,
                dynamicMaster,
                dynamicItems,
                dynamicSelectableItems,
            };
        }

        function bindDynamicHandlers() {
            const { dynamicMaster, dynamicSelectableItems } =
                getDynamicTargets();
            if (!dynamicMaster || dynamicMaster.dataset.bulkBound === "true") {
                return;
            }
            dynamicMaster.dataset.bulkBound = "true";

            dynamicMaster.addEventListener("change", function () {
                const { dynamicSelectableItems } = getDynamicTargets();
                uncheckHiddenBulkItems(key);
                dynamicSelectableItems.forEach(function (item) {
                    item.checked = dynamicMaster.checked;
                });
            });

            dynamicSelectableItems.forEach(function (item) {
                if (item.dataset.bulkBound === "true") {
                    return;
                }
                item.dataset.bulkBound = "true";
                item.addEventListener("change", function () {
                    const { dynamicMaster, dynamicSelectableItems } =
                        getDynamicTargets();
                    if (!dynamicMaster) {
                        return;
                    }
                    dynamicMaster.checked =
                        dynamicSelectableItems.length > 0 &&
                        dynamicSelectableItems.every(function (checkbox) {
                            return checkbox.checked;
                        });
                });
            });
        }

        function setOpen(open) {
            const { dynamicCells, dynamicMaster, dynamicItems } =
                getDynamicTargets();
            panel.classList.toggle("hidden", !open);
            dynamicCells.forEach(function (cell) {
                cell.classList.toggle("hidden", !open);
            });
            button.textContent = open ? openText : closedText;
            button.setAttribute("aria-expanded", open ? "true" : "false");

            if (!open) {
                if (dynamicMaster) {
                    dynamicMaster.checked = false;
                }
                dynamicItems.forEach(function (item) {
                    item.checked = false;
                });
            } else {
                bindDynamicHandlers();
            }
        }

        button.addEventListener("click", function () {
            setOpen(panel.classList.contains("hidden"));
        });

        (panel.matches?.("form")
            ? [panel]
            : Array.from(panel.querySelectorAll("form"))
        ).forEach(function (form) {
            if (form.dataset.bulkVisibleSubmitReady === "true") return;
            form.dataset.bulkVisibleSubmitReady = "true";
            form.addEventListener("submit", function () {
                sanitizeBulkSelection(key, form);
            });
        });

        setOpen(!panel.classList.contains("hidden"));
    });
};

window.initBulkActionControls = function (root = document) {
    root.querySelectorAll("[data-bulk-action-toggle]").forEach(
        function (button) {
            if (button.dataset.bulkActionReady === "true") return;
            const key = button.getAttribute("data-bulk-action-toggle");
            const targetSelector = button.getAttribute(
                "data-bulk-action-target",
            );
            const panel = targetSelector
                ? document.querySelector(targetSelector)
                : null;
            if (!key || !panel) return;

            button.dataset.bulkActionReady = "true";
            const openText =
                button.getAttribute("data-bulk-action-open-text") || "Batal";
            const closedText =
                button.getAttribute("data-bulk-action-closed-text") ||
                button.textContent;

            const getTargets = () => ({
                cells: document.querySelectorAll(
                    `[data-bulk-check-cell="${key}"]`,
                ),
                master: document.querySelector(
                    `[data-bulk-check-all="${key}"]`,
                ),
                items: document.querySelectorAll(
                    `[data-bulk-check-item="${key}"]`,
                ),
                panels: document.querySelectorAll(
                    `[data-bulk-action-panel="${key}"]`,
                ),
                buttons: document.querySelectorAll(
                    `[data-bulk-action-toggle="${key}"]`,
                ),
            });

            const bind = () => {
                const { master, items } = getTargets();
                if (master && master.dataset.bulkActionBound !== "true") {
                    master.dataset.bulkActionBound = "true";
                    master.addEventListener("change", function () {
                        uncheckHiddenBulkItems(key);
                        visibleBulkItems(getTargets().items).forEach((item) => {
                            item.checked = master.checked;
                        });
                    });
                }
                items.forEach((item) => {
                    if (item.dataset.bulkActionBound === "true") return;
                    item.dataset.bulkActionBound = "true";
                    item.addEventListener("change", function () {
                        const current = getTargets();
                        if (!current.master) return;
                        const activeItems = visibleBulkItems(current.items);
                        current.master.checked =
                            activeItems.length > 0 &&
                            activeItems.every((checkbox) => checkbox.checked);
                    });
                });
            };

            const setOpen = (open) => {
                const targets = getTargets();
                targets.panels.forEach((item) => item.classList.add("hidden"));
                targets.buttons.forEach((item) => {
                    item.textContent =
                        item.getAttribute("data-bulk-action-closed-text") ||
                        item.textContent;
                    item.setAttribute("aria-expanded", "false");
                });
                targets.cells.forEach((cell) =>
                    cell.classList.toggle("hidden", !open),
                );

                if (open) {
                    panel.classList.remove("hidden");
                    button.textContent = openText;
                    button.setAttribute("aria-expanded", "true");
                    bind();
                    return;
                }

                if (targets.master) targets.master.checked = false;
                targets.items.forEach((item) => {
                    item.checked = false;
                });
            };

            button.addEventListener("click", function () {
                setOpen(panel.classList.contains("hidden"));
            });

            (panel.matches?.("form")
                ? [panel]
                : Array.from(panel.querySelectorAll("form"))
            ).forEach(function (form) {
                if (form.dataset.bulkVisibleSubmitReady === "true") return;
                form.dataset.bulkVisibleSubmitReady = "true";
                form.addEventListener("submit", function () {
                    sanitizeBulkSelection(key, form);
                });
            });
        },
    );
};

window.initBulkRestoreControls = function (root = document) {
    root.querySelectorAll("[data-bulk-restore-toggle]").forEach(
        function (button) {
            if (button.dataset.bulkRestoreReady === "true") return;

            const key = button.getAttribute("data-bulk-restore-toggle");
            const scope = button.closest('[id$="-table-area"]') || root;
            const panel =
                scope.querySelector(`[data-bulk-restore-panel="${key}"]`) ||
                document.querySelector(`[data-bulk-restore-panel="${key}"]`);
            if (!panel) return;

            const openText =
                button.getAttribute("data-bulk-restore-open-text") ||
                "Batal Pulihkan Massal";
            const closedText =
                button.getAttribute("data-bulk-restore-closed-text") ||
                "Pulihkan Massal";
            button.dataset.bulkRestoreReady = "true";

            const getDynamicTargets = function () {
                const dynamicScope = document;
                return {
                    dynamicCells: dynamicScope.querySelectorAll(
                        `[data-bulk-check-cell="${key}"]`,
                    ),
                    dynamicMaster: dynamicScope.querySelector(
                        `[data-bulk-check-all="${key}"]`,
                    ),
                    dynamicItems: dynamicScope.querySelectorAll(
                        `[data-bulk-check-item="${key}"]`,
                    ),
                };
            };

            const bindDynamicHandlers = function () {
                const { dynamicMaster, dynamicItems } = getDynamicTargets();
                if (
                    !dynamicMaster ||
                    dynamicMaster.dataset.bulkBound === "true"
                )
                    return;
                dynamicMaster.dataset.bulkBound = "true";
                dynamicMaster.addEventListener("change", function () {
                    const { dynamicItems } = getDynamicTargets();
                    uncheckHiddenBulkItems(key);
                    visibleBulkItems(dynamicItems).forEach(function (item) {
                        item.checked = dynamicMaster.checked;
                    });
                });
                Array.from(dynamicItems).forEach(function (item) {
                    if (item.dataset.bulkBound === "true") return;
                    item.dataset.bulkBound = "true";
                    item.addEventListener("change", function () {
                        const { dynamicMaster, dynamicItems } =
                            getDynamicTargets();
                        if (!dynamicMaster) return;
                        const activeItems = visibleBulkItems(dynamicItems);
                        dynamicMaster.checked =
                            activeItems.length > 0 &&
                            activeItems.every(function (checkbox) {
                                return checkbox.checked;
                            });
                    });
                });
            };

            const setOpen = function (open) {
                const { dynamicCells, dynamicMaster, dynamicItems } =
                    getDynamicTargets();
                panel.classList.toggle("hidden", !open);
                Array.from(dynamicCells).forEach(function (cell) {
                    cell.classList.toggle("hidden", !open);
                });
                button.textContent = open ? openText : closedText;
                button.setAttribute("aria-expanded", open ? "true" : "false");
                if (!open) {
                    if (dynamicMaster) dynamicMaster.checked = false;
                    Array.from(dynamicItems).forEach(function (item) {
                        item.checked = false;
                    });
                } else {
                    bindDynamicHandlers();
                }
            };

            button.addEventListener("click", function () {
                setOpen(panel.classList.contains("hidden"));
            });

            (panel.matches?.("form")
                ? [panel]
                : Array.from(panel.querySelectorAll("form"))
            ).forEach(function (form) {
                if (form.dataset.bulkVisibleSubmitReady === "true") return;
                form.dataset.bulkVisibleSubmitReady = "true";
                form.addEventListener("submit", function () {
                    sanitizeBulkSelection(key, form);
                });
            });

            setOpen(!panel.classList.contains("hidden"));
        },
    );
};

window.initRuanganSecondaryPickers = function (root = document) {
    const forms = root.querySelectorAll("form");

    forms.forEach(function (form) {
        if (form.dataset.ruanganSecondaryReady === "true") {
            return;
        }

        const primary = form.querySelector("[data-ruangan-primary-select]");
        const primaryDisplay = form.querySelector("[data-ruangan-pic-display]");
        const secondaryOptions = Array.from(
            form.querySelectorAll("[data-ruangan-secondary-option]"),
        );
        const summary = form.querySelector("[data-ruangan-secondary-summary]");

        if (!primary || !secondaryOptions.length) {
            return;
        }

        form.dataset.ruanganSecondaryReady = "true";

        const renderSummary = function () {
            if (!summary) {
                return;
            }

            const selected = secondaryOptions
                .filter(function (option) {
                    return option.checked && !option.disabled;
                })
                .map(function (option) {
                    return (
                        option
                            .closest(".secondary-room-option")
                            ?.querySelector("[data-ruangan-secondary-name]")
                            ?.textContent?.trim() || ""
                    );
                })
                .filter(Boolean);

            summary.innerHTML = "";

            if (!selected.length) {
                summary.textContent = "Belum ada secondary dipilih";
                return;
            }

            selected.forEach(function (name) {
                const chip = document.createElement("span");
                chip.className = "secondary-room-selected__chip";
                chip.textContent = name;
                summary.appendChild(chip);
            });
        };

        const sync = function () {
            const primaryValue = primary.value || "";
            const primaryName = (primaryDisplay?.value || "")
                .trim()
                .toLowerCase();

            secondaryOptions.forEach(function (option) {
                const row = option.closest(".secondary-room-option");
                const optionName =
                    row
                        ?.querySelector("[data-ruangan-secondary-name]")
                        ?.textContent?.trim()
                        ?.toLowerCase() || "";
                const isPrimary = Boolean(
                    (primaryValue && option.value === primaryValue) ||
                    (primaryName && optionName && optionName === primaryName),
                );

                option.disabled = isPrimary;
                row?.classList.toggle("hidden", isPrimary);
                row?.setAttribute("aria-hidden", isPrimary ? "true" : "false");

                if (isPrimary) {
                    option.checked = false;
                }
            });

            renderSummary();
        };

        primary.addEventListener("change", sync);
        primaryDisplay?.addEventListener("input", sync);
        primaryDisplay?.addEventListener("change", sync);
        secondaryOptions.forEach(function (option) {
            option.addEventListener("change", renderSummary);
        });
        sync();
    });
};

window.initFilterPanelToggles = function (root = document) {
    const storagePrefix = "gudangph-filter:";
    const forms = Array.from(
        root.querySelectorAll("form.filter-panel:not([data-no-toggle])"),
    );

    forms.forEach(function (form, index) {
        if (form.dataset.filterToggleReady === "true") {
            return;
        }

        if (!form.id) {
            const action = (form.getAttribute("action") || "filter").replace(
                /[^a-z0-9]/gi,
                "-",
            );
            form.id = `filter-panel-${action}-${index}`;
        }

        form.dataset.filterToggleReady = "true";
        form.classList.add("filter-panel--collapsible");

        const storageKey =
            storagePrefix + window.location.pathname + ":" + form.id;
        const savedState = window.localStorage.getItem(storageKey);
        const collapsed =
            savedState !== null
                ? savedState === "collapsed"
                : window.innerWidth < 768;

        const toggle = document.createElement("button");
        toggle.type = "button";
        toggle.className = "filter-panel-toggle";
        toggle.setAttribute("aria-controls", form.id);

        const label = document.createElement("span");
        const icon = document.createElement("span");
        icon.className = "filter-panel-toggle__icon";
        icon.innerHTML =
            '<svg viewBox="0 0 20 20" fill="currentColor" class="h-5 w-5" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" /></svg>';
        toggle.append(label, icon);

        function setCollapsed(nextCollapsed, persist = false) {
            form.classList.toggle("filter-panel--collapsed", nextCollapsed);
            toggle.setAttribute(
                "aria-expanded",
                nextCollapsed ? "false" : "true",
            );
            label.textContent = nextCollapsed
                ? "Tampilkan Filter"
                : "Sembunyikan Filter";
            if (persist) {
                window.localStorage.setItem(
                    storageKey,
                    nextCollapsed ? "collapsed" : "open",
                );
            }
        }

        setCollapsed(collapsed, false);

        const panelScope =
            form.closest(".brand-card") || form.closest("section");
        const actionGroup =
            panelScope?.querySelector(".lg\\:justify-end") ||
            panelScope?.querySelector(".flex.justify-end");
        const actionButtons = actionGroup
            ? Array.from(
                  actionGroup.querySelectorAll(
                      "button, a, [data-toggle-target]",
                  ),
              )
            : panelScope
              ? Array.from(
                    panelScope.querySelectorAll(
                        ".brand-btn-secondary, .brand-btn-primary, [data-toggle-target]",
                    ),
                )
              : [];

        const keywords = ["tambah", "pulihkan", "ajukan"];
        const group =
            actionGroup ||
            (actionButtons.length > 0 ? actionButtons[0].parentElement : null);

        // Find the last button that matches keywords or brand-btn-primary
        const match = actionButtons
            .slice()
            .reverse()
            .find(function (btn) {
                const text = btn.textContent.toLowerCase();
                return (
                    keywords.some((k) => text.includes(k)) ||
                    btn.classList.contains("brand-btn-primary")
                );
            });

        if (match && group) {
            let target = match;
            while (
                target.parentElement &&
                target.parentElement !== group &&
                target.parentElement !== panelScope
            ) {
                target = target.parentElement;
            }
            target.insertAdjacentElement("afterend", toggle);
        } else if (group) {
            group.appendChild(toggle);
        } else {
            const wrap = document.createElement("div");
            wrap.className = "filter-panel-toggle-wrap";
            form.insertAdjacentElement("beforebegin", wrap);
            wrap.appendChild(toggle);
        }

        toggle.addEventListener("click", function () {
            setCollapsed(
                !form.classList.contains("filter-panel--collapsed"),
                true,
            );
        });
    });
};

window.initTableColumnVisibilityControls = function (root = document) {
    const storagePrefix = "gudangph-cols:";

    function getTableForForm(form) {
        const targetSelector = form.getAttribute("data-auto-filter-target");
        if (targetSelector) {
            const target = document.querySelector(targetSelector);
            const table =
                target?.querySelector(".brand-table") ||
                (target?.classList.contains("brand-table") ? target : null);
            if (table) return table;
        }

        const section = form.closest("section");
        const sectionTable = section?.querySelector(".brand-table");
        if (sectionTable) return sectionTable;

        let next = form.nextElementSibling;
        while (next) {
            const table =
                next.querySelector?.(".brand-table") ||
                (next.classList?.contains("brand-table") ? next : null);
            if (table) return table;
            next = next.nextElementSibling;
        }

        return null;
    }

    function safeParseIndices(value) {
        try {
            const parsed = JSON.parse(value || "[]");
            return Array.isArray(parsed)
                ? parsed.map(Number).filter(Number.isInteger)
                : [];
        } catch (_) {
            return [];
        }
    }

    function applyVisibility(table, hiddenIndices = []) {
        if (!table) return;

        const hidden = new Set(hiddenIndices.map(Number));
        const headerRow = table.querySelector("thead tr");
        const visibleCount = headerRow
            ? Math.max(
                  1,
                  Array.from(headerRow.cells).filter(
                      (_, index) => !hidden.has(index),
                  ).length,
              )
            : 1;
        const wrap = table.closest(".brand-table-wrap");
        const previousScrollLeft = wrap ? wrap.scrollLeft : 0;

        table.classList.add("column-visibility-updating");
        table.style.display = "none";

        table.querySelectorAll("tr").forEach(function (row) {
            if (
                row.cells.length === 1 &&
                row.cells[0].hasAttribute("colspan")
            ) {
                row.cells[0].colSpan = visibleCount;
                row.cells[0].hidden = false;
                row.cells[0].classList.remove("column-hidden");
                row.cells[0].style.removeProperty("display");
                row.cells[0].style.removeProperty("width");
                return;
            }

            Array.from(row.cells).forEach(function (cell, index) {
                const shouldHide = hidden.has(index);
                cell.hidden = shouldHide;
                cell.classList.toggle("column-hidden", shouldHide);
                if (shouldHide) {
                    cell.style.setProperty("display", "none", "important");
                    cell.style.setProperty("width", "0", "important");
                } else {
                    cell.style.removeProperty("display");
                    cell.style.removeProperty("width");
                }
            });
        });

        void table.offsetWidth;
        table.style.display = "";
        table.style.tableLayout = "fixed";
        void table.offsetWidth;
        table.style.tableLayout = "";

        if (wrap) {
            wrap.scrollLeft = previousScrollLeft;
        }

        table.classList.remove("column-visibility-updating");
    }

    function syncOptions(grid, hiddenIndices) {
        const hidden = new Set(hiddenIndices.map(Number));
        grid.querySelectorAll("[data-column-index]").forEach(function (option) {
            const checkbox = option.querySelector('input[type="checkbox"]');
            const index = Number(option.getAttribute("data-column-index"));
            const checked = !hidden.has(index);
            checkbox.checked = checked;
            option.classList.toggle(
                "column-visibility-option--checked",
                checked,
            );
        });
    }

    function initForm(form, index) {
        const table = getTableForForm(form);
        const headerRow = table?.querySelector("thead tr");
        if (!table || !headerRow) return;

        if (!form.id) {
            const action = (form.getAttribute("action") || "filter").replace(
                /[^a-z0-9]/gi,
                "-",
            );
            form.id = `filter-columns-${action}-${index}`;
        }

        const storageKey =
            storagePrefix + window.location.pathname + ":" + form.id;
        const columns = Array.from(headerRow.cells)
            .map(function (cell, columnIndex) {
                const label = cell.textContent.trim();
                const isBulk =
                    cell.hasAttribute("data-bulk-check-cell") ||
                    Boolean(cell.querySelector("[data-bulk-check-all]"));
                return { index: columnIndex, label, isBulk };
            })
            .filter(function (column) {
                return !column.isBulk && column.label !== "";
            });

        if (!columns.length) return;

        let hiddenIndices = safeParseIndices(
            window.localStorage.getItem(storageKey),
        ).filter(function (hiddenIndex) {
            return columns.some((column) => column.index === hiddenIndex);
        });
        form._columnHiddenIndices = hiddenIndices;

        if (form.dataset.columnControlsReady !== "true") {
            form.dataset.columnControlsReady = "true";

            let panel = form.querySelector(".column-visibility-panel");
            let grid =
                panel?.querySelector(".column-visibility-panel__grid") || null;

            if (!panel) {
                panel = document.createElement("div");
                panel.className = "column-visibility-panel";
                panel.innerHTML = `
                    <div class="column-visibility-panel__header">
                        <div>
                            <span class="column-visibility-panel__title">Kolom Tabel</span>
                            <p class="column-visibility-panel__hint">Pilih kolom yang ingin ditampilkan.</p>
                        </div>
                        <div class="column-visibility-panel__actions">
                            <button type="button" class="column-visibility-panel__btn" data-action="reset">Reset Kolom</button>
                        </div>
                    </div>
                `;

                grid = document.createElement("div");
                grid.className = "column-visibility-panel__grid";
                panel.appendChild(grid);

                const footer =
                    form.querySelector(".filter-toolbar__footer") ||
                    form.querySelector('div[class*="border-t"]');
                if (footer?.parentNode) {
                    footer.parentNode.insertBefore(panel, footer);
                } else {
                    form.appendChild(panel);
                }
            }

            if (!grid) {
                grid = document.createElement("div");
                grid.className = "column-visibility-panel__grid";
                panel.appendChild(grid);
            }

            if (!grid.querySelector("[data-column-index]")) {
                columns.forEach(function (column) {
                    const option = document.createElement("label");
                    option.className = "column-visibility-option";
                    option.setAttribute(
                        "data-column-index",
                        String(column.index),
                    );

                    const checkbox = document.createElement("input");
                    checkbox.type = "checkbox";
                    checkbox.setAttribute(
                        "data-column-visibility-control",
                        "true",
                    );

                    const text = document.createElement("span");
                    text.textContent = column.label;

                    option.append(checkbox, text);
                    grid.appendChild(option);
                });
            }

            function setHiddenIndices(nextHiddenIndices, persist = true) {
                hiddenIndices = Array.from(
                    new Set(nextHiddenIndices.map(Number)),
                ).sort((a, b) => a - b);
                form._columnHiddenIndices = hiddenIndices;
                if (persist) {
                    if (hiddenIndices.length) {
                        window.localStorage.setItem(
                            storageKey,
                            JSON.stringify(hiddenIndices),
                        );
                    } else {
                        window.localStorage.removeItem(storageKey);
                    }
                }
                syncOptions(grid, hiddenIndices);
                applyVisibility(getTableForForm(form), hiddenIndices);
            }

            grid.addEventListener("change", function (event) {
                const checkbox = event.target.closest(
                    'input[type="checkbox"][data-column-visibility-control]',
                );
                if (!checkbox) return;

                const option = checkbox.closest("[data-column-index]");
                const columnIndex = Number(
                    option.getAttribute("data-column-index"),
                );
                const current = new Set(form._columnHiddenIndices || []);
                if (checkbox.checked) {
                    current.delete(columnIndex);
                } else {
                    current.add(columnIndex);
                }
                setHiddenIndices(Array.from(current));
            });

            panel
                .querySelector('[data-action="reset"]')
                ?.addEventListener("click", function () {
                    setHiddenIndices([]);
                });

            form._setColumnHiddenIndices = setHiddenIndices;
        }

        const grid = form.querySelector(".column-visibility-panel__grid");
        if (grid) {
            syncOptions(grid, hiddenIndices);
        }
        applyVisibility(table, hiddenIndices);
    }

    Array.from(
        root.querySelectorAll("form.filter-panel:not([data-no-columns])"),
    ).forEach(initForm);

    const tables =
        root === document
            ? document.querySelectorAll(".brand-table")
            : root.classList?.contains("brand-table")
              ? [root]
              : root.querySelectorAll
                ? root.querySelectorAll(".brand-table")
                : [];

    tables.forEach(function (table) {
        const form = Array.from(
            document.querySelectorAll("form.filter-panel"),
        ).find((candidate) => getTableForForm(candidate) === table);
        if (form) {
            applyVisibility(table, form._columnHiddenIndices || []);
        }
    });
};

window.initRoleEditor = function (root = document) {
    const triggers = root.querySelectorAll("[data-role-edit-trigger]");
    const editPanel = root.querySelector("#role-edit-panel");
    const nameInput = root.querySelector("#edit-role-name-input");
    const nameTitle = root.querySelector("#edit-role-name-title");
    const editForm = root.querySelector("#role-edit-form");
    const deleteForm = root.querySelector("#role-delete-form");
    const closeBtn = root.querySelector("[data-role-edit-close]");
    const deleteContainer = root.querySelector("#role-delete-container");

    if (!triggers.length || !editPanel) return;

    triggers.forEach(function (button) {
        if (button.dataset.roleEditorReady === "true") return;
        button.dataset.roleEditorReady = "true";

        button.addEventListener("click", function () {
            const data = button.dataset;
            const name = data.roleName || "";
            const roleKey = data.roleKey || "";
            const isProtected =
                data.roleProtected === "1" || roleKey === "admin";
            const count = Number.parseInt(data.roleAkunCount || "0", 10);

            if (nameInput) nameInput.value = name;
            if (nameTitle) nameTitle.textContent = name;
            if (editForm) editForm.action = data.roleUpdateUrl || "#";
            if (deleteForm) {
                deleteForm.action = data.roleDeleteUrl || "#";
                deleteForm.onsubmit = function () {
                    return confirm(
                        count > 0
                            ? `Ada ${count} akun yang menggunakan role ini. Menghapus role ini akan menghapus akun mereka juga. Lanjutkan?`
                            : `Hapus role "${name}"?`,
                    );
                };
            }

            deleteContainer?.classList.toggle("hidden", isProtected);
            editPanel.classList.remove("hidden");
            nameInput?.focus();
            if (window.innerWidth < 1024) {
                editPanel.scrollIntoView({
                    behavior: "smooth",
                    block: "center",
                });
            }
        });
    });

    closeBtn?.addEventListener("click", function () {
        editPanel.classList.add("hidden");
    });
};

window.initLogHapusDirectActions = function (root = document) {
    const buttons = root.querySelectorAll('.log-hapus-detail-wrap form[method="POST"][data-confirm-message] button[type="submit"]');

    buttons.forEach((button) => {
        if (button.dataset.logHapusDirectReady === "true") return;
        button.dataset.logHapusDirectReady = "true";

        button.addEventListener("click", function (event) {
            const form = button.closest('form[method="POST"][data-confirm-message]');
            if (!form) return;

            event.preventDefault();
            event.stopPropagation();

            const message = form.dataset.confirmMessage || "Yakin lanjut?";
            if (!window.confirm(message)) return;

            button.disabled = true;
            button.setAttribute("aria-disabled", "true");
            button.textContent = "Memproses...";
            HTMLFormElement.prototype.submit.call(form);
        });
    });
};

window.initConfirmForms = function (root = document) {
    const forms = root.querySelectorAll("form[data-confirm-message]");

    forms.forEach(function (form) {
        if (form.dataset.confirmReady === "true") return;
        form.dataset.confirmReady = "true";

        form.addEventListener("submit", function (event) {
            const message = form.dataset.confirmMessage || "Yakin lanjut?";
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
};

window.initConfirmBulkDeleteForms = function (root = document) {
    const forms = root.querySelectorAll("form[data-bulk-delete-confirm]");

    forms.forEach(function (form) {
        if (form.dataset.bulkConfirmReady === "true") return;
        form.dataset.bulkConfirmReady = "true";

        form.addEventListener("submit", function (event) {
            const message =
                form.dataset.bulkDeleteConfirm ||
                "Yakin ingin menghapus item yang dipilih?";
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });
};

window.initDoubleSubmitGuards = function (root = document) {
    const scope =
        root && typeof root.querySelectorAll === "function" ? root : document;
    const forms = scope.querySelectorAll("form");

    forms.forEach(function (form) {
        if (form.dataset.doubleSubmitReady === "true") return;
        if (form.hasAttribute("data-no-double-submit")) return;

        const method = (form.getAttribute("method") || "GET").toUpperCase();
        if (method === "GET") return;

        form.dataset.doubleSubmitReady = "true";

        form.addEventListener("submit", function (event) {
            if (event.defaultPrevented) return;

            if (form.dataset.submitting === "true") {
                event.preventDefault();
                event.stopImmediatePropagation();
                return;
            }

            form.dataset.submitting = "true";

            const submitter =
                event.submitter instanceof HTMLElement ? event.submitter : null;
            const submitButtons = Array.from(
                form.querySelectorAll(
                    'button[type="submit"], input[type="submit"]',
                ),
            );
            const originalLabels = new Map();

            window.setTimeout(function () {
                if (event.defaultPrevented) {
                    form.dataset.submitting = "false";
                    return;
                }

                submitButtons.forEach(function (button) {
                    originalLabels.set(
                        button,
                        button.tagName === "INPUT"
                            ? button.value
                            : button.textContent,
                    );
                    button.disabled = true;
                    button.setAttribute("aria-disabled", "true");
                });

                if (submitter) {
                    const busyText =
                        submitter.dataset.submittingText || "Memproses...";
                    if (submitter.tagName === "INPUT") {
                        submitter.value = busyText;
                    } else {
                        submitter.textContent = busyText;
                    }
                }
            }, 0);

            window.setTimeout(function () {
                if (!form.isConnected) return;
                form.dataset.submitting = "false";
                submitButtons.forEach(function (button) {
                    button.disabled = false;
                    button.removeAttribute("aria-disabled");
                    if (originalLabels.has(button)) {
                        if (button.tagName === "INPUT") {
                            button.value = originalLabels.get(button);
                        } else {
                            button.textContent = originalLabels.get(button);
                        }
                    }
                });
            }, 10000);
        });
    });
};

window.initRuanganPicPicker = function (root = document) {
    const forms = root.querySelectorAll("form");

    forms.forEach(function (form) {
        const input = form.querySelector("[data-ruangan-pic-display]");
        const hidden = form.querySelector("[data-ruangan-pic-hidden]");
        const datalist = form.querySelector("[data-ruangan-pic-list]");

        if (
            !input ||
            !hidden ||
            !datalist ||
            input.dataset.ruanganPicReady === "true"
        ) {
            return;
        }

        input.dataset.ruanganPicReady = "true";

        const syncHidden = () => {
            const value = input.value.trim();
            const previous = hidden.value || "";

            if (value === "" || value.toLowerCase() === "belum dipilih") {
                hidden.value = "";
                if (previous !== hidden.value) {
                    hidden.dispatchEvent(
                        new Event("change", { bubbles: true }),
                    );
                }
                return;
            }

            const option = Array.from(datalist.options).find(
                (item) => item.value === value,
            );
            hidden.value = option?.dataset.id ?? "";
            if (previous !== hidden.value) {
                hidden.dispatchEvent(new Event("change", { bubbles: true }));
            }
        };

        input.addEventListener("input", syncHidden);
        input.addEventListener("change", syncHidden);

        if (input.value && !hidden.value) {
            syncHidden();
        }
    });
};

window.initRuanganGuruFilters = function (root = document) {
    const selects = root.querySelectorAll("select[data-auto-submit-select]");

    selects.forEach(function (select) {
        if (select.dataset.autoSubmitReady === "true") {
            return;
        }
        select.dataset.autoSubmitReady = "true";

        select.addEventListener("change", function () {
            select.form?.requestSubmit();
        });
    });

    const ruanganInputs = root.querySelectorAll(
        "input[data-ruangan-guru-display]",
    );
    ruanganInputs.forEach(function (input) {
        if (input.dataset.autoSubmitReady === "true") {
            return;
        }
        input.dataset.autoSubmitReady = "true";

        const form = input.form;
        const hidden = form?.querySelector("input[data-ruangan-guru-hidden]");
        const listId = input.getAttribute("data-rich-autocomplete");
        const datalist = listId ? document.getElementById(listId) : null;
        if (!form || !hidden || !datalist) {
            return;
        }

        const sync = () => {
            const selected = String(input.value || "").trim();
            const option = Array.from(datalist.options).find(
                (item) => item.value === selected,
            );
            hidden.value = option?.dataset?.id || "";
        };

        const submitIfValid = () => {
            const prev = hidden.value;
            sync();
            if (hidden.value && hidden.value !== prev) {
                form.requestSubmit();
            }
        };

        input.addEventListener("change", submitIfValid);
        input.addEventListener("blur", submitIfValid);
        sync();
    });
};

window.initImportDataPreview = function (root = document) {
    const previewSection = root.querySelector("#import-preview-section");
    const searchInput = root.querySelector("#import-search");
    const checkAll = root.querySelector("#check-all-import");
    const selectedCountDisp = root.querySelector("#selected-count");
    const previewRows = Array.from(root.querySelectorAll(".preview-row"));
    const rowCheckboxes = Array.from(
        root.querySelectorAll(".row-checkbox:not(:disabled)"),
    );

    if (!previewSection || !searchInput || !checkAll || !selectedCountDisp) {
        return;
    }

    if (previewSection.dataset.previewReady === "true") {
        return;
    }
    previewSection.dataset.previewReady = "true";

    function updateSelectedCount() {
        const count = root.querySelectorAll(".row-checkbox:checked").length;
        selectedCountDisp.textContent = count;
    }

    searchInput.addEventListener("input", function () {
        const term = searchInput.value.toLowerCase();
        previewRows.forEach((row) => {
            const content = row.getAttribute("data-search-content") || "";
            row.classList.toggle("hidden", !content.includes(term));
        });
    });

    checkAll.addEventListener("change", function () {
        const isChecked = checkAll.checked;
        rowCheckboxes.forEach((checkbox) => {
            if (
                !checkbox.closest(".preview-row")?.classList.contains("hidden")
            ) {
                checkbox.checked = isChecked;
            }
        });
        updateSelectedCount();
    });

    rowCheckboxes.forEach((checkbox) => {
        checkbox.addEventListener("change", updateSelectedCount);
    });

    updateSelectedCount();
    previewSection.scrollIntoView({ behavior: "smooth", block: "start" });
};

window.initPindahBarangFilters = function (root = document) {
    const forms = root.querySelectorAll(
        "form.filter-panel[action$='/pindah-barang']",
    );

    forms.forEach(function (form) {
        if (form.dataset.pindahBarangFilterReady === "true") {
            return;
        }
        form.dataset.pindahBarangFilterReady = "true";

        const asalInput = form.querySelector(
            '[data-pindah-filter-ruangan="asal"]',
        );
        const tujuanInput = form.querySelector(
            '[data-pindah-filter-ruangan="tujuan"]',
        );

        if (!asalInput || !tujuanInput) {
            return;
        }

        const syncValidation = (changedSide = null) => {
            const asal = String(asalInput.value || "").trim();
            const tujuan = String(tujuanInput.value || "").trim();
            const hasConflict = asal !== "" && tujuan !== "" && asal === tujuan;

            asalInput.setCustomValidity("");
            tujuanInput.setCustomValidity("");

            if (!hasConflict) {
                return;
            }

            const message = "Ruangan tujuan harus berbeda dari ruangan asal.";

            if (changedSide === "asal") {
                asalInput.setCustomValidity(message);
                asalInput.reportValidity();
                return;
            }

            tujuanInput.value = "";
            tujuanInput.setCustomValidity(message);
            tujuanInput.reportValidity();
        };

        asalInput.addEventListener("change", () => syncValidation("asal"));
        tujuanInput.addEventListener("change", () => syncValidation("tujuan"));
        asalInput.addEventListener("input", () =>
            asalInput.setCustomValidity(""),
        );
        tujuanInput.addEventListener("input", () =>
            tujuanInput.setCustomValidity(""),
        );
        form.addEventListener("submit", (event) => {
            syncValidation();
            if (
                (asalInput.value || "").trim() !== "" &&
                asalInput.value.trim() === tujuanInput.value.trim()
            ) {
                event.preventDefault();
                tujuanInput.reportValidity();
            }
        });

        syncValidation();
    });
};

window.initPindahBarangForms = function (root = document) {
    const forms = root.querySelectorAll("form[data-pindah-barang-form]");

    forms.forEach(function (form) {
        if (form.dataset.pindahBarangFormReady === "true") {
            return;
        }
        form.dataset.pindahBarangFormReady = "true";

        const wrapper = form.querySelector("[data-items-wrapper]");
        const addButton = form.querySelector("[data-add-item]");
        const template = root.querySelector("#pindah-barang-item-template");
        const asalDisplay = form.querySelector(
            '[data-pindah-ruangan-display="asal"]',
        );
        const tujuanDisplay = form.querySelector(
            '[data-pindah-ruangan-display="tujuan"]',
        );
        const asalHidden = form.querySelector(
            '[data-pindah-ruangan-hidden="asal"]',
        );
        const tujuanHidden = form.querySelector(
            '[data-pindah-ruangan-hidden="tujuan"]',
        );

        if (!wrapper || !addButton || !template) {
            return;
        }

        const bindRemoveButtons = () => {
            wrapper.querySelectorAll("[data-remove-item]").forEach((button) => {
                button.onclick = () => {
                    if (
                        wrapper.querySelectorAll("[data-item-row]").length === 1
                    ) {
                        return;
                    }
                    button.closest("[data-item-row]")?.remove();
                };
            });
        };

        const ruanganOptionsDatalist = document.getElementById(
            "daftar-ruangan-pindah-barang-form",
        );
        const barangDatalist = document.getElementById(
            "daftar-barang-pindah-barang",
        );
        let lastAsalId = "";

        const findRuanganOption = (value, byId = false) => {
            if (!ruanganOptionsDatalist || !value) {
                return null;
            }

            return (
                Array.from(
                    ruanganOptionsDatalist.querySelectorAll("option"),
                ).find((option) => {
                    const optionValue = String(option.value || "").trim();
                    const optionId = String(
                        option.getAttribute("data-id") || "",
                    ).trim();
                    return byId ? optionId === value : optionValue === value;
                }) || null
            );
        };

        const clearBarangSelections = () => {
            wrapper
                .querySelectorAll('input[name$="[barang_nama]"]')
                .forEach((input) => {
                    input.value = "";
                    input.dispatchEvent(new Event("input", { bubbles: true }));
                });
            wrapper
                .querySelectorAll('input[type="hidden"][name$="[barang_id]"]')
                .forEach((input) => {
                    input.value = "";
                });
        };

        const renderBarangOptions = (items) => {
            if (!barangDatalist) {
                return;
            }

            barangDatalist.innerHTML = "";

            items.forEach((barang) => {
                if (!barang?.nama) {
                    return;
                }

                const option = document.createElement("option");
                option.value = barang.nama;
                option.setAttribute(
                    "label",
                    `${barang.nama} — ${barang.meta || ""}`.replace(
                        /\s—\s$/,
                        "",
                    ),
                );
                option.setAttribute("data-barang-id", String(barang.id || ""));
                barangDatalist.appendChild(option);
            });
        };

        const syncBarangOptions = (initial = false) => {
            const selectedAsalName = String(asalDisplay?.value || "").trim();
            const explicitAsalId = String(asalHidden?.value || "").trim();
            const roomOption =
                findRuanganOption(explicitAsalId, true) ||
                findRuanganOption(selectedAsalName, false);

            const selectedAsalId = String(
                roomOption?.getAttribute("data-id") || explicitAsalId || "",
            ).trim();
            let barangOptions = [];

            if (roomOption) {
                const encoded =
                    roomOption.getAttribute("data-barang-options") || "[]";
                try {
                    barangOptions = JSON.parse(encoded);
                } catch (error) {
                    barangOptions = [];
                }
            }

            if (
                selectedAsalId &&
                asalHidden &&
                asalHidden.value !== selectedAsalId
            ) {
                asalHidden.value = selectedAsalId;
            }

            const changed = selectedAsalId !== lastAsalId;
            lastAsalId = selectedAsalId;

            renderBarangOptions(barangOptions);

            if (!initial && changed) {
                clearBarangSelections();
            }
        };

        const syncRuanganValidation = (changedSide = null) => {
            if (
                !asalHidden ||
                !tujuanHidden ||
                !asalDisplay ||
                !tujuanDisplay
            ) {
                return;
            }

            const asalId = String(asalHidden.value || "").trim();
            const tujuanId = String(tujuanHidden.value || "").trim();
            const asalValue = String(asalDisplay.value || "").trim();
            const tujuanValue = String(tujuanDisplay.value || "").trim();
            const hasConflict =
                asalId !== "" && tujuanId !== "" && asalId === tujuanId;

            asalDisplay.setCustomValidity("");
            tujuanDisplay.setCustomValidity("");

            if (asalValue !== "" && asalId === "") {
                asalDisplay.setCustomValidity(
                    "Pilih ruangan asal dari daftar yang tersedia.",
                );
            }

            if (tujuanValue !== "" && tujuanId === "") {
                tujuanDisplay.setCustomValidity(
                    "Pilih ruangan tujuan dari daftar yang tersedia.",
                );
            }

            if (!hasConflict) {
                return;
            }

            const message = "Ruangan tujuan harus berbeda dari ruangan asal.";

            if (changedSide === "asal") {
                asalDisplay.setCustomValidity(message);
                asalDisplay.reportValidity();
                return;
            }

            tujuanDisplay.value = "";
            tujuanHidden.value = "";
            tujuanDisplay.setCustomValidity(message);
            tujuanDisplay.reportValidity();
        };

        addButton.addEventListener("click", () => {
            const indices = Array.from(
                wrapper.querySelectorAll("[data-item-row]"),
            ).map((row) => {
                const input = row.querySelector('input[name$="[barang_nama]"]');
                const match = input?.name?.match(
                    /items\[(\d+)\]\[barang_nama\]/,
                );
                return match ? Number(match[1]) : -1;
            });
            const index = indices.length ? Math.max(...indices) + 1 : 0;
            wrapper.insertAdjacentHTML(
                "beforeend",
                template.innerHTML.replaceAll("__NAME__", `items[${index}]`),
            );
            bindRemoveButtons();
            window.initRichAutocomplete?.(wrapper);
            window.initCharacterLimitGuards?.(wrapper);
        });

        asalDisplay?.addEventListener("change", () => {
            syncRuanganValidation("asal");
            syncBarangOptions();
        });
        tujuanDisplay?.addEventListener("change", () =>
            syncRuanganValidation("tujuan"),
        );
        asalDisplay?.addEventListener("input", () => {
            asalDisplay.setCustomValidity("");
            syncBarangOptions();
        });
        tujuanDisplay?.addEventListener("input", () =>
            tujuanDisplay.setCustomValidity(""),
        );

        form.addEventListener("submit", (event) => {
            syncRuanganValidation();

            const invalidRoomSelection =
                (String(asalDisplay?.value || "").trim() !== "" &&
                    String(asalHidden?.value || "").trim() === "") ||
                (String(tujuanDisplay?.value || "").trim() !== "" &&
                    String(tujuanHidden?.value || "").trim() === "");

            if (invalidRoomSelection) {
                event.preventDefault();
                if (
                    String(asalDisplay?.value || "").trim() !== "" &&
                    String(asalHidden?.value || "").trim() === ""
                ) {
                    asalDisplay?.reportValidity();
                } else {
                    tujuanDisplay?.reportValidity();
                }
                return;
            }

            if (
                (asalHidden?.value || "") !== "" &&
                asalHidden?.value === tujuanHidden?.value
            ) {
                event.preventDefault();
                tujuanDisplay?.reportValidity();
            }
        });

        bindRemoveButtons();
        window.initRichAutocomplete?.(wrapper);
        syncRuanganValidation();
        syncBarangOptions(true);
    });
};

window.initBarangMasukForms = function (root = document) {
    const forms = root.querySelectorAll(
        "form[action$='/barang-masuk/tambah'], form#barang-masuk-update-form",
    );

    forms.forEach(function (form) {
        if (form.dataset.barangMasukFormReady === "true") {
            return;
        }
        form.dataset.barangMasukFormReady = "true";

        const wrapper = form.querySelector("[data-items-wrapper]");
        const addButton = form.querySelector("[data-add-item]");
        const template =
            form.querySelector("#barang-masuk-item-template") ||
            root.querySelector?.("#barang-masuk-item-template") ||
            document.getElementById("barang-masuk-item-template");
        const totalItems = form.querySelector("[data-total-items]");

        const imageTrigger = form.querySelector("[data-image-trigger]");
        const imageInput = form.querySelector("[data-image-input]");
        const imageEmpty = form.querySelector("[data-image-empty]");
        const imagePreviewGrid = form.querySelector(
            "[data-image-preview-grid]",
        );
        const imageLightbox = document.querySelector("[data-image-lightbox]");
        const imageLightboxPreview = document.querySelector(
            "[data-image-lightbox-preview]",
        );
        const deleteModal = document.getElementById(
            "barang-masuk-delete-modal",
        );
        const deleteOpenButton = form.querySelector("[data-delete-modal-open]");
        const deleteCloseButtons = deleteModal
            ? deleteModal.querySelectorAll("[data-delete-modal-close]")
            : [];

        const sourceToggle = form.querySelector("[data-source-ruangan-toggle]");
        const sourceTextWrapper = form.querySelector(
            "[data-source-text-wrapper]",
        );
        const sourceRuanganWrapper = form.querySelector(
            "[data-source-ruangan-wrapper]",
        );
        const sourceTextInput = form.querySelector("#sumber");
        const sourceRuanganDisplay = form.querySelector(
            "[data-source-ruangan-display]",
        );
        const sourceRuanganHidden = form.querySelector(
            "[data-source-ruangan-hidden]",
        );
        const sourceRuanganDatalist = form.querySelector(
            "#daftar-ruangan-barang-masuk",
        );
        const barangDatalist = form.querySelector("#daftar-barang-masuk");
        const kategoriFilterInput = document.querySelector(
            'form.filter-panel[action$="/barang-masuk"] input[name="kategori"]',
        );

        const hasItemManagement =
            wrapper && addButton && template && totalItems;
        const hasImageHandling = imageTrigger && imageInput && imagePreviewGrid;
        const hasImageViewer =
            imagePreviewGrid && imageLightbox && imageLightboxPreview;

        if (
            !hasItemManagement &&
            !hasImageHandling &&
            !hasImageViewer &&
            !deleteOpenButton &&
            !sourceToggle
        ) {
            return;
        }

        let selectedImageFiles = [];
        const removedExistingPaths = new Set();

        const normalizeText = (value) =>
            String(value || "")
                .trim()
                .toLowerCase();
        const getSelectedKategori = () =>
            normalizeText(kategoriFilterInput?.value || "");
        const matchesKategori = (barang) => {
            const selected = getSelectedKategori();
            if (!selected) return true;
            return normalizeText(barang?.kategori_nama || "") === selected;
        };

        const replaceBarangDatalistOptions = (options) => {
            if (!barangDatalist) return;
            const safeOptions = Array.isArray(options) ? options : [];
            const filteredOptions = safeOptions.filter(matchesKategori);
            barangDatalist.innerHTML = filteredOptions
                .map((barang) => {
                    const name = barang?.nama ?? "";
                    const meta = barang?.meta ?? "";
                    const id = barang?.id ?? "";
                    const kategoriNama = barang?.kategori_nama ?? "";
                    const kategoriId = barang?.kategori_id ?? "";
                    return `<option value="${name}" label="${name} — ${meta}" data-barang-id="${id}" data-kategori-id="${kategoriId}" data-kategori-nama="${kategoriNama}"></option>`;
                })
                .join("");
        };

        const defaultBarangOptions = (() => {
            if (!barangDatalist) return [];
            const raw = barangDatalist.dataset.defaultOptions;
            if (!raw) return [];
            try {
                return JSON.parse(raw);
            } catch (_) {
                return [];
            }
        })();

        const syncSourceMode = () => {
            if (!sourceToggle) return;
            const useRuangan = !!sourceToggle.checked;

            if (sourceTextWrapper)
                sourceTextWrapper.classList.toggle("hidden", useRuangan);
            if (sourceRuanganWrapper)
                sourceRuanganWrapper.classList.toggle("hidden", !useRuangan);
            if (sourceTextInput) sourceTextInput.required = !useRuangan;

            if (!useRuangan) {
                if (sourceRuanganHidden) sourceRuanganHidden.value = "";
                replaceBarangDatalistOptions(defaultBarangOptions);
                return;
            }

            const selected = sourceRuanganDisplay?.value?.trim?.() || "";
            const option = sourceRuanganDatalist
                ? Array.from(sourceRuanganDatalist.options).find(
                      (item) => item.value === selected,
                  )
                : null;
            if (sourceRuanganHidden)
                sourceRuanganHidden.value = option?.dataset.id ?? "";

            let ruanganBarangOptions = [];
            if (option?.dataset?.barangOptions) {
                const normalized = String(option.dataset.barangOptions)
                    .replaceAll("&quot;", '"')
                    .replaceAll("&#34;", '"');
                try {
                    ruanganBarangOptions = JSON.parse(normalized);
                } catch (_) {
                    ruanganBarangOptions = [];
                }
            }
            replaceBarangDatalistOptions(ruanganBarangOptions);
        };

        if (sourceToggle) {
            sourceToggle.addEventListener("change", syncSourceMode);
            sourceRuanganDisplay?.addEventListener("input", syncSourceMode);
            sourceRuanganDisplay?.addEventListener("change", syncSourceMode);
            kategoriFilterInput?.addEventListener("input", syncSourceMode);
            kategoriFilterInput?.addEventListener("change", syncSourceMode);
            syncSourceMode();
        }

        if (deleteModal && deleteOpenButton) {
            deleteOpenButton.addEventListener("click", function () {
                deleteModal.classList.remove("hidden");
                deleteModal.setAttribute("aria-hidden", "false");
            });

            deleteCloseButtons.forEach(function (button) {
                button.addEventListener("click", function () {
                    deleteModal.classList.add("hidden");
                    deleteModal.setAttribute("aria-hidden", "true");
                });
            });
        }

        const compressImageFile = (
            file,
            maxDimension = 1920,
            quality = 0.78,
        ) => {
            return new Promise((resolve) => {
                if (!file?.type?.startsWith("image/")) {
                    resolve(file);
                    return;
                }

                const reader = new FileReader();
                reader.onload = () => {
                    const img = new Image();
                    img.onload = () => {
                        const scale = Math.min(
                            1,
                            maxDimension / Math.max(img.width, img.height),
                        );
                        const width = Math.max(
                            1,
                            Math.round(img.width * scale),
                        );
                        const height = Math.max(
                            1,
                            Math.round(img.height * scale),
                        );

                        const canvas = document.createElement("canvas");
                        canvas.width = width;
                        canvas.height = height;

                        const ctx = canvas.getContext("2d");
                        if (!ctx) {
                            resolve(file);
                            return;
                        }

                        ctx.drawImage(img, 0, 0, width, height);

                        const supportsWebp = (() => {
                            try {
                                return canvas
                                    .toDataURL("image/webp")
                                    .startsWith("data:image/webp");
                            } catch (_) {
                                return false;
                            }
                        })();
                        const type = supportsWebp ? "image/webp" : "image/jpeg";
                        const ext = supportsWebp ? "webp" : "jpg";

                        canvas.toBlob(
                            (blob) => {
                                if (!blob) {
                                    resolve(file);
                                    return;
                                }

                                const baseName = (file.name || "image").replace(
                                    /\.[^.]+$/,
                                    "",
                                );
                                const outFile = new File(
                                    [blob],
                                    `${baseName}.${ext}`,
                                    {
                                        type,
                                        lastModified: Date.now(),
                                    },
                                );

                                resolve(
                                    outFile.size < file.size ? outFile : file,
                                );
                            },
                            type,
                            quality,
                        );
                    };

                    img.onerror = () => resolve(file);
                    img.src = String(reader.result || "");
                };

                reader.onerror = () => resolve(file);
                reader.readAsDataURL(file);
            });
        };

        const updateTotal = () => {
            if (wrapper && totalItems) {
                totalItems.textContent =
                    wrapper.querySelectorAll("[data-item-row]").length;
            }
        };

        const bindRemoveButtons = () => {
            if (wrapper) {
                wrapper
                    .querySelectorAll("[data-remove-item]")
                    .forEach((button) => {
                        button.onclick = () => {
                            if (
                                wrapper.querySelectorAll("[data-item-row]")
                                    .length === 1
                            ) {
                                return;
                            }
                            button.closest("[data-item-row]")?.remove();
                            updateTotal();
                        };
                    });
            }
        };

        if (addButton) {
            addButton.addEventListener("click", () => {
                if (!wrapper || !template) return;

                const indices = Array.from(
                    wrapper.querySelectorAll("[data-item-row]"),
                ).map((row) => {
                    const input = row.querySelector(
                        'input[name$="[barang_nama]"]',
                    );
                    const match = input?.name?.match(
                        /items\[(\d+)\]\[barang_nama\]/,
                    );
                    return match ? Number(match[1]) : -1;
                });
                const index = indices.length ? Math.max(...indices) + 1 : 0;
                const fieldId = `barang-masuk-item-${index}`;
                let html = template.innerHTML.replaceAll(
                    "__NAME__",
                    `items[${index}]`,
                );
                html = html.replaceAll("__ID__", fieldId);
                wrapper.insertAdjacentHTML("beforeend", html);
                bindRemoveButtons();
                updateTotal();
                window.initRichAutocomplete?.(wrapper); // Re-initialize rich autocomplete for new fields
                window.initCharacterLimitGuards?.(wrapper);
            });
        }

        const openImageLightbox = (src) => {
            if (!imageLightbox || !imageLightboxPreview || !src) {
                return;
            }

            imageLightboxPreview.src = src;
            imageLightbox.classList.remove("hidden");
            imageLightbox.classList.add("flex");
            document.body.classList.add("overflow-hidden");
        };

        const closeImageLightbox = () => {
            if (!imageLightbox || !imageLightboxPreview) {
                return;
            }

            imageLightbox.classList.add("hidden");
            imageLightbox.classList.remove("flex");
            imageLightboxPreview.src = "";
            document.body.classList.remove("overflow-hidden");
        };

        const syncImageInputFiles = () => {
            if (!imageInput) {
                return;
            }

            if (typeof DataTransfer === "undefined") {
                return;
            }

            const transfer = new DataTransfer();
            selectedImageFiles.forEach((file) => transfer.items.add(file));
            imageInput.files = transfer.files;
        };

        const syncRemovedExistingInputs = () => {
            const container = form.querySelector(
                "[data-existing-remove-inputs]",
            );
            if (!container) return;
            container.innerHTML = Array.from(removedExistingPaths)
                .map(
                    (path) =>
                        `<input type="hidden" name="hapus_gambar[]" value="${String(path).replaceAll('"', "&quot;")}">`,
                )
                .join("");
        };

        const renderSelectedImages = () => {
            if (!imagePreviewGrid) {
                return;
            }

            imagePreviewGrid
                .querySelectorAll("[data-image-selected]")
                .forEach((node) => node.remove());

            const newMarkup = selectedImageFiles
                .map((file, index) => {
                    const objectUrl = URL.createObjectURL(file);
                    return `
                    <div class="relative" data-image-selected>
                        <button type="button" class="block w-16 shrink-0 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 text-left sm:w-[72px]" data-image-thumb data-image-src="${objectUrl}">
                            <img src="${objectUrl}" alt="Preview gambar barang masuk" class="h-16 w-full object-cover sm:h-[72px]" />
                        </button>
                        <button type="button" class="absolute -right-2 -top-2 inline-flex h-6 w-6 items-center justify-center rounded-full border border-white bg-red-500 text-xs font-bold text-white shadow" data-image-remove-index="${index}" aria-label="Hapus gambar">×</button>
                    </div>
                `;
                })
                .join("");

            imagePreviewGrid.insertAdjacentHTML("beforeend", newMarkup);

            const remainingExistingCount = imagePreviewGrid.querySelectorAll(
                "[data-image-existing]",
            ).length;
            const hasAnyImage =
                remainingExistingCount > 0 || selectedImageFiles.length > 0;
            imagePreviewGrid.classList.toggle("hidden", !hasAnyImage);
            imagePreviewGrid.classList.toggle("flex", hasAnyImage);
            imageEmpty?.classList.toggle("hidden", hasAnyImage);
        };

        imageTrigger?.addEventListener("click", () => imageInput?.click());
        imageInput?.addEventListener("change", async (event) => {
            const files = Array.from(event.target.files || []).filter((file) =>
                file.type.startsWith("image/"),
            );
            if (!files.length) {
                return;
            }

            const compressed = await Promise.all(
                files.map((file) => compressImageFile(file)),
            );
            selectedImageFiles = [...selectedImageFiles, ...compressed];
            syncImageInputFiles();
            renderSelectedImages();
        });

        imagePreviewGrid?.addEventListener("click", (event) => {
            const removeExistingButton = event.target.closest(
                "[data-image-remove-existing]",
            );
            if (removeExistingButton) {
                const existingPath =
                    removeExistingButton.getAttribute(
                        "data-image-remove-existing",
                    ) || "";
                if (existingPath) {
                    removedExistingPaths.add(existingPath);
                    removeExistingButton
                        .closest("[data-image-existing]")
                        ?.remove();
                    syncRemovedExistingInputs();
                    renderSelectedImages();
                }
                return;
            }

            const removeButton = event.target.closest(
                "[data-image-remove-index]",
            );
            if (removeButton) {
                const removeIndex = Number(
                    removeButton.getAttribute("data-image-remove-index"),
                );
                if (!Number.isNaN(removeIndex)) {
                    selectedImageFiles.splice(removeIndex, 1);
                    syncImageInputFiles();
                    renderSelectedImages();
                }
                return;
            }

            const thumb = event.target.closest("[data-image-thumb]");
            if (!thumb) {
                return;
            }

            openImageLightbox(thumb.getAttribute("data-image-src"));
        });

        imageLightbox?.addEventListener("click", (event) => {
            if (event.target === imageLightbox) {
                closeImageLightbox();
            }
        });

        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape") {
                closeImageLightbox();
            }
        });

        if (hasImageHandling) {
            syncRemovedExistingInputs();
            renderSelectedImages();
        }

        const approveBtn = form.querySelector("#submit-approve-btn");
        const rejectBtn = form.querySelector("#submit-reject-btn");
        const approveForm = document.querySelector(
            "#barang-masuk-approve-form",
        );
        const rejectForm = document.querySelector("#barang-masuk-reject-form");
        const rejectionReasonInput = form.querySelector(
            "#alasan_penolakan_input",
        );
        const rejectionReasonHidden = document.querySelector(
            "#alasan_penolakan_hidden",
        );

        approveBtn?.addEventListener("click", () => {
            approveForm?.requestSubmit();
        });

        rejectBtn?.addEventListener("click", () => {
            const reason = rejectionReasonInput?.value?.trim() || "";
            if (!reason) {
                rejectionReasonInput?.focus();
                rejectionReasonInput?.setCustomValidity(
                    "Alasan penolakan wajib diisi.",
                );
                rejectionReasonInput?.reportValidity();
                return;
            }

            rejectionReasonInput?.setCustomValidity("");
            if (rejectionReasonHidden) {
                rejectionReasonHidden.value = reason;
            }
            rejectForm?.requestSubmit();
        });

        if (hasItemManagement) {
            bindRemoveButtons();
            updateTotal();
        }
    });
};

window.initStokOpnameForm = function (root = document) {
    const scope =
        root && typeof root.querySelector === "function" ? root : document;
    const byId = (id) =>
        scope.querySelector(`#${id}`) || document.getElementById(id);

    const namaInput = byId("stok-opname-barang-nama");
    const barangIdInput = byId("stok-opname-barang-id");
    const datalist = byId("daftar-barang-stok-opname");

    const previewBaik = byId("preview-stok-baik");
    const previewKurangBaik = byId("preview-stok-kurang-baik");
    const previewRusak = byId("preview-stok-rusak");

    if (!namaInput || !barangIdInput || !datalist) {
        return;
    }

    function pilihBarangDariNama() {
        const pilihan = Array.from(datalist.options).find(function (option) {
            return option.value === namaInput.value;
        });

        const barangId = pilihan?.getAttribute("data-barang-id") || "";
        barangIdInput.value = barangId;

        if (pilihan) {
            if (previewBaik)
                previewBaik.textContent =
                    pilihan.getAttribute("data-stok-baik");
            if (previewKurangBaik)
                previewKurangBaik.textContent = pilihan.getAttribute(
                    "data-stok-kurang-baik",
                );
            if (previewRusak)
                previewRusak.textContent =
                    pilihan.getAttribute("data-stok-rusak");
        } else {
            if (previewBaik) previewBaik.textContent = "0";
            if (previewKurangBaik) previewKurangBaik.textContent = "0";
            if (previewRusak) previewRusak.textContent = "0";
        }
    }

    namaInput.addEventListener("input", pilihBarangDariNama);
    namaInput.addEventListener("change", pilihBarangDariNama);
};

window.initStokOpnameEditForm = function (root = document) {
    const scope =
        root && typeof root.querySelector === "function" ? root : document;
    const byId = (id) =>
        scope.querySelector(`#${id}`) || document.getElementById(id);

    const barangSelect = byId("stok-opname-edit-barang-id");
    const previewBaik = byId("edit-preview-stok-baik");
    const previewKurangBaik = byId("edit-preview-stok-kurang-baik");
    const previewRusak = byId("edit-preview-stok-rusak");

    if (!barangSelect) return;

    function updatePreview() {
        const selected = barangSelect.options[barangSelect.selectedIndex];
        if (selected) {
            if (previewBaik)
                previewBaik.textContent =
                    selected.getAttribute("data-stok-baik") || "0";
            if (previewKurangBaik)
                previewKurangBaik.textContent =
                    selected.getAttribute("data-stok-kurang-baik") || "0";
            if (previewRusak)
                previewRusak.textContent =
                    selected.getAttribute("data-stok-rusak") || "0";
        }
    }

    barangSelect.addEventListener("change", updatePreview);
    updatePreview(); // Call once on initialization to set initial values
};

window.initCriticalPageEnhancements = function (root = document) {
    window.initRuanganFilterMultiPickers?.(root);
    window.initFilterPanelToggles?.(root);
    window.initTableColumnVisibilityControls?.(root);
    window.initConfirmForms?.(root);
    window.initConfirmBulkDeleteForms?.(root);
};

window.initPenarikanFormControls = function (root = document) {
    const form =
        root.querySelector?.(
            'form[action$="/barang-keluar/tambah"], form#barang-keluar-update-form',
        ) ||
        root.closest?.(
            'form[action$="/barang-keluar/tambah"], form#barang-keluar-update-form',
        );
    if (form?.dataset.penarikanFormReady === "true") {
        return;
    }

    const input = root.querySelector("#ruangan_name_display");
    const hidden = root.querySelector("#ruangan_id_hidden_penarikan");
    const datalist = root.querySelector("#daftar-ruangan-penarikan");

    if (input && hidden && datalist) {
        const syncHidden = () => {
            const value = input.value.trim();

            if (value === "" || value.toLowerCase() === "belum dipilih") {
                hidden.value = "";
                return;
            }

            const option = Array.from(datalist.options).find(
                (item) => item.value === value,
            );
            hidden.value = option?.dataset.id ?? "";
        };

        input.addEventListener("input", syncHidden);
        input.addEventListener("change", syncHidden);
        syncHidden();
    }

    const wrapper = root.querySelector("[data-items-wrapper]");
    const addButton = root.querySelector("[data-add-item]");
    const template = root.querySelector("#penarikan-item-template");
    const totalItems = root.querySelector("[data-total-items]");

    if (!wrapper || !addButton || !template || !totalItems) {
        return;
    }

    if (addButton.dataset.penarikanAddReady === "true") {
        return;
    }
    addButton.dataset.penarikanAddReady = "true";

    if (form) {
        form.dataset.penarikanFormReady = "true";
    }

    const updateTotal = () => {
        totalItems.textContent =
            wrapper.querySelectorAll("[data-item-row]").length;
    };

    const bindRemoveButtons = () => {
        wrapper.querySelectorAll("[data-remove-item]").forEach((button) => {
            button.onclick = () => {
                if (wrapper.querySelectorAll("[data-item-row]").length === 1) {
                    return;
                }
                button.closest("[data-item-row]")?.remove();
                updateTotal();
            };
        });
    };

    addButton.addEventListener("click", () => {
        const indices = Array.from(
            wrapper.querySelectorAll("[data-item-row]"),
        ).map((row) => {
            const input = row.querySelector('input[name$="[barang_nama]"]');
            const match = input?.name?.match(/items\[(\d+)\]\[barang_nama\]/);
            return match ? Number(match[1]) : -1;
        });
        const index = indices.length ? Math.max(...indices) + 1 : 0;
        const fieldName = `items[${index}]`;
        const fieldId = `barang-keluar-item-${index}`;
        let html = template.innerHTML.replaceAll("__NAME__", fieldName);
        html = html.replaceAll("__ID__", fieldId);
        wrapper.insertAdjacentHTML("beforeend", html);
        bindRemoveButtons();

        window.initRichAutocomplete?.();
        window.initCharacterLimitGuards?.(wrapper);
        updateTotal();
    });

    bindRemoveButtons();
    window.initRichAutocomplete?.(wrapper);
    updateTotal();
};

window.initBarangKeluarFilterAutocomplete = function (root = document) {
    const form = root.querySelector(
        'form.filter-panel[action$="/barang-keluar"]',
    );
    const kategoriInput = form?.querySelector('input[name="kategori"]');
    const barangInput = form?.querySelector('input[name="cari"]');
    const datalist = document.getElementById(
        "daftar-rekomendasi-barang-keluar",
    );

    if (
        !form ||
        !kategoriInput ||
        !barangInput ||
        !datalist ||
        datalist.dataset.barangKeluarFilterReady === "true"
    ) {
        return;
    }

    datalist.dataset.barangKeluarFilterReady = "true";

    const normalizeText = (value) =>
        String(value || "")
            .trim()
            .toLowerCase();

    const defaultBarangOptions = (() => {
        const raw = datalist.dataset.defaultOptions;
        if (raw) {
            try {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) return parsed;
            } catch (_) {}
        }

        return Array.from(datalist.querySelectorAll("option")).map(
            (option) => ({
                nama: option.value || "",
                meta: option.getAttribute("label") || "",
                id: option.getAttribute("data-barang-id") || "",
                kategori_nama: option.getAttribute("data-kategori-nama") || "",
                kategori_id: option.getAttribute("data-kategori-id") || "",
            }),
        );
    })();

    const renderOptions = () => {
        const selectedKategori = normalizeText(kategoriInput.value);
        const filtered = defaultBarangOptions.filter((barang) => {
            if (!selectedKategori) return true;
            return (
                normalizeText(barang?.kategori_nama || "") === selectedKategori
            );
        });

        datalist.innerHTML = filtered
            .map((barang) => {
                const nama = barang?.nama ?? "";
                const meta = barang?.meta ?? "";
                const id = barang?.id ?? "";
                const kategoriNama = barang?.kategori_nama ?? "";
                const kategoriId = barang?.kategori_id ?? "";
                return `<option value="${nama}" label="${nama} — ${meta}" data-barang-id="${id}" data-kategori-id="${kategoriId}" data-kategori-nama="${kategoriNama}"></option>`;
            })
            .join("");
    };

    const refreshBarangAutocomplete = () => {
        renderOptions();
        if (barangInput.value.trim()) {
            barangInput.dispatchEvent(new Event("input", { bubbles: true }));
        }
    };

    kategoriInput.addEventListener("input", refreshBarangAutocomplete);
    kategoriInput.addEventListener("change", refreshBarangAutocomplete);
    refreshBarangAutocomplete();
};

window.initBarangFilterAutocomplete = function (root = document) {
    const form = root.querySelector('form.filter-panel[action$="/barang"]');
    const kategoriInput = form?.querySelector('input[name="kategori"]');
    const kategoriChecks = Array.from(
        form?.querySelectorAll('input[name="kategori_ids[]"]') || [],
    );
    const barangInput = form?.querySelector('input[name="cari"]');
    const datalist = document.getElementById("daftar-rekomendasi-barang");

    if (
        !form ||
        !barangInput ||
        !datalist ||
        datalist.dataset.barangFilterReady === "true"
    ) {
        return;
    }

    datalist.dataset.barangFilterReady = "true";

    const normalizeText = (value) =>
        String(value || "")
            .trim()
            .toLowerCase();

    const defaultBarangOptions = (() => {
        const raw = datalist.dataset.defaultOptions;
        if (raw) {
            try {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) return parsed;
            } catch (_) {}
        }

        return Array.from(datalist.querySelectorAll("option")).map(
            (option) => ({
                nama: option.value || "",
                meta: option.getAttribute("label") || "",
                id: option.getAttribute("data-barang-id") || "",
                kategori_nama: option.getAttribute("data-kategori-nama") || "",
                kategori_id: option.getAttribute("data-kategori-id") || "",
            }),
        );
    })();

    const getSelectedKategoriIds = () =>
        new Set(
            kategoriChecks
                .filter((item) => item.checked)
                .map((item) => String(item.value || "")),
        );

    const renderOptions = () => {
        const selectedKategori = normalizeText(kategoriInput?.value || "");
        const selectedKategoriIds = getSelectedKategoriIds();

        const filtered = defaultBarangOptions.filter((barang) => {
            if (selectedKategoriIds.size > 0) {
                return selectedKategoriIds.has(
                    String(barang?.kategori_id || ""),
                );
            }
            if (!selectedKategori) return true;
            return (
                normalizeText(barang?.kategori_nama || "") === selectedKategori
            );
        });

        datalist.innerHTML = filtered
            .map((barang) => {
                const nama = barang?.nama ?? "";
                const meta = barang?.meta ?? "";
                const id = barang?.id ?? "";
                const kategoriNama = barang?.kategori_nama ?? "";
                const kategoriId = barang?.kategori_id ?? "";
                return `<option value="${nama}" label="${nama} — ${meta}" data-barang-id="${id}" data-kategori-id="${kategoriId}" data-kategori-nama="${kategoriNama}"></option>`;
            })
            .join("");
    };

    const refreshBarangAutocomplete = () => {
        renderOptions();
        if (barangInput.value.trim()) {
            barangInput.dispatchEvent(new Event("input", { bubbles: true }));
        }
    };

    kategoriInput?.addEventListener("input", refreshBarangAutocomplete);
    kategoriInput?.addEventListener("change", refreshBarangAutocomplete);
    kategoriChecks.forEach((item) =>
        item.addEventListener("change", refreshBarangAutocomplete),
    );

    refreshBarangAutocomplete();
};

window.initRuanganFilterAutocomplete = function (root = document) {
    const form = root.querySelector('form.filter-panel[action$="/ruangan"]');
    const kategoriInput = form?.querySelector('input[name="kategori"]');
    const barangInput = form?.querySelector('input[name="barang"]');
    const datalist = document.getElementById("daftar-barang-filter");

    if (
        !form ||
        !kategoriInput ||
        !barangInput ||
        !datalist ||
        datalist.dataset.ruanganFilterReady === "true"
    ) {
        return;
    }

    datalist.dataset.ruanganFilterReady = "true";

    const normalizeText = (value) =>
        String(value || "")
            .trim()
            .toLowerCase();

    const defaultBarangOptions = (() => {
        const raw = datalist.dataset.defaultOptions;
        if (raw) {
            try {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) return parsed;
            } catch (_) {}
        }

        return Array.from(datalist.querySelectorAll("option")).map(
            (option) => ({
                nama: option.value || "",
                meta: option.getAttribute("label") || "",
                id: option.getAttribute("data-barang-id") || "",
                kategori_nama: option.getAttribute("data-kategori-nama") || "",
                kategori_id: option.getAttribute("data-kategori-id") || "",
            }),
        );
    })();

    const renderOptions = () => {
        const selectedKategori = normalizeText(kategoriInput.value);
        const filtered = defaultBarangOptions.filter((barang) => {
            if (!selectedKategori) return true;
            return (
                normalizeText(barang?.kategori_nama || "") === selectedKategori
            );
        });

        datalist.innerHTML = filtered
            .map((barang) => {
                const nama = barang?.nama ?? "";
                const meta = barang?.meta ?? "";
                const id = barang?.id ?? "";
                const kategoriNama = barang?.kategori_nama ?? "";
                const kategoriId = barang?.kategori_id ?? "";
                return `<option value="${nama}" label="${nama} — ${meta}" data-barang-id="${id}" data-kategori-id="${kategoriId}" data-kategori-nama="${kategoriNama}"></option>`;
            })
            .join("");
    };

    const refreshBarangAutocomplete = () => {
        renderOptions();
        if (barangInput.value.trim()) {
            barangInput.dispatchEvent(new Event("input", { bubbles: true }));
        }
    };

    kategoriInput.addEventListener("input", refreshBarangAutocomplete);
    kategoriInput.addEventListener("change", refreshBarangAutocomplete);
    refreshBarangAutocomplete();
};

window.initPindahBarangFilterAutocomplete = function (root = document) {
    const form = root.querySelector(
        'form.filter-panel[action$="/pindah-barang"]',
    );
    const asalInput = form?.querySelector('input[name="asal"]');
    const ruanganDatalist = document.getElementById(
        "daftar-ruangan-pindah-barang",
    );
    const kategoriInput = form?.querySelector('input[name="kategori"]');
    const kategoriDatalist = document.getElementById(
        "daftar-kategori-pindah-barang-filter",
    );
    const barangInput = form?.querySelector('input[name="barang"]');
    const barangDatalist = document.getElementById(
        "daftar-barang-pindah-barang-filter",
    );

    if (
        !form ||
        !asalInput ||
        !ruanganDatalist ||
        !kategoriInput ||
        !kategoriDatalist ||
        !barangInput ||
        !barangDatalist ||
        barangDatalist.dataset.pindahBarangFilterReady === "true"
    ) {
        return;
    }

    barangDatalist.dataset.pindahBarangFilterReady = "true";

    const normalizeText = (value) =>
        String(value || "")
            .trim()
            .toLowerCase();

    const defaultBarangOptions = (() => {
        const raw = barangDatalist.dataset.defaultOptions;
        if (raw) {
            try {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) return parsed;
            } catch (_) {}
        }
        return [];
    })();

    const defaultKategoriOptions = Array.from(
        kategoriDatalist.querySelectorAll("option"),
    ).map((option) => ({
        nama: option.value || "",
        label: option.getAttribute("label") || "",
    }));

    const getAsalBarangOptions = () => {
        const selectedAsal = (asalInput.value || "").trim();
        if (!selectedAsal) return null;
        const option = Array.from(ruanganDatalist.options).find(
            (item) => item.value === selectedAsal,
        );
        const raw = option?.getAttribute("data-barang-options") || "";
        if (!raw) return [];

        const normalized = String(raw)
            .replaceAll("&quot;", '"')
            .replaceAll("&#34;", '"')
            .replaceAll("&amp;", "&");

        try {
            const parsed = JSON.parse(normalized);
            return Array.isArray(parsed) ? parsed : [];
        } catch (_) {
            return [];
        }
    };

    const renderOptions = () => {
        const selectedKategori = normalizeText(kategoriInput.value);
        const asalBarang = getAsalBarangOptions();
        const sourceBarang = Array.isArray(asalBarang)
            ? asalBarang
            : defaultBarangOptions;

        const filteredBarang = sourceBarang.filter((barang) => {
            if (!selectedKategori) return true;
            return (
                normalizeText(barang?.kategori_nama || "") === selectedKategori
            );
        });

        barangDatalist.innerHTML = filteredBarang
            .map((barang) => {
                const nama = barang?.nama ?? "";
                const meta = barang?.meta ?? "";
                const id = barang?.id ?? "";
                const kategoriNama = barang?.kategori_nama ?? "";
                const kategoriId = barang?.kategori_id ?? "";
                return `<option value="${nama}" label="${nama} — ${meta}" data-barang-id="${id}" data-kategori-id="${kategoriId}" data-kategori-nama="${kategoriNama}"></option>`;
            })
            .join("");

        if (Array.isArray(asalBarang)) {
            const kategoriMap = new Map();
            asalBarang.forEach((barang) => {
                const kategoriNama = String(barang?.kategori_nama || "").trim();
                if (!kategoriNama) return;
                const existing = kategoriMap.get(kategoriNama) || {
                    nama: kategoriNama,
                    total: 0,
                };
                existing.total += 1;
                kategoriMap.set(kategoriNama, existing);
            });

            kategoriDatalist.innerHTML = Array.from(kategoriMap.values())
                .sort((a, b) => a.nama.localeCompare(b.nama, "id-ID"))
                .map(
                    (kategori) =>
                        `<option value="${kategori.nama}" label="${kategori.nama} — ${kategori.total} barang pindah"></option>`,
                )
                .join("");
        } else {
            kategoriDatalist.innerHTML = defaultKategoriOptions
                .map(
                    (kategori) =>
                        `<option value="${kategori.nama}" label="${kategori.label}"></option>`,
                )
                .join("");
        }
    };

    const refreshAutocomplete = () => {
        renderOptions();
        if (barangInput.value.trim()) {
            barangInput.dispatchEvent(new Event("input", { bubbles: true }));
        }
    };

    asalInput.addEventListener("input", refreshAutocomplete);
    asalInput.addEventListener("change", refreshAutocomplete);
    kategoriInput.addEventListener("input", refreshAutocomplete);
    kategoriInput.addEventListener("change", refreshAutocomplete);
    refreshAutocomplete();
};

window.initStokOpnameFilterAutocomplete = function (root = document) {
    const form = root.querySelector(
        'form.filter-panel[action$="/stok-opname"]',
    );
    const kategoriInput = form?.querySelector('input[name="kategori"]');
    const barangInput = form?.querySelector('input[name="cari"]');
    const datalist = document.getElementById(
        "daftar-rekomendasi-barang-stok-opname",
    );

    if (
        !form ||
        !kategoriInput ||
        !barangInput ||
        !datalist ||
        datalist.dataset.stokOpnameFilterReady === "true"
    ) {
        return;
    }

    datalist.dataset.stokOpnameFilterReady = "true";

    const normalizeText = (value) =>
        String(value || "")
            .trim()
            .toLowerCase();

    const defaultBarangOptions = (() => {
        const raw = datalist.dataset.defaultOptions;
        if (raw) {
            try {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed)) return parsed;
            } catch (_) {}
        }

        return Array.from(datalist.querySelectorAll("option")).map(
            (option) => ({
                nama: option.value || "",
                meta: option.getAttribute("label") || "",
                id: option.getAttribute("data-barang-id") || "",
                kategori_nama: option.getAttribute("data-kategori-nama") || "",
                kategori_id: option.getAttribute("data-kategori-id") || "",
            }),
        );
    })();

    const renderOptions = () => {
        const selectedKategori = normalizeText(kategoriInput.value);
        const filtered = defaultBarangOptions.filter((barang) => {
            if (!selectedKategori) return true;
            return (
                normalizeText(barang?.kategori_nama || "") === selectedKategori
            );
        });

        datalist.innerHTML = filtered
            .map((barang) => {
                const nama = barang?.nama ?? "";
                const meta = barang?.meta ?? "";
                const id = barang?.id ?? "";
                const kategoriNama = barang?.kategori_nama ?? "";
                const kategoriId = barang?.kategori_id ?? "";
                return `<option value="${nama}" label="${nama} — ${meta}" data-barang-id="${id}" data-kategori-id="${kategoriId}" data-kategori-nama="${kategoriNama}"></option>`;
            })
            .join("");
    };

    const refreshBarangAutocomplete = () => {
        renderOptions();
        if (barangInput.value.trim()) {
            barangInput.dispatchEvent(new Event("input", { bubbles: true }));
        }
    };

    kategoriInput.addEventListener("input", refreshBarangAutocomplete);
    kategoriInput.addEventListener("change", refreshBarangAutocomplete);
    refreshBarangAutocomplete();
};

window.initPenarikanDetailControls = function (root = document) {
    const ruanganInput = root.querySelector("#ruangan_name_display_detail");
    const ruanganHidden = root.querySelector("#ruangan_id_hidden_detail");
    const ruanganDatalist = root.querySelector(
        "#daftar-ruangan-penarikan-detail",
    );
    const deleteModal = root.querySelector("#barang-keluar-delete-modal");

    if (ruanganInput && ruanganHidden && ruanganDatalist) {
        const syncRuanganHidden = () => {
            const value = ruanganInput.value.trim();

            if (value === "" || value.toLowerCase() === "belum dipilih") {
                ruanganHidden.value = "";
                return;
            }

            const option = Array.from(ruanganDatalist.options).find(
                (item) => item.value === value,
            );
            ruanganHidden.value = option?.dataset.id ?? "";
        };

        ruanganInput.addEventListener("input", syncRuanganHidden);
        ruanganInput.addEventListener("change", syncRuanganHidden);
        syncRuanganHidden();
    }
    const deleteOpenButton = root.querySelector("[data-delete-modal-open]");
    const deleteCloseButtons = root.querySelectorAll(
        "[data-delete-modal-close]",
    );

    if (deleteModal && deleteOpenButton) {
        deleteOpenButton.addEventListener("click", function () {
            deleteModal.classList.remove("hidden");
            deleteModal.setAttribute("aria-hidden", "false");
        });

        deleteCloseButtons.forEach(function (button) {
            button.addEventListener("click", function () {
                deleteModal.classList.add("hidden");
                deleteModal.setAttribute("aria-hidden", "true");
            });
        });
    }

    const wrapper = root.querySelector("[data-items-wrapper]");
    const addButton = root.querySelector("[data-add-item]");
    const template = root.querySelector("#penarikan-item-template");
    const totalItems = root.querySelector("#total-items");

    if (!wrapper || !addButton || !template || !totalItems) {
        return;
    }

    const updateTotal = () => {
        totalItems.textContent =
            wrapper.querySelectorAll("[data-item-row]").length;
    };

    let nextIndex =
        Array.from(wrapper.querySelectorAll('[name^="items["]')).reduce(
            (max, field) => {
                const maxMatch = field.name.match(/^items\[(\d+)\]/);
                return maxMatch ? Math.max(max, Number(maxMatch[1])) : max;
            },
            -1,
        ) + 1;

    const bindRemoveButtons = () => {
        wrapper.querySelectorAll("[data-remove-item]").forEach((button) => {
            button.onclick = () => {
                if (wrapper.querySelectorAll("[data-item-row]").length === 1) {
                    return;
                }
                button.closest("[data-item-row]")?.remove();
                updateTotal();
            };
        });
    };

    addButton.addEventListener("click", () => {
        const index = nextIndex++;
        const fieldName = `items[${index}]`;
        const fieldId = `barang-keluar-item-${index}`;
        let html = template.innerHTML.replaceAll("__NAME__", fieldName);
        html = html.replaceAll("__ID__", fieldId);
        wrapper.insertAdjacentHTML("beforeend", html);
        bindRemoveButtons();

        window.initRichAutocomplete?.();
        window.initCharacterLimitGuards?.(wrapper);
        updateTotal();
    });

    bindRemoveButtons();
    window.initRichAutocomplete?.(wrapper);
    updateTotal();
};

window.initExportCurrentQueryLinks = function () {
    if (document.documentElement.dataset.exportCurrentQueryReady === "true") {
        return;
    }

    document.documentElement.dataset.exportCurrentQueryReady = "true";

    document.addEventListener("click", function (event) {
        const link = event.target?.closest?.("a[href]");
        if (!link) {
            return;
        }

        const href = link.getAttribute("href") || "";
        const isOptIn = link.matches('a[data-export-current-query="true"]');
        const isExportRoute = /\/export\/(docx|pdf)(\?.*)?$/i.test(href);
        if (!isOptIn && !isExportRoute) {
            return;
        }

        event.preventDefault();
        if (!href) {
            return;
        }

        const base = href.split("?")[0];
        window.location.href = `${base}${window.location.search || ""}`;
    });
};

window.initCriticalPageEnhancements = function (root = document) {
    window.initRuanganFilterMultiPickers?.(root);
    window.initFilterPanelToggles?.(root);
    window.initTableColumnVisibilityControls?.(root);
    window.initLogHapusDirectActions?.(root);
    window.initConfirmForms?.(root);
    window.initConfirmBulkDeleteForms?.(root);
    window.initExportCurrentQueryLinks?.();
};

window.initInlineViewGuards = function (root = document) {
    const readonlyScopes = [
        ".log-hapus-readonly-ruangan",
        ".log-hapus-readonly-bm",
        ".log-hapus-readonly-bk",
        ".log-hapus-readonly-so",
        "[data-readonly-form-scope]",
    ];

    readonlyScopes.forEach((selector) => {
        root.querySelectorAll(selector).forEach((scope) => {
            if (scope.dataset.readonlyGuardReady === "true") return;
            scope.dataset.readonlyGuardReady = "true";

            scope.querySelectorAll("input, textarea").forEach((el) => {
                if (el.type === "hidden") return;
                if (el.type === "file") {
                    el.disabled = true;
                    return;
                }
                el.readOnly = true;
            });

            scope.querySelectorAll("select").forEach((el) => {
                el.disabled = true;
            });
        });
    });

    root.querySelectorAll("[data-delete-modal-id]").forEach((modal) => {
        const modalId = modal.getAttribute("data-delete-modal-id");
        if (!modalId || modal.dataset.modalReady === "true") return;
        modal.dataset.modalReady = "true";

        const openButtons = Array.from(
            document.querySelectorAll(`[data-delete-modal-open="${modalId}"]`),
        );
        const closeButtons = modal.querySelectorAll(
            "[data-delete-modal-close]",
        );

        const openModal = () => {
            modal.classList.remove("hidden");
            modal.setAttribute("aria-hidden", "false");
            document.body.classList.add("overflow-hidden");
        };

        const closeModal = () => {
            modal.classList.add("hidden");
            modal.setAttribute("aria-hidden", "true");
            document.body.classList.remove("overflow-hidden");
        };

        openButtons.forEach((button) =>
            button.addEventListener("click", openModal),
        );
        closeButtons.forEach((button) =>
            button.addEventListener("click", closeModal),
        );
        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape") closeModal();
        });
    });
};

window.initCharacterLimitGuards = function (root = document) {
    const scope =
        root && typeof root.querySelectorAll === "function" ? root : document;
    const rules = [
        { test: (name) => name === "username", limit: 30, label: "Username" },
        { test: (name) => name === "email", limit: 100, label: "Email" },
        {
            test: (name) =>
                ["password", "password_confirmation"].includes(name),
            limit: 72,
            label: "Password",
        },
        { test: (name) => name === "name", limit: 30, label: "Nama role" },
        {
            test: (name) =>
                name === "nama_kategori" || name === "kategori_nama",
            limit: 50,
            label: "Nama kategori",
        },
        {
            test: (name) =>
                name === "nama_barang" || /\[barang_nama\]$/.test(name),
            limit: 80,
            label: "Nama barang",
        },
        {
            test: (name) =>
                name === "nama_ruangan" ||
                name === "sumber_ruangan_name_display" ||
                name === "ruangan_name_display",
            limit: 60,
            label: "Nama ruangan",
        },
        { test: (name) => name === "sumber", limit: 80, label: "Sumber" },
        {
            test: (name) =>
                [
                    "catatan",
                    "ulasan",
                    "alasan_penolakan",
                    "alasan_penolakan_input",
                ].includes(name),
            limit: 255,
            label: "Catatan/ulasan",
        },
    ];

    function ruleFor(input) {
        const name = input.getAttribute("name") || "";
        return rules.find((rule) => rule.test(name));
    }

    function warn(input, rule) {
        const last = Number(input.dataset.limitWarnAt || 0);
        const now = Date.now();
        if (now - last < 1200) return;
        input.dataset.limitWarnAt = String(now);
        alert(`${rule.label} maksimal ${rule.limit} karakter.`);
    }

    scope
        .querySelectorAll(
            'input[type="text"], input[type="email"], input[type="password"], textarea',
        )
        .forEach((input) => {
            if (input.dataset.characterLimitReady === "true") return;
            const rule = ruleFor(input);
            if (!rule) return;

            input.dataset.characterLimitReady = "true";
            input.maxLength = rule.limit;
            input.setAttribute("maxlength", String(rule.limit));

            input.addEventListener("beforeinput", (event) => {
                if (!event.data || event.inputType?.startsWith("delete"))
                    return;
                const start = input.selectionStart ?? input.value.length;
                const end = input.selectionEnd ?? input.value.length;
                const nextLength =
                    input.value.length - (end - start) + event.data.length;
                if (nextLength > rule.limit) {
                    warn(input, rule);
                }
            });

            input.addEventListener("paste", (event) => {
                const text = event.clipboardData?.getData("text") || "";
                const start = input.selectionStart ?? input.value.length;
                const end = input.selectionEnd ?? input.value.length;
                const nextLength =
                    input.value.length - (end - start) + text.length;
                if (nextLength > rule.limit) {
                    warn(input, rule);
                }
            });

            input.addEventListener("input", () => {
                if (input.value.length > rule.limit) {
                    input.value = input.value.slice(0, rule.limit);
                    warn(input, rule);
                }
            });
        });
};

window.initNumberLimitGuards = function (root = document) {
    const scope =
        root && typeof root.querySelectorAll === "function" ? root : document;
    const rules = [
        {
            test: (name) =>
                name === "dana_keluar" ||
                name === "dana_min" ||
                name === "dana_max",
            limit: 999999999999,
            label: "Dana",
        },
        {
            test: (name) =>
                name === "qty" ||
                name === "stok_min" ||
                name === "stok_max" ||
                /\[(jumlah_baik|jumlah_kurang_baik|jumlah_rusak)\]$/.test(name),
            limit: 999999,
            label: "Jumlah/stok",
        },
    ];

    const ruleFor = (input) => {
        const name = input.getAttribute("name") || "";
        return rules.find((rule) => rule.test(name));
    };

    const warn = (input, rule) => {
        const last = Number(input.dataset.numberLimitWarnAt || 0);
        const now = Date.now();
        if (now - last < 1200) return;
        input.dataset.numberLimitWarnAt = String(now);
        alert(`${rule.label} maksimal ${rule.limit.toLocaleString("id-ID")}.`);
    };

    scope.querySelectorAll('input[type="number"]').forEach((input) => {
        const rule = ruleFor(input);
        if (!rule) return;
        input.setAttribute("max", String(rule.limit));
        if (!input.hasAttribute("min")) input.setAttribute("min", "0");
        input.setAttribute("step", input.getAttribute("step") || "1");
    });

    if (document.documentElement.dataset.numberLimitGuardReady === "true")
        return;
    document.documentElement.dataset.numberLimitGuardReady = "true";

    const enforce = (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement) || input.type !== "number")
            return;
        const rule = ruleFor(input);
        if (!rule || input.value === "") return;
        const value = Number(input.value);
        if (!Number.isFinite(value)) return;
        if (value > rule.limit) {
            input.value = String(rule.limit);
            warn(input, rule);
            input.dispatchEvent(new Event("input", { bubbles: true }));
        }
        if (value < 0) {
            input.value = "0";
        }
    };

    document.addEventListener("input", enforce);
    document.addEventListener("change", enforce);
};

window.initLogEditDetails = function (root = document) {
    const scope =
        root && typeof root.querySelectorAll === "function" ? root : document;
    scope
        .querySelectorAll("[data-log-edit-detail-toggle]")
        .forEach((button) => {
            if (button.dataset.logEditDetailReady === "true") return;
            button.dataset.logEditDetailReady = "true";

            button.addEventListener("click", () => {
                const targetId = button.getAttribute(
                    "data-log-edit-detail-toggle",
                );
                const row = targetId ? document.getElementById(targetId) : null;
                if (!row) return;

                const willOpen = row.classList.contains("hidden");
                document
                    .querySelectorAll("[data-log-edit-detail-row]")
                    .forEach((item) => item.classList.add("hidden"));
                document
                    .querySelectorAll("[data-log-edit-detail-toggle]")
                    .forEach((item) => {
                        item.textContent =
                            item.getAttribute("data-open-text") || "Detail";
                        item.classList.remove("table-action--primary");
                        item.classList.add("table-action--neutral");
                    });

                if (willOpen) {
                    row.classList.remove("hidden");
                    document
                        .querySelectorAll(
                            `[data-log-edit-detail-toggle="${targetId}"]`,
                        )
                        .forEach((item) => {
                            item.textContent =
                                item.getAttribute("data-close-text") || "Tutup";
                            item.classList.remove("table-action--neutral");
                            item.classList.add("table-action--primary");
                        });
                    row.scrollIntoView({
                        behavior: "smooth",
                        block: "nearest",
                    });
                }
            });
        });
};

window.initSortDirectionButtons = function (root = document) {
    const scope =
        root && typeof root.querySelectorAll === "function" ? root : document;
    scope.querySelectorAll('button[name="arah"]').forEach((button) => {
        if (button.dataset.sortDirectionReady === "true") return;
        button.dataset.sortDirectionReady = "true";

        button.addEventListener("click", () => {
            const form = button.closest("form");
            if (!form) return;

            form.querySelectorAll('button[name="arah"]').forEach((item) => {
                item.classList.remove("table-action--primary");
                item.classList.add("table-action--neutral");
            });

            button.classList.remove("table-action--neutral");
            button.classList.add("table-action--primary");
        });
    });
};

window.initImageFileSizeAlerts = function (root = document) {
    const scope =
        root && typeof root.querySelectorAll === "function" ? root : document;
    scope
        .querySelectorAll('input[type="file"][accept*="image"]')
        .forEach((input) => {
            if (input.dataset.imageSizeAlertReady === "true") return;
            input.dataset.imageSizeAlertReady = "true";

            input.addEventListener("change", () => {
                const maxSize = 2 * 1024 * 1024;
                const files = Array.from(input.files || []);
                const tooLarge = files.find((file) => file.size > maxSize);
                if (!tooLarge) return;

                alert(
                    `Ukuran gambar maksimal 2 MB. File "${tooLarge.name}" terlalu besar.`,
                );
                input.value = "";
                input.dispatchEvent(new Event("input", { bubbles: true }));
            });
        });
};

window.initLogoCropper = function (root = document) {
    const forms = root.querySelectorAll?.("[data-logo-crop-form]") || [];

    forms.forEach((form) => {
        if (form.dataset.logoCropReady === "true") return;
        form.dataset.logoCropReady = "true";

        const input = form.querySelector("[data-logo-crop-input]");
        const hidden = form.querySelector("[data-logo-crop-data]");
        const modal = form.querySelector("[data-logo-crop-modal]");
        const canvas = form.querySelector("[data-logo-crop-canvas]");
        const zoomInput = form.querySelector("[data-logo-crop-zoom]");
        const widthInput = form.querySelector("[data-logo-crop-width]");
        const applyButton = form.querySelector("[data-logo-crop-apply]");
        const cancelButtons = form.querySelectorAll("[data-logo-crop-cancel]");
        const resultWrap = form.querySelector("[data-logo-crop-result]");
        const resultImage = resultWrap?.querySelector("img");

        if (
            !input ||
            !hidden ||
            !modal ||
            !canvas ||
            !zoomInput ||
            !widthInput ||
            !applyButton
        )
            return;

        const ctx = canvas.getContext("2d");
        const image = new Image();
        let imageReady = false;
        let scale = 1;
        let minScale = 1;
        let offsetX = 0;
        let offsetY = 0;
        let dragging = false;
        let lastX = 0;
        let lastY = 0;

        const size = canvas.width;
        let cropWidthRatio = 0.9;
        const cropHeightRatio = 0.26;
        let cropWidth = Math.round(size * cropWidthRatio);
        let cropHeight = Math.round(size * cropHeightRatio);
        let cropX = Math.round((size - cropWidth) / 2);
        let cropY = Math.round((size - cropHeight) / 2);

        const updateCropBox = () => {
            cropWidth = Math.round(size * cropWidthRatio);
            cropHeight = Math.round(size * cropHeightRatio);
            cropX = Math.round((size - cropWidth) / 2);
            cropY = Math.round((size - cropHeight) / 2);
        };

        const updateZoomRange = () => {
            if (!imageReady) return;
            minScale = Math.min(
                cropWidth / image.width,
                cropHeight / image.height,
            );
            const coverScale = Math.max(
                cropWidth / image.width,
                cropHeight / image.height,
            );
            zoomInput.min = String(minScale);
            zoomInput.max = String(Math.max(minScale * 10, coverScale * 4));
            zoomInput.step = String(Math.max(minScale / 100, 0.01));
            if (scale < minScale) {
                scale = minScale;
                zoomInput.value = String(scale);
            }
        };

        const clampOffsets = () => {
            const drawW = image.width * scale;
            const drawH = image.height * scale;

            if (drawW <= cropWidth) {
                offsetX = Math.min(
                    cropX + cropWidth - drawW,
                    Math.max(cropX, offsetX),
                );
            } else {
                offsetX = Math.min(
                    cropX,
                    Math.max(cropX + cropWidth - drawW, offsetX),
                );
            }

            if (drawH <= cropHeight) {
                offsetY = Math.min(
                    cropY + cropHeight - drawH,
                    Math.max(cropY, offsetY),
                );
            } else {
                offsetY = Math.min(
                    cropY,
                    Math.max(cropY + cropHeight - drawH, offsetY),
                );
            }
        };

        const draw = () => {
            if (!imageReady) return;
            clampOffsets();
            ctx.clearRect(0, 0, size, size);
            ctx.fillStyle = "#f8fafc";
            ctx.fillRect(0, 0, size, size);
            ctx.drawImage(
                image,
                offsetX,
                offsetY,
                image.width * scale,
                image.height * scale,
            );
            ctx.fillStyle = "rgba(15, 23, 42, 0.55)";
            ctx.fillRect(0, 0, size, cropY);
            ctx.fillRect(
                0,
                cropY + cropHeight,
                size,
                size - cropY - cropHeight,
            );
            ctx.fillRect(0, cropY, cropX, cropHeight);
            ctx.fillRect(
                cropX + cropWidth,
                cropY,
                size - cropX - cropWidth,
                cropHeight,
            );
            ctx.strokeStyle = "#ffffff";
            ctx.lineWidth = 3;
            ctx.strokeRect(
                cropX + 1.5,
                cropY + 1.5,
                cropWidth - 3,
                cropHeight - 3,
            );
        };

        const openModal = () => {
            modal.classList.remove("hidden");
            modal.setAttribute("aria-hidden", "false");
            document.body.classList.add("overflow-hidden");
        };

        const closeModal = () => {
            modal.classList.add("hidden");
            modal.setAttribute("aria-hidden", "true");
            document.body.classList.remove("overflow-hidden");
        };

        input.addEventListener("change", () => {
            const file = input.files?.[0];
            hidden.value = "";
            resultWrap?.classList.add("hidden");
            if (!file) return;
            if (!file.type.match(/^image\/(png|jpeg|webp)$/)) {
                alert("Logo harus berformat JPG, JPEG, PNG, atau WebP.");
                input.value = "";
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                alert("Ukuran logo maksimal 2 MB.");
                input.value = "";
                return;
            }

            const reader = new FileReader();
            reader.onload = () => {
                imageReady = false;
                image.onload = () => {
                    cropWidthRatio = Number(widthInput.value) || 0.9;
                    updateCropBox();
                    imageReady = true;
                    updateZoomRange();
                    scale = minScale;
                    zoomInput.value = String(scale);
                    offsetX = cropX + (cropWidth - image.width * scale) / 2;
                    offsetY = cropY + (cropHeight - image.height * scale) / 2;
                    openModal();
                    draw();
                };
                image.src = reader.result;
            };
            reader.readAsDataURL(file);
        });

        widthInput.addEventListener("input", () => {
            if (!imageReady) return;
            cropWidthRatio = Number(widthInput.value) || 0.9;
            updateCropBox();
            updateZoomRange();
            offsetX = cropX + (cropWidth - image.width * scale) / 2;
            offsetY = cropY + (cropHeight - image.height * scale) / 2;
            draw();
        });

        zoomInput.addEventListener("input", () => {
            const oldScale = scale;
            scale = Number(zoomInput.value) || minScale;
            const centerX = cropX + cropWidth / 2;
            const centerY = cropY + cropHeight / 2;
            offsetX = centerX - ((centerX - offsetX) / oldScale) * scale;
            offsetY = centerY - ((centerY - offsetY) / oldScale) * scale;
            draw();
        });

        const pointerPos = (event) => {
            const rect = canvas.getBoundingClientRect();
            const touch = event.touches?.[0];
            return {
                x: (touch?.clientX ?? event.clientX) - rect.left,
                y: (touch?.clientY ?? event.clientY) - rect.top,
            };
        };

        const startDrag = (event) => {
            event.preventDefault();
            dragging = true;
            const pos = pointerPos(event);
            lastX = pos.x;
            lastY = pos.y;
        };
        const moveDrag = (event) => {
            if (!dragging) return;
            event.preventDefault();
            const pos = pointerPos(event);
            offsetX += pos.x - lastX;
            offsetY += pos.y - lastY;
            lastX = pos.x;
            lastY = pos.y;
            draw();
        };
        const endDrag = () => {
            dragging = false;
        };

        canvas.addEventListener("mousedown", startDrag);
        canvas.addEventListener("touchstart", startDrag, { passive: false });
        window.addEventListener("mousemove", moveDrag);
        window.addEventListener("touchmove", moveDrag, { passive: false });
        window.addEventListener("mouseup", endDrag);
        window.addEventListener("touchend", endDrag);

        applyButton.addEventListener("click", () => {
            if (!imageReady) return;
            const output = document.createElement("canvas");
            const outputHeight = 280;
            const outputWidth = Math.round(
                outputHeight * (cropWidth / cropHeight),
            );
            output.width = outputWidth;
            output.height = outputHeight;
            const outCtx = output.getContext("2d");
            outCtx.clearRect(0, 0, output.width, output.height);
            const ratioX = output.width / cropWidth;
            const ratioY = output.height / cropHeight;
            outCtx.drawImage(
                image,
                (offsetX - cropX) * ratioX,
                (offsetY - cropY) * ratioY,
                image.width * scale * ratioX,
                image.height * scale * ratioY,
            );
            const dataUrl = output.toDataURL("image/png");
            hidden.value = dataUrl;
            if (resultImage) resultImage.src = dataUrl;
            resultWrap?.classList.remove("hidden");
            closeModal();
        });

        cancelButtons.forEach((button) =>
            button.addEventListener("click", () => {
                closeModal();
                if (!hidden.value) input.value = "";
            }),
        );

        form.addEventListener("submit", (event) => {
            if (input.files?.length && !hidden.value) {
                event.preventDefault();
                alert("Potong logo terlebih dahulu sebelum menyimpan.");
                openModal();
            }
        });
    });
};

window.initPageEnhancements = function (root = document) {
    window.initCriticalPageEnhancements?.(root);
    window.initCharacterLimitGuards?.(root);
    window.initLogEditDetails?.(root);
    window.initNumberLimitGuards?.(root);
    window.initSortDirectionButtons?.(root);
    window.initImageFileSizeAlerts?.(root);
    window.initLogoCropper?.(root);
    window.initDashboardChart?.(root);
    window.initRichAutocomplete?.(root);
    window.initSmartDatalist?.(root);
    window.initInlineTogglePanels?.(root);
    window.initAutoFilterForms?.(root);
    window.initBarangKeluarAjaxFilter?.(root);
    window.initTableTruncateControls?.(root);
    window.initBulkDeleteControls?.(root);
    window.initBulkActionControls?.(root);
    window.initBulkRestoreControls?.(root);
    window.initRuanganSecondaryPickers?.(root);
    window.initRoleEditor?.(root);
    window.initLogHapusDirectActions?.(root);
    window.initConfirmForms?.(root);
    window.initRuanganPicPicker?.(root);
    window.initPindahBarangFilters?.(root);
    window.initPindahBarangForms?.(root);
    window.initBarangMasukForms?.(root); // New call
    window.initStokOpnameForm?.(root);
    window.initStokOpnameEditForm?.(root);
    window.initPenarikanFormControls?.(root);
    window.initPenarikanDetailControls?.(root);
    window.initBarangFilterAutocomplete?.(root);
    window.initBarangKeluarFilterAutocomplete?.(root);
    window.initRuanganFilterAutocomplete?.(root);
    window.initPindahBarangFilterAutocomplete?.(root);
    window.initStokOpnameFilterAutocomplete?.(root);
    window.initRuanganGuruFilters?.(root);
    window.initImportDataPreview?.(root);
    window.initInlineViewGuards?.(root);
    window.initDoubleSubmitGuards?.(root);
};

document.addEventListener("DOMContentLoaded", function () {
    const sidebar = document.getElementById("sidebar");
    const sidebarToggle = document.getElementById("sidebar-toggle");
    const sidebarClose = document.getElementById("sidebar-close");
    const sidebarBackdrop = document.getElementById("sidebar-backdrop");

    if (sidebar && sidebarToggle && sidebarBackdrop) {
        function toggleSidebar(open) {
            const isOpen =
                typeof open === "boolean"
                    ? open
                    : !sidebar.classList.contains("sidebar--open");
            sidebar.classList.toggle("sidebar--open", isOpen);
            sidebarBackdrop.classList.toggle("hidden", !isOpen);
            sidebarToggle.setAttribute(
                "aria-expanded",
                isOpen ? "true" : "false",
            );
            document.body.style.overflow = isOpen ? "hidden" : "";
        }

        sidebarToggle.addEventListener("click", () => toggleSidebar(true));
        sidebarClose?.addEventListener("click", () => toggleSidebar(false));
        sidebarBackdrop.addEventListener("click", () => toggleSidebar(false));
        document.addEventListener("keydown", (event) => {
            if (event.key === "Escape") toggleSidebar(false);
        });
        sidebar.querySelectorAll(".sidebar__link").forEach((link) => {
            link.addEventListener("click", () => {
                if (window.innerWidth < 1024) toggleSidebar(false);
            });
        });
    }

    window.initPageEnhancements?.();

    const runInit = () => {
        window.initPageEnhancements?.();
    };
    if ("requestIdleCallback" in window) {
        window.requestIdleCallback(runInit, { timeout: 250 });
    } else {
        window.requestAnimationFrame(() => window.setTimeout(runInit, 0));
    }

    const accountRoot = document.querySelector("[data-account-dropdown]");
    const accountTrigger = document.querySelector("[data-account-trigger]");
    const accountMenu = document.querySelector("[data-account-menu]");

    if (accountRoot && accountTrigger && accountMenu) {
        function closeAccountMenu() {
            accountMenu.classList.add("hidden");
            accountTrigger.setAttribute("aria-expanded", "false");
        }

        accountTrigger.addEventListener("click", function () {
            const isHidden = accountMenu.classList.contains("hidden");
            accountMenu.classList.toggle("hidden");
            accountTrigger.setAttribute(
                "aria-expanded",
                isHidden ? "true" : "false",
            );
        });
        document.addEventListener("click", function (event) {
            if (!accountRoot.contains(event.target)) closeAccountMenu();
        });
    }

    const chatRoot = document.getElementById("ai-chat-root");
    const openButton = document.getElementById("ai-chat-open");
    const closeButton = document.getElementById("ai-chat-close");
    const backdrop = document.getElementById("ai-chat-backdrop");
    const form = document.getElementById("ai-chat-form");
    const input = document.getElementById("ai-chat-input");
    const messages = document.getElementById("ai-chat-messages");
    const sendButton = document.getElementById("ai-chat-send");
    const status = document.getElementById("ai-chat-status");
    const csrf = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute("content");

    if (
        !chatRoot ||
        !openButton ||
        !closeButton ||
        !backdrop ||
        !form ||
        !input ||
        !messages ||
        !sendButton
    ) {
        return;
    }

    function openChat() {
        chatRoot.hidden = false;
        chatRoot.classList.remove("hidden");
        chatRoot.setAttribute("aria-hidden", "false");
        window.setTimeout(() => input.focus(), 50);
    }

    function closeChat() {
        chatRoot.hidden = true;
        chatRoot.classList.add("hidden");
        chatRoot.setAttribute("aria-hidden", "true");
    }

    function addMessage(role, text, isTyping = false) {
        const row = document.createElement("div");
        row.className =
            "ai-chat__message " +
            (role === "user"
                ? "ai-chat__message--user"
                : "ai-chat__message--ai");
        const bubble = document.createElement("div");
        bubble.className =
            "ai-chat__bubble " +
            (role === "user" ? "ai-chat__bubble--user" : "ai-chat__bubble--ai");
        bubble.innerHTML = isTyping
            ? '<div class="ai-chat__typing"><span></span><span></span><span></span></div>'
            : "";
        if (!isTyping) bubble.textContent = text;
        row.appendChild(bubble);
        messages.appendChild(row);
        messages.scrollTop = messages.scrollHeight;
        return row;
    }

    async function sendMessage(message) {
        const typing = addMessage("ai", "", true);
        sendButton.disabled = true;
        if (status) status.textContent = "Sedang memproses...";
        try {
            const response = await fetch("/ai-chat", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": csrf || "",
                },
                body: JSON.stringify({ pesan: message }),
            });
            const data = await response.json();
            typing.remove();
            addMessage("ai", data.jawaban || "Maaf, jawaban belum tersedia.");
            if (status) status.textContent = "Gemini 2.5 Flash";
        } catch (_) {
            typing.remove();
            addMessage(
                "ai",
                "Chat AI belum bisa menjawab sekarang. Coba lagi.",
            );
            if (status) status.textContent = "Koneksi chat bermasalah";
        } finally {
            sendButton.disabled = false;
        }
    }

    openButton.addEventListener("click", openChat);
    closeButton.addEventListener("click", closeChat);
    backdrop.addEventListener("click", closeChat);
    form.addEventListener("submit", function (event) {
        event.preventDefault();
        const message = input.value.trim();
        if (!message) return;
        addMessage("user", message);
        input.value = "";
        sendMessage(message);
    });
    input.addEventListener("keydown", function (event) {
        if (event.key === "Enter" && !event.shiftKey) {
            event.preventDefault();
            form.requestSubmit();
        }
    });
});
