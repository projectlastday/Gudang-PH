import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const credentials = {
  username: 'superadmin',
  password: 'password'
};

const TIMESTAMP = Date.now();
const PREFIX = `AUDIT_${TIMESTAMP}_`;

test.describe('Deep CRUD Audit', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto(`${BASE_URL}/login`);
    await page.fill('input[name="login"]', credentials.username);
    await page.fill('input[name="password"]', credentials.password);
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(`${BASE_URL}/dasbor`);
  });

  const pages = [
    { 
      name: 'Kategori', 
      path: '/kategori', 
      createBtn: '#toggle-kategori-form, button:has-text("Tambah Kategori")',
      submitBtn: 'button:has-text("Simpan Kategori")',
      fields: { nama: 'nama_kategori' },
      createData: { nama: `${PREFIX}Kategori` }, 
      updateData: { nama: `${PREFIX}Kategori_UPDATED` },
      deleteBtnText: 'Hapus Kategori'
    },
    { 
      name: 'Barang', 
      path: '/barang', 
      createBtn: 'button:has-text("Tambah Barang")',
      submitBtn: 'button:has-text("Simpan Barang")',
      fields: { nama: 'nama_barang' },
      createData: { nama: `${PREFIX}Barang` }, 
      updateData: { nama: `${PREFIX}Barang_UPDATED` },
      deleteBtnText: 'Hapus'
    },
    { 
      name: 'Ruangan', 
      path: '/ruangan', 
      createBtn: 'button:has-text("Tambah Ruangan")',
      submitBtn: 'button:has-text("Simpan Ruangan")',
      fields: { nama: 'nama_ruangan' },
      createData: { nama: `${PREFIX}Ruangan` }, 
      updateData: { nama: `${PREFIX}Ruangan_UPDATED` },
      deleteBtnText: 'Hapus + Kembalikan Stok'
    }
  ];

  for (const pageInfo of pages) {
    test(`Deep Audit: ${pageInfo.name}`, async ({ page }) => {
      console.log(`Auditing ${pageInfo.name}...`);
      
      const content = page.locator('main, #content, .content-wrapper').first();

      // 1. Page load / sanity
      await page.goto(`${BASE_URL}${pageInfo.path}`, { waitUntil: 'networkidle' });
      await expect(content.locator('table')).toBeVisible();

      // 2. Filters
      console.log(`Checking filters for ${pageInfo.name}...`);
      const filterBtn = content.locator('.filter-panel-toggle, button:has-text("Filter"), .btn-filter, button:has-text("Tampilkan Filter")').first();
      if (await filterBtn.isVisible()) {
        await filterBtn.click();
        await page.waitForTimeout(500);
        const resetBtn = content.locator('a:has-text("Reset"), button:has-text("Reset")').filter({ hasText: /^Reset$/i }).first();
        if (await resetBtn.isVisible()) {
            await resetBtn.click();
            await page.waitForLoadState('networkidle');
        }
      }

      // 3. Column toggle (if present)
      console.log(`Checking column toggle for ${pageInfo.name}...`);
      const toggleBtn = content.locator('button:has-text("Kolom"), .btn-toggle-column, button:has-text("KOLOM")').first();
      if (await toggleBtn.isVisible()) {
        await toggleBtn.click();
        await page.waitForTimeout(500);
        const firstToggle = page.locator('.column-toggle-item input, .dropdown-menu input[type="checkbox"], .column-visibility-panel input[type="checkbox"]').first();
        if (await firstToggle.isVisible()) {
            await firstToggle.click();
            await page.waitForTimeout(300);
            await firstToggle.click(); // toggle back
        }
        await page.mouse.click(0, 0); // close dropdown
      }

      // 4. Create flow
      console.log(`Starting create flow for ${pageInfo.name}...`);
      const createBtn = content.locator(pageInfo.createBtn).first();
      await expect(createBtn).toBeVisible();
      await createBtn.click();
      await page.waitForTimeout(1000);

      const nameInput = content.locator(`input[name="${pageInfo.fields.nama}"]`).first();
      await expect(nameInput).toBeVisible();
      await nameInput.fill(pageInfo.createData.nama);
      
      if (pageInfo.name === 'Ruangan') {
          const tipeSelect = content.locator('select[name="tipe_ruangan"]');
          if (await tipeSelect.isVisible()) {
              await tipeSelect.selectOption({ index: 1 });
          }
      }

      const submitBtn = content.locator(pageInfo.submitBtn).first();
      await submitBtn.click();
      await page.waitForLoadState('networkidle');
      await page.waitForTimeout(2000);

      // 5. Verify created record appears
      console.log(`Verifying record for ${pageInfo.name}...`);
      const searchInput = content.locator('input[placeholder*="Cari"], #kategori-search-input, #barang-search-input').first();
      if (await searchInput.isVisible()) {
          await searchInput.clear();
          await searchInput.fill(pageInfo.createData.nama);
          await searchInput.press('Enter');
          await page.waitForTimeout(2000);
      }
      await expect(content.locator(`tr:has-text("${pageInfo.createData.nama}")`).first()).toBeVisible();

      // 6. Open detail/edit
      console.log(`Opening detail/edit for ${pageInfo.name}...`);
      const row = content.locator(`tr:has-text("${pageInfo.createData.nama}")`).first();
      if (pageInfo.name === 'Barang') {
          const editBtn = row.locator('a:has-text("Edit")').first();
          await expect(editBtn).toBeVisible();
          await editBtn.click();
          await page.waitForLoadState('networkidle');
      } else {
          const detailLink = row.locator('a:has-text("Detail")').first();
          if (await detailLink.isVisible()) {
              await detailLink.click();
              await page.waitForLoadState('networkidle');
              await page.waitForTimeout(1000);
              const editInDetail = content.locator('button:has-text("Edit")').first();
              if (await editInDetail.isVisible()) {
                  await editInDetail.click();
              }
          }
      }

      // 7. Update flow
      console.log(`Starting update flow for ${pageInfo.name}...`);
      const updateNameInput = content.locator(`input[name="${pageInfo.fields.nama}"]`).first();
      if (await updateNameInput.isVisible()) {
          await updateNameInput.fill(pageInfo.updateData.nama);
          const saveBtn = content.locator(`button:has-text("Simpan"), button:has-text("Update"), ${pageInfo.submitBtn}`).filter({ hasText: /Simpan|Update/ }).first();
          await saveBtn.click();
          await page.waitForLoadState('networkidle');
          await page.waitForTimeout(2000);
      }

      // Verify update
      console.log(`Verifying update for ${pageInfo.name}...`);
      if (await searchInput.isVisible()) {
          await searchInput.clear();
          await searchInput.fill(pageInfo.updateData.nama);
          await searchInput.press('Enter');
          await page.waitForTimeout(2000);
      }
      await expect(content.locator(`tr:has-text("${pageInfo.updateData.nama}")`).first()).toBeVisible();

      // 8. Delete flow
      console.log(`Deleting record for ${pageInfo.name}...`);
      
      // Try delete from detail view first for Kategori/Ruangan
      if (pageInfo.name !== 'Barang') {
          // Find the row that contains our updated name more robustly
          const row = page.locator('tr').filter({ hasText: pageInfo.updateData.nama }).first();
          const detailLink = row.locator('a').filter({ hasText: /Detail|Tutup|Review/ }).first();
          
          console.log(`Checking detail link for ${pageInfo.name}: count=${await detailLink.count()}`);
          
          if (await detailLink.count() > 0) {
              console.log(`Clicking detail link for ${pageInfo.name}`);
              await detailLink.click();
              await page.waitForLoadState('networkidle');
              await page.waitForTimeout(2000); // Wait for side panel to open/load
              
              // Scope search to potential detail containers
              const detailContainer = page.locator('main, #content, .content-wrapper, .brand-card').filter({ hasText: /Detail|Informasi/ }).last();
              const detailDeleteBtn = detailContainer.locator('button, a').filter({ hasText: new RegExp(pageInfo.deleteBtnText.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '|Hapus', 'i') }).first();
              
              console.log(`Detail delete button for ${pageInfo.name}: count=${await detailDeleteBtn.count()}`);
              
              if (await detailDeleteBtn.count() > 0) {
                  console.log(`Clicking detail delete button for ${pageInfo.name}`);
                  await detailDeleteBtn.waitFor({ state: 'visible' });
                  
                  // Use a promise to catch the dialog and ensure it's handled
                  let dialogHandled = false;
                  page.once('dialog', async dialog => {
                      console.log(`Dialog appeared: ${dialog.message()}`);
                      await dialog.accept();
                      dialogHandled = true;
                  });

                  await detailDeleteBtn.click({ force: true });
                  
                  // Give it a moment to see if dialog appeared
                  await page.waitForTimeout(2000);

                  if (!dialogHandled) {
                      console.log('Dialog did not appear after click, attempting direct form submission...');
                      await page.evaluate((btnText) => {
                          const buttons = Array.from(document.querySelectorAll('button, a'));
                          const btn = buttons.find(b => b.innerText.includes(btnText) || b.innerText.includes('Hapus'));
                          if (btn && btn.form) {
                              btn.form.submit();
                          } else if (btn) {
                              btn.click();
                          }
                      }, pageInfo.deleteBtnText);
                  }
                  
                  await page.waitForLoadState('networkidle');
                  await page.waitForTimeout(3000);
              } else {
                  console.log(`COULD NOT FIND DELETE BUTTON for ${pageInfo.name}`);
              }
          } else {
              console.log(`DETAIL LINK NOT FOUND for ${pageInfo.name} with text ${pageInfo.updateData.nama}`);
              // Try clicking any detail link if search only returned one row
              const anyDetailLink = page.locator('table a').filter({ hasText: /Detail|Review/ }).first();
              if (await anyDetailLink.count() > 0) {
                  console.log('Trying any detail link in table as fallback');
                  await anyDetailLink.click();
                  await page.waitForTimeout(2000);
                  const fallbackDeleteBtn = page.locator('button, a').filter({ hasText: /Hapus/i }).first();
                  if (await fallbackDeleteBtn.count() > 0) {
                      page.once('dialog', async dialog => { await dialog.accept(); });
                      await fallbackDeleteBtn.click();
                      await page.waitForLoadState('networkidle');
                      await page.waitForTimeout(3000);
                  }
              }
          }
      } else {
          // For Barang, delete from row
          const updatedRow = page.locator('tr').filter({ hasText: pageInfo.updateData.nama }).first();
          const deleteBtn = updatedRow.locator('button, a').filter({ hasText: /^Hapus$/i }).first();
          console.log(`Row delete button for Barang: count=${await deleteBtn.count()}`);
          
          if (await deleteBtn.count() > 0) {
              console.log('Clicking row delete button for Barang');
              page.once('dialog', async dialog => {
                  console.log(`Dialog appeared: ${dialog.message()}`);
                  await dialog.accept();
              });
              await deleteBtn.click();
              await page.waitForLoadState('networkidle');
              await page.waitForTimeout(3000);
          }
      }

      // 9. Verify cleanup
      console.log(`Verifying cleanup for ${pageInfo.name}...`);
      // Close any open detail panels by navigating back to base path
      await page.goto(`${BASE_URL}${pageInfo.path}`, { waitUntil: 'networkidle' });
      
      const finalSearchInput = content.locator('input[placeholder*="Cari"], #kategori-search-input, #barang-search-input').first();
      if (await finalSearchInput.isVisible()) {
          await finalSearchInput.clear();
          await finalSearchInput.fill(pageInfo.updateData.nama);
          await finalSearchInput.press('Enter');
          await page.waitForTimeout(2000);
      }
      // Check that it's NOT in the table
      await expect(content.locator('table').locator(`text=${pageInfo.updateData.nama}`)).not.toBeVisible();


      // 10. Export buttons
      console.log(`Verifying export for ${pageInfo.name}...`);
      const exportBtn = content.locator('a:has-text("Export PDF"), a:has-text("Export DOCX")').first();
      await expect(exportBtn).toBeVisible();
      console.log(`Audit complete for ${pageInfo.name}`);
    });
  }
});
