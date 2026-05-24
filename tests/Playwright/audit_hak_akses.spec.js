
import { test, expect, chromium } from '@playwright/test';
import fs from 'fs';

const BASE_URL = 'http://localhost:8000';
const USERS = {
  superadmin: { username: 'superadmin', password: 'password' },
  manager: { username: 'manager', password: 'password' },
  guru: { username: 'guru', password: 'password' }
};

const ROLE_SLUGS = {
  superadmin: 'admin',
  manager: 'manager',
  guru: 'teacher'
};

const PERM_TO_UI = {
  'dashboard.view': { type: 'page', url: '/dasbor', sidebar: 'Dasbor' },
  'kategori.view': { type: 'page', url: '/kategori', sidebar: 'Kategori' },
  'kategori.manage': { type: 'element', url: '/kategori', sidebar: 'Kategori', element: 'button:has-text("Tambah Kategori")' },
  'kategori.bulk_delete': { type: 'element', url: '/kategori', sidebar: 'Kategori', element: 'button:has-text("Hapus Massal")' },
  'barang.view': { type: 'page', url: '/barang', sidebar: 'Barang' },
  'barang.manage': { type: 'element', url: '/barang', sidebar: 'Barang', element: 'button:has-text("Tambah Barang")' },
  'barang_masuk.view': { type: 'page', url: '/barang-masuk', sidebar: 'Barang Masuk' },
  'barang_keluar.view': { type: 'page', url: '/barang-keluar', sidebar: 'Barang Keluar' },
  'barang_keluar.review': { type: 'element', url: '/barang-keluar', sidebar: 'Barang Keluar', element: 'a:has-text("Detail")' },
  'stok_opname.view': { type: 'page', url: '/stok-opname', sidebar: 'Stok Opname' },
  'ruangan.view': { type: 'page', url: '/ruangan', sidebar: 'Ruangan' },
  'ruangan.manage': { type: 'element', url: '/ruangan', sidebar: 'Ruangan', element: 'button:has-text("Tambah Ruangan")' },
  'pindah_barang.view': { type: 'page', url: '/pindah-barang', sidebar: 'Pindah Barang' },
  'pindah_barang.review': { type: 'element', url: '/pindah-barang', sidebar: 'Pindah Barang', element: 'a:has-text("Detail")' },
  'log_tambah.view': { type: 'page', url: '/log-tambah', sidebar: 'Log Tambah' },
  'log_edit.view': { type: 'page', url: '/log-edit', sidebar: 'Log Edit' },
  'log_hapus.view': { type: 'page', url: '/log-hapus', sidebar: 'Log Hapus' },
  'akun.manage': { type: 'page', url: '/akun', sidebar: 'Akun' },
  'system_settings.manage': { type: 'page', url: '/website/pengaturan', sidebar: 'NONE' }
};

async function login(page, user) {
  await page.goto(`${BASE_URL}/login`);
  await page.fill('input[name="login"]', user.username);
  await page.fill('input[name="password"]', user.password);
  await page.click('button[type="submit"]');
  await page.waitForURL(url => !url.toString().includes('/login'), { timeout: 15000 });
}

async function setPermission(page, roleSlug, permission, allowed) {
  await page.goto(`${BASE_URL}/website/pengaturan`);
  const checkbox = page.locator(`input[name="permissions[${roleSlug}][]"][value="${permission}"]`);
  await checkbox.first().waitFor({ state: 'visible' });

  if (await checkbox.isChecked() !== allowed) {
    if (allowed) await checkbox.check(); else await checkbox.uncheck();
    await page.click('button:has-text("Simpan Hak Akses")');
    await page.waitForLoadState('networkidle');
  }
}

async function getMatrix(page) {
    await page.goto(`${BASE_URL}/website/pengaturan`);
    const matrix = {};
    const roles = ['manager', 'teacher'];
    for (const role of roles) {
        matrix[role] = {};
        const checkboxes = await page.locator(`input[name="permissions[${role}][]"]`).all();
        for (const cb of checkboxes) {
            const val = await cb.getAttribute('value');
            matrix[role][val] = await cb.isChecked();
        }
    }
    return matrix;
}

test.describe('Hak Akses Matrix Audit', () => {
  let originalMatrix;
  let auditResults = [];

  test.beforeAll(async ({ browser }) => {
    const page = await browser.newPage();
    await login(page, USERS.superadmin);
    originalMatrix = await getMatrix(page);
    await page.close();
  });

  test.afterAll(async ({ browser }) => {
    const page = await browser.newPage();
    await login(page, USERS.superadmin);
    for (const role of Object.keys(originalMatrix)) {
        await page.goto(`${BASE_URL}/website/pengaturan`);
        let changed = false;
        for (const perm of Object.keys(originalMatrix[role])) {
            const cb = page.locator(`input[name="permissions[${role}][]"][value="${perm}"]`);
            const target = originalMatrix[role][perm];
            if (await cb.count() > 0 && await cb.isChecked() !== target) {
                if (target) await cb.check(); else await cb.uncheck();
                changed = true;
            }
        }
        if (changed) {
            await page.click('button:has-text("Simpan Hak Akses")');
            await page.waitForLoadState('networkidle');
        }
    }
    await page.close();
    fs.writeFileSync('hak_akses_audit_report.json', JSON.stringify(auditResults, null, 2));
  });

  const testCases = [
    { role: 'manager', permission: 'dashboard.view' },
    { role: 'guru', permission: 'kategori.view' },
    { role: 'guru', permission: 'kategori.manage' },
    { role: 'manager', permission: 'kategori.bulk_delete' },
    { role: 'guru', permission: 'barang.view' },
    { role: 'manager', permission: 'barang.manage' },
    { role: 'guru', permission: 'barang_masuk.view' },
    { role: 'manager', permission: 'barang_keluar.review' },
    { role: 'guru', permission: 'stok_opname.view' },
    { role: 'manager', permission: 'ruangan.manage' },
    { role: 'guru', permission: 'pindah_barang.view' },
    { role: 'manager', permission: 'pindah_barang.review' },
    { role: 'manager', permission: 'log_tambah.view' },
    { role: 'manager', permission: 'log_edit.view' },
    { role: 'manager', permission: 'log_hapus.view' },
    { role: 'manager', permission: 'akun.manage' },
    { role: 'manager', permission: 'system_settings.manage' },
  ];

  for (const t of testCases) {
    test(`Audit ${t.permission} for ${t.role}`, async ({ browser }) => {
      const adminContext = await browser.newContext();
      const adminPage = await adminContext.newPage();
      await login(adminPage, USERS.superadmin);

      const userContext = await browser.newContext();
      const userPage = await userContext.newPage();
      const roleSlug = ROLE_SLUGS[t.role];
      const ui = PERM_TO_UI[t.permission];

      // 1. REVOKE
      await setPermission(adminPage, roleSlug, t.permission, false);
      await login(userPage, USERS[t.role]);
      
      let isAccessible = true;
      let isVisibleInSidebar = false;
      let elementPresent = false;

      if (ui.url) {
          const targetUrl = `${BASE_URL}${ui.url}`;
          await userPage.goto(targetUrl);
          isAccessible = userPage.url().split('?')[0] === targetUrl && 
                         !(await userPage.locator('text=403|Forbidden|Tidak memiliki akses').isVisible());
      }
      if (ui.sidebar !== 'NONE') {
          isVisibleInSidebar = await userPage.locator(`nav >> text="${ui.sidebar}"`).isVisible();
      }
      if (ui.element && isAccessible) {
          elementPresent = await userPage.locator(ui.element).count() > 0;
      }

      const revokeOutcome = {
          role: t.role, permission: t.permission, state: 'revoked',
          accessible: isAccessible, sidebarVisible: isVisibleInSidebar, elementPresent: elementPresent,
      };
      revokeOutcome.pass = (ui.type === 'page') ? (!isAccessible && !isVisibleInSidebar) : (isAccessible && !elementPresent);
      auditResults.push(revokeOutcome);

      // 2. GRANT
      await setPermission(adminPage, roleSlug, t.permission, true);
      if (ui.url) {
          const targetUrl = `${BASE_URL}${ui.url}`;
          await userPage.goto(targetUrl);
          isAccessible = userPage.url().split('?')[0] === targetUrl && 
                         !(await userPage.locator('text=403|Forbidden|Tidak memiliki akses').isVisible());
      }
      if (ui.sidebar !== 'NONE') {
          isVisibleInSidebar = await userPage.locator(`nav >> text="${ui.sidebar}"`).isVisible();
      }
      if (ui.element && isAccessible) {
          elementPresent = await userPage.locator(ui.element).count() > 0;
      }

      const grantOutcome = {
          role: t.role, permission: t.permission, state: 'granted',
          accessible: isAccessible, sidebarVisible: isVisibleInSidebar, elementPresent: elementPresent,
      };
      grantOutcome.pass = (ui.type === 'page') ? (isAccessible && isVisibleInSidebar) : (isAccessible && elementPresent);
      auditResults.push(grantOutcome);

      await adminContext.close();
      await userContext.close();
    });
  }
});
