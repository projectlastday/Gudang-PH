import { test, expect } from '@playwright/test';

test('barang page loads and confirm dialogs work after external css js cleanup', async ({ page }) => {
  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);

  await page.goto('http://localhost:8000/barang', { waitUntil: 'networkidle' });
  await expect(page.locator('#barang-table-area')).toBeVisible();

  // Test bulk delete panel visibility and confirm dialog
  const bulkDeleteButton = page.getByRole('button', { name: 'Hapus Massal' });
  await bulkDeleteButton.click();
  const bulkDeletePanel = page.locator('form#barang-bulk-delete-form');
  await expect(bulkDeletePanel).toBeVisible();
  await expect(bulkDeletePanel).toHaveAttribute('data-confirm-message', 'Hapus semua barang yang dipilih?');

  // Test single delete confirm dialog
  // Assuming there's at least one item to delete
  const firstDeleteButton = page.locator('form[data-confirm-message="Hapus barang ini?"] button[type="submit"]').first();
  await expect(firstDeleteButton).toBeVisible();

  // Listen for the dialog event before clicking the button for single delete
  // Using page.once() to ensure it only handles the next dialog
  page.once('dialog', async dialog => {
    expect(dialog.message()).toContain('Hapus barang ini?');
    await dialog.dismiss(); // Dismiss the dialog to prevent actual deletion
  });
  await firstDeleteButton.click();

  // Test bulk delete confirm dialog
  const bulkDeleteConfirmButton = bulkDeletePanel.locator('button[type="submit"]');
  await expect(bulkDeleteConfirmButton).toBeVisible();

  // Listen for the dialog event before clicking the button for bulk delete
  page.once('dialog', async dialog => {
    expect(dialog.message()).toContain('Hapus semua barang yang dipilih?');
    await dialog.dismiss();
  });
  await bulkDeleteConfirmButton.click();

});