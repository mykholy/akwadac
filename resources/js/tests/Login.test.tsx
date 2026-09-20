import { render, screen, fireEvent } from '@testing-library/react';
import { describe, it, expect } from 'vitest';
import Login from '../Pages/Auth/Login';

describe('Merchant Login Component', () => {
    it('renders login form in Arabic with phone and password inputs', () => {
        render(
            <Login
                demoCredentials={{
                    phone: '01000000000',
                    password: 'Demo123!ChangeMe',
                }}
            />
        );

        expect(screen.getByText('أكوادك')).toBeDefined();
        expect(screen.getByText('بوابة التاجر الذكية للبطاقات الرقمية والشحن الفوري')).toBeDefined();
        expect(screen.getByLabelText('رقم هاتف التاجر')).toBeDefined();
        expect(screen.getByLabelText('كلمة المرور')).toBeDefined();
        expect(screen.getByText('تسجيل الدخول إلى المتجر')).toBeDefined();
    });

    it('displays demo credentials button when provided', () => {
        render(
            <Login
                demoCredentials={{
                    phone: '01000000000',
                    password: 'Demo123!ChangeMe',
                }}
            />
        );

        const demoBtn = screen.getByText('تعبئة بيانات حساب "متجر النور" تلقائيًا');
        expect(demoBtn).toBeDefined();

        fireEvent.click(demoBtn);

        const phoneInput = screen.getByLabelText('رقم هاتف التاجر') as HTMLInputElement;
        const passwordInput = screen.getByLabelText('كلمة المرور') as HTMLInputElement;

        expect(phoneInput.value).toBe('01000000000');
        expect(passwordInput.value).toBe('Demo123!ChangeMe');
    });
});
