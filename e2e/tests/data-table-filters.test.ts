import { expect, test } from './fixtures';

async function loginAsAdmin(page: import('@playwright/test').Page): Promise<void> {
    await page.goto('/login');
    await page.getByLabel(/email address|alamat email/i).fill('admin@rfis.test');
    await page.getByLabel(/password|kata sandi/i).fill(process.env.RFIS_DEMO_PASSWORD ?? '');
    await page.getByRole('button', { name: /^(Log in|Masuk)$/i }).click();
    await page.waitForURL((url) => url.pathname === '/dashboard');
    await page.goto('/locale/id');
    await page.waitForURL((url) => url.pathname === '/dashboard');
}

test('desktop column filters commit, cancel, clear, and switch between anchored popovers', async ({
    page,
}, testInfo) => {
    test.skip(testInfo.project.name !== 'desktop-chromium');
    await page.setViewportSize({ width: 1440, height: 1000 });
    await loginAsAdmin(page);
    await page.goto('/admin/attendance');
    await expect(page.locator('main')).toBeVisible();
    await page.screenshot({ path: testInfo.outputPath('desktop-table.png'), fullPage: true });

    const athleteFilter = page.getByRole('button', { name: /filter by atlet/i });
    await expect(athleteFilter).toBeVisible();
    await athleteFilter.click();
    const popover = page.getByRole('dialog').filter({ hasText: /filter by atlet/i });
    await expect(popover).toBeVisible();
    const search = popover.getByPlaceholder('Cari nama atlet');
    await expect(search).toBeVisible();
    await page.waitForTimeout(200);
    await page.screenshot({ path: testInfo.outputPath('desktop-filter-popover.png'), fullPage: true });

    await search.fill('no-such-athlete');
    await page.keyboard.press('Escape');
    await expect(popover).toBeHidden();
    await athleteFilter.click();
    await expect(popover.getByPlaceholder('Cari nama atlet')).toHaveValue('');

    await popover.getByPlaceholder('Cari nama atlet').fill('discard this');
    await page.getByRole('heading', { name: 'Detail presensi atlet' }).click();
    await expect(popover).toBeHidden();
    await athleteFilter.click();
    await expect(popover.getByPlaceholder('Cari nama atlet')).toHaveValue('');

    await popover.getByPlaceholder('Cari nama atlet').fill('no-such-athlete');
    await popover.getByRole('button', { name: /apply|terapkan/i }).click();
    await expect(page).toHaveURL(/dt_detail-presensi-atlet_athlete=no-such-athlete/);
    await page.goBack();
    await expect(page).not.toHaveURL(/dt_detail-presensi-atlet_athlete=/);
    await page.goForward();
    await expect(page).toHaveURL(/dt_detail-presensi-atlet_athlete=no-such-athlete/);
    await page.reload();
    await expect(page).toHaveURL(/dt_detail-presensi-atlet_athlete=no-such-athlete/);
    await athleteFilter.click();
    await expect(popover.getByPlaceholder('Cari nama atlet')).toHaveValue('no-such-athlete');

    const statusFilter = page.getByRole('button', { name: /filter by status/i });
    if (await statusFilter.isVisible()) {
        await statusFilter.click();
        await expect(popover).toBeHidden();
        const statusPopover = page.getByRole('dialog').filter({ hasText: /filter by status/i });
        await expect(statusPopover).toBeVisible();
        await page.keyboard.press('Escape');
    }
    const percentageFilter = page.getByRole('button', { name: /filter by persentase/i });
    if (await percentageFilter.isVisible()) {
        await percentageFilter.click();
        const rangePopover = page.getByRole('dialog').filter({ hasText: /filter by persentase/i });
        await expect(rangePopover.getByRole('spinbutton', { name: /minimum/i })).toBeVisible();
        await expect(rangePopover.getByRole('spinbutton', { name: /maximum/i })).toBeVisible();
        const minimum = rangePopover.getByRole('spinbutton', { name: /minimum/i });
        await minimum.fill('1');
        await minimum.press('Enter');
        await rangePopover.getByRole('button', { name: /apply|terapkan/i }).click();
    }
    await page.screenshot({ path: testInfo.outputPath('desktop-filtered-table.png'), fullPage: true });
    await page.getByRole('button', { name: /clear all filters|hapus semua filter/i }).click();
    await athleteFilter.click();
    await expect(popover.getByPlaceholder('Cari nama atlet')).toHaveValue('');
});

test('mobile filters use dialog and preserve applied values when cancelled', async ({ page }, testInfo) => {
    test.skip(!testInfo.project.name.startsWith('mobile-'));
    await loginAsAdmin(page);
    await page.goto('/admin/attendance');
    await expect(page.locator('main')).toBeVisible();

    const filterButton = page.locator('[data-test="table-filter-trigger"]').first();
    await expect(filterButton).toBeVisible();
    await filterButton.click();
    let dialog = page.getByRole('dialog');
    await expect(dialog.getByPlaceholder('Cari nama atlet')).toBeVisible();
    await page.waitForTimeout(200);
    await page.screenshot({ path: testInfo.outputPath('mobile-filter-dialog.png'), fullPage: true });

    await dialog.getByPlaceholder('Cari nama atlet').fill('no-such-athlete');
    await dialog.getByRole('button', { name: /apply|terapkan/i }).click();
    await filterButton.click();
    dialog = page.getByRole('dialog');
    await expect(dialog.getByPlaceholder('Cari nama atlet')).toHaveValue('no-such-athlete');
    await dialog.getByPlaceholder('Cari nama atlet').fill('discard this');
    await dialog.getByRole('button', { name: /cancel|batal/i }).click();
    await filterButton.click();
    await expect(page.getByRole('dialog').getByPlaceholder('Cari nama atlet')).toHaveValue('no-such-athlete');
});
