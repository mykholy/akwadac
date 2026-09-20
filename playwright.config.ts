import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
    testDir: './tests/e2e',
    fullyParallel: false,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 2 : 0,
    workers: 1,
    reporter: [['list'], ['html', { open: 'never' }]],
    use: {
        baseURL: process.env.APP_URL || 'http://127.0.0.1:8000',
        trace: 'on-first-retry',
        screenshot: 'only-on-failure',
    },
    projects: [
        {
            name: 'mobile-iphone',
            use: {
                viewport: { width: 390, height: 844 },
                isMobile: true,
                userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.0 Mobile/15E148 Safari/604.1',
            },
            testMatch: /.*merchant.*\.spec\.ts/,
        },
        {
            name: 'mobile-android',
            use: {
                viewport: { width: 412, height: 915 },
                isMobile: true,
                userAgent: 'Mozilla/5.0 (Linux; Android 13; SM-G981B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/116.0.0.0 Mobile Safari/537.36',
            },
            testMatch: /.*merchant.*\.spec\.ts/,
        },
        {
            name: 'desktop-admin',
            use: {
                viewport: { width: 1440, height: 900 },
            },
            testMatch: /.*admin.*\.spec\.ts/,
        },
    ],
    webServer: {
        command: 'php artisan serve --host=127.0.0.1 --port=8000',
        url: 'http://127.0.0.1:8000/up',
        reuseExistingServer: true,
        timeout: 120000,
    },
});
