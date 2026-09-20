import '@testing-library/jest-dom';
import React from 'react';
import { vi } from 'vitest';

vi.mock('@inertiajs/react', async (importOriginal) => {
    const actual = await importOriginal<typeof import('@inertiajs/react')>();
    return {
        ...actual,
        Head: ({ children }: { children?: React.ReactNode }) => children || null,
        Link: ({ href, children, ...props }: any) => React.createElement('a', { href, ...props }, children),
    };
});
