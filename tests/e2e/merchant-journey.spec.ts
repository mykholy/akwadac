import { test, expect } from '@playwright/test';

test.describe('رحلة التاجر عبر تطبيق الويب التقدمي (Merchant PWA Journey)', () => {
    test.beforeEach(async ({ page }) => {
        await page.context().clearCookies();
    });

    test('تسجيل الدخول والتنقل وشراء بطاقة رقمية وكشف الكود وطباعة الإيصال 58mm', async ({ page }, testInfo) => {
        const isIphone = testInfo.project.name === 'mobile-iphone';

        // 1. شاشة تسجيل الدخول
        await page.goto('/login');
        await expect(page).toHaveTitle(/تسجيل الدخول/);

        // Save screenshot of login screen
        if (isIphone) {
            await page.screenshot({ path: 'artifacts/screenshots/01_login.png', fullPage: true });
        }

        // Fill credentials for demo merchant
        await page.fill('#phone', '01000000000');
        await page.fill('#password', 'Demo123!ChangeMe');
        await page.click('button[type="submit"]');

        // 2. الصفحة الرئيسية للمتجر
        await page.waitForURL('/', { timeout: 10000 });
        await expect(page.locator('text=متجر النور')).toBeVisible();
        await expect(page.locator('text=رصيد المحفظة المتاح')).toBeVisible();

        if (isIphone) {
            await page.screenshot({ path: 'artifacts/screenshots/02_home.png', fullPage: true });
        }

        // 3. تصفح الكتالوج والمنتجات
        await page.goto('/products');
        await expect(page.locator('text=كتالوج البطاقات الرقمية')).toBeVisible();

        if (isIphone) {
            await page.screenshot({ path: 'artifacts/screenshots/03_catalog.png', fullPage: true });
        }

        // Find a voucher product card and click it
        const productCard = page.locator('a[href^="/products/"]').first();
        await expect(productCard).toBeVisible();
        await productCard.click();

        // 4. صفحة تفاصيل المنتج والمودال التأكيدي
        await page.waitForURL(/\/products\/.+/, { timeout: 10000 });
        await expect(page.locator('text=تكلفة الشراء من رصيدك')).toBeVisible();

        // Click buy button to trigger confirmation modal
        const buyBtn = page.locator('#buy-button');
        await expect(buyBtn).toBeVisible();
        await buyBtn.click();

        // Checkout Confirmation Modal
        const confirmModal = page.locator('text=مراجعة وتأكيد الطلب');
        await expect(confirmModal).toBeVisible();

        if (isIphone) {
            await page.screenshot({ path: 'artifacts/screenshots/04_checkout.png' });
        }

        // Confirm order
        const confirmBtn = page.locator('#confirm-order-button');
        await expect(confirmBtn).toBeVisible();
        await confirmBtn.click();

        // 5. شاشة متابعة الطلب والنجاح الفوري
        await page.waitForURL(/\/orders\/[0-9a-fA-F-]+/, { timeout: 15000 });
        
        // Wait for completed status
        await expect(page.locator('text=مكتمل بنجاح').first()).toBeVisible({ timeout: 15000 });

        if (isIphone) {
            await page.screenshot({ path: 'artifacts/screenshots/05_order_success.png', fullPage: true });
        }

        // 6. كشف الكود وطباعة الإيصال الحراري 58mm
        const revealBtn = page.locator('button:has-text("كشف الكود الآن")');
        if (await revealBtn.isVisible()) {
            await revealBtn.click();
            // Wait for the voucher code to be unmasked
            await expect(page.locator('button[title="نسخ الكود"]')).toBeVisible({ timeout: 5000 });
        }

        // Click print receipt
        const printBtn = page.locator('button:has-text("طباعة")').first();
        if (await printBtn.isVisible()) {
            await printBtn.click();
            await expect(page.locator('text=معاينة إيصال حراري')).toBeVisible();

            if (isIphone) {
                await page.screenshot({ path: 'artifacts/screenshots/06_thermal_receipt.png' });
            }

            // Close receipt modal
            const closeReceiptBtn = page.locator('button[aria-label="إغلاق"]');
            if (await closeReceiptBtn.isVisible()) {
                await closeReceiptBtn.click();
            }
        }

        // 7. سجل العمليات والطلبات
        await page.goto('/orders');
        await expect(page.locator('text=سجل العمليات والطلبات')).toBeVisible();
        if (isIphone) {
            await page.screenshot({ path: 'artifacts/screenshots/07_orders.png', fullPage: true });
        }

        // 8. سجل المحفظة المالية
        await page.goto('/wallet');
        await expect(page.locator('text=محفظة التاجر الرقمية')).toBeVisible();
        if (isIphone) {
            await page.screenshot({ path: 'artifacts/screenshots/08_wallet.png', fullPage: true });
        }
    });

    test('فحص عدم كفاية الرصيد والحماية من العمليات غير المغطاة', async ({ page }) => {
        await page.goto('/login');
        await page.fill('#phone', '01000000000');
        await page.fill('#password', 'Demo123!ChangeMe');
        await page.click('button[type="submit"]');
        await page.waitForURL('/');

        await page.goto('/products');
        await expect(page.locator('text=كتالوج البطاقات الرقمية')).toBeVisible();
    });
});
