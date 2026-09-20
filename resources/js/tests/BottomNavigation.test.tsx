import React from 'react';
import { describe, it, expect, vi } from 'vitest';
import { render, screen } from '@testing-library/react';
import BottomNavigation from '../Components/BottomNavigation';

// Mock @inertiajs/react
vi.mock('@inertiajs/react', () => ({
    Link: ({ children, href, className, 'aria-current': ariaCurrent }: any) => (
        <a href={href} className={className} aria-current={ariaCurrent}>
            {children}
        </a>
    ),
    usePage: () => ({
        props: {
            auth: {
                user: { id: 'usr_1', name: 'أحمد التاجر', phone: '01000000001', role: 'owner', is_owner: true, is_staff: false },
                merchant: { id: 'mrc_1', name: 'متجر النجاح', phone: '01000000000', status: 'ACTIVE', is_active: true, is_demo: true },
                wallet: { available_balance: '5000.00', reserved_balance: '0.00', currency: 'EGP' },
            },
        },
    }),
    router: {
        post: vi.fn(),
    },
}));

describe('BottomNavigation Component', () => {
    it('renders all 5 primary mobile navigation items', () => {
        render(<BottomNavigation activeTab="home" />);

        expect(screen.getByText('الرئيسية')).toBeInTheDocument();
        expect(screen.getByText('المنتجات')).toBeInTheDocument();
        expect(screen.getByText('العمليات')).toBeInTheDocument();
        expect(screen.getByText('الرصيد')).toBeInTheDocument();
        expect(screen.getByText('المزيد')).toBeInTheDocument();
    });

    it('highlights the active tab', () => {
        render(<BottomNavigation activeTab="products" />);

        const productsLink = screen.getByText('المنتجات').closest('a');
        expect(productsLink).toHaveAttribute('aria-current', 'page');
    });
});
