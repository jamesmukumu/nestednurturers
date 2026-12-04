// Requires the disposable SQLite fixtures from seed-management.php.
const assert = require('node:assert/strict');
const { chromium } = require('playwright');

(async () => {
    const env = process.env;
    assert.equal(env.PORTAL_TEST_ALLOW_WRITES, '1');
    assert.ok(env.SIDEBAR_TEST_URL && env.SIDEBAR_TEST_EMAIL && env.SIDEBAR_TEST_PASSWORD);
    const url = env.SIDEBAR_TEST_URL;
    assert.ok(['localhost', '127.0.0.1'].includes(new URL(url).hostname));
    const browser = await chromium.launch({ channel: env.SIDEBAR_TEST_BROWSER || 'chrome' });
    try {
        const page = await browser.newPage();
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(`${url}/login`);
        await page.locator('#login-email').fill(env.SIDEBAR_TEST_EMAIL);
        await page.locator('#login-password').fill(env.SIDEBAR_TEST_PASSWORD);
        await page.getByRole('button', { name: 'Log in', exact: true }).click();
        await page.waitForURL('**/dashboard');
        await page.goto(`${url}/dashboard/admins`);
        for (const width of [1440, 390]) {
            await page.setViewportSize({ width, height: 900 });
            const protectedRow = page.locator('tbody tr').filter({ hasText: 'qa.superadmin@example.test' });
            await protectedRow.getByRole('link', { name: 'Edit QA Superadmin', exact: true }).waitFor();
            assert.equal(await protectedRow.getByRole('button', { name: /^Delete / }).count(), 0);
            assert.equal(await protectedRow.getByRole('link', { name: 'Edit QA Superadmin', exact: true }).count(), 1);
            assert.match(await protectedRow.innerText(), /Superadmin/);
            assert.equal(await page.getByRole('link', { name: 'Your profile', exact: true }).count(), 1);
            const remove = page.getByRole('button', { name: 'Delete QA Writer', exact: true });
            assert.equal(await remove.locator('.pi-trash').count(), 1);
            await remove.click();
            await page.getByRole('dialog', { name: 'Delete admin?' }).waitFor();
            assert.match(await page.getByRole('dialog').innerText(), /transferred to you/);
            await page.getByRole('button', { name: 'Cancel', exact: true }).click();
        }
        await page.getByRole('link', { name: 'Edit QA Writer', exact: true }).click();
        await page.locator('#admin-name').fill('QA Writer Updated');
        await page.getByRole('button', { name: 'Save changes', exact: true }).click();
        await page.waitForURL('**/dashboard/admins');
        await page.getByRole('button', { name: 'Delete QA Writer Updated', exact: true }).click();
        await page.getByRole('button', { name: 'Delete admin', exact: true }).click();
        await page.getByRole('dialog').waitFor({ state: 'hidden' });
        assert.equal(await page.locator('tbody tr').filter({ hasText: 'qa.writer@example.test' }).count(), 0);
        assert.deepEqual(errors, []);
        console.log('PASS desktop/mobile protected controls, edit, confirmation/cancel and ordinary-admin deletion');
    } finally {
        await browser.close();
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
