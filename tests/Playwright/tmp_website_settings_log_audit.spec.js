import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const USER = { username: 'superadmin', password: 'password' };
const LOGO_PATH = '/Users/brian/Files/Web Project/Gudang PH/Gudang_PH/public/images/logo-ph.png';

async function login(page) {
  await page.goto(`${BASE_URL}/login`);
  await page.fill('input[name="login"]', USER.username);
  await page.fill('input[name="password"]', USER.password);
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);
}

test('website settings changes are logged in log-edit', async ({ page }) => {
  await login(page);
  await page.goto(`${BASE_URL}/website/pengaturan`, { waitUntil: 'networkidle' });

  const unique = `QA ${Date.now().toString().slice(-6)}`;

  const systemInput = page.locator('input[name="nama_sistem"]');
  const schoolInput = page.locator('input[name="nama_sekolah"]');
  const oldSystem = await systemInput.inputValue();
  const oldSchool = await schoolInput.inputValue();

  await systemInput.fill(`${oldSystem} ${unique}`);
  await schoolInput.fill(`${oldSchool} ${unique}`);
  await page.locator('form[action$="/website/pengaturan/identitas"] button[type="submit"]').click();
  await expect(page.locator('body')).toContainText(/Identitas sistem berhasil disimpan/i);

  const ai = page.locator('input[name="ai_chat_enabled"]');
  const oldAi = await ai.isChecked();
  if (oldAi) {
    await ai.uncheck();
  } else {
    await ai.check();
  }
  await page.locator('form[action$="/website/pengaturan/fitur"] button[type="submit"]').click();
  await expect(page.locator('body')).toContainText(/Fitur sistem berhasil diperbarui/i);

  const logoInput = page.locator('input[name="logo"]');
  await logoInput.setInputFiles(LOGO_PATH);
  await page.locator('form[action$="/website/pengaturan/logo"] button[type="submit"]').click();
  await expect(page.locator('body')).toContainText(/Logo sistem berhasil diperbarui/i);

  await page.goto(`${BASE_URL}/log-edit?tipe%5B%5D=pengaturan_website`, { waitUntil: 'networkidle' });
  await expect(page.locator('body')).toContainText('Pengaturan Website');
  await expect(page.locator('table')).toContainText('Pengaturan Website');
  await expect(page.locator('table')).toContainText(/Nama Sistem|Nama Sekolah|AI Chat|Logo/i);

  // revert identity + feature
  await page.goto(`${BASE_URL}/website/pengaturan`, { waitUntil: 'networkidle' });
  await page.locator('input[name="nama_sistem"]').fill(oldSystem);
  await page.locator('input[name="nama_sekolah"]').fill(oldSchool);
  await page.locator('form[action$="/website/pengaturan/identitas"] button[type="submit"]').click();
  await expect(page.locator('body')).toContainText(/Identitas sistem berhasil disimpan/i);
  const aiNow = page.locator('input[name="ai_chat_enabled"]');
  const currentAi = await aiNow.isChecked();
  if (currentAi !== oldAi) {
    if (oldAi) {
      await aiNow.check();
    } else {
      await aiNow.uncheck();
    }
    await page.locator('form[action$="/website/pengaturan/fitur"] button[type="submit"]').click();
    await expect(page.locator('body')).toContainText(/Fitur sistem berhasil diperbarui/i);
  }
});
