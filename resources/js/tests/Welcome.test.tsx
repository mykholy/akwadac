import { describe, it, expect } from 'vitest';
import { render, screen } from '@testing-library/react';
import React from 'react';
import Welcome from '../Pages/Welcome';

describe('Welcome Component', () => {
    it('renders the Akwadak title and merchant actions', () => {
        render(<Welcome />);
        expect(screen.getByText('أكوادك')).toBeInTheDocument();
        expect(screen.getByText('تسجيل الدخول للمتجر')).toBeInTheDocument();
    });
});
