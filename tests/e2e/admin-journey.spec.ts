import { test, expect } from '@playwright/test';

test.describe('لوحة تحكم الإدارة (Filament Admin Panel Journey)', () => {
    test.beforeEach(async ({ page }) => {
        await page.context().clearCookies();
    });

    test('تسجيل دخول المدير وتفقد لوحة المؤشرات والتحكم في المحاكاة ومسارات التوجيه', async ({ page }) => {
        // 1. شاشة تسجيل دخول الإدارة
        await page.goto('/admin/login');
        const emailInput = page.locator('input[type="email"]').first();
        await expect(emailInput).toBeVisible({ timeout: 15000 });

        // Fill Admin credentials
        await emailInput.fill('admin@akwadak.com');
        await page.locator('input[type="password"]').first().fill('Admin123!ChangeMe');
        await page.locator('button[type="submit"]').first().click();

        // 2. الصفحة الرئيسية للوحة الإدارة
        await page.waitForURL(/\/admin/, { timeout: 15000 });
        await expect(page.locator('text=إجمالي التجار')).toBeVisible({ timeout: 15000 });

        // Save Dashboard screenshot
        await page.screenshot({ path: 'artifacts/screenshots/09_admin_dashboard.png', fullPage: true });

        // 3. إدارة التجار
        await page.goto('/admin/merchants');
        await expect(page.locator('text=متجر النور')).toBeVisible({ timeout: 15000 });
        await page.screenshot({ path: 'artifacts/screenshots/10_admin_merchants.png', fullPage: true });

        // 4. صفحة التحكم الحي في سيناريوهات المحاكاة ومزودي الخدمة
        await page.goto('/admin/demo-controls');
        await expect(page.locator('text=لوحة التحكم بالسيناريوهات التجريبية')).toBeVisible({ timeout: 15000 });
        await page.screenshot({ path: 'artifacts/screenshots/11_admin_demo_controls.png', fullPage: true });

        // 5. إدارة ومراقبة الطلبات وتفاصيل التوجيه الذكي
        await page.goto('/admin/orders');
        await expect(page.locator('text=الطلبات').first()).toBeVisible({ timeout: 15000 });
        await page.screenshot({ path: 'artifacts/screenshots/12_admin_orders.png', fullPage: true });
    });
});
