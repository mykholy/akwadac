import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { Search, History, ArrowRight, ShoppingBag, CreditCard, Wallet, Clock, CheckCircle2, AlertCircle, RefreshCw } from 'lucide-react';

interface OrderItem {
    id: string;
    order_number: string;
    status: string;
    status_label: string;
    product_type: 'voucher' | 'direct_topup';
    merchant_cost: string;
    currency: string;
    product: {
        id: string;
        name_ar: string;
        face_value?: string | null;
    };
    has_voucher: boolean;
    is_voucher_revealed: boolean;
    created_at: string;
    completed_at?: string | null;
}

interface OrdersIndexProps extends PageProps {
    orders: {
        data: OrderItem[];
        current_page: number;
        last_page: number;
        next_page_url?: string | null;
        prev_page_url?: string | null;
    };
    filters: {
        status?: string;
        search?: string;
    };
    statuses: Array<{ value: string; label: string }>;
}

export default function OrdersIndex({ orders, filters, statuses }: OrdersIndexProps) {
    const [search, setSearch] = useState(filters.search || '');

    const handleFilterStatus = (status: string) => {
        router.get(
            '/orders',
            { status: status || undefined, search: search || undefined },
            { preserveState: true, replace: true }
        );
    };

    const handleSearch = (e: React.FormEvent) => {
        e.preventDefault();
        router.get(
            '/orders',
            { status: filters.status || undefined, search: search || undefined },
            { preserveState: true, replace: true }
        );
    };

    const getStatusBadge = (status: string, label: string) => {
        switch (status) {
            case 'SUCCESS':
                return (
                    <span className="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-emerald-950/80 text-emerald-400 border border-emerald-800/60">
                        <CheckCircle2 className="w-3 h-3" />
                        <span>{label}</span>
                    </span>
                );
            case 'BALANCE_RESERVED':
            case 'ROUTING':
            case 'PROCESSING':
            case 'PENDING':
                return (
                    <span className="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-amber-950/80 text-amber-400 border border-amber-800/60">
                        <RefreshCw className="w-3 h-3 animate-spin" />
                        <span>{label}</span>
                    </span>
                );
            case 'UNKNOWN':
                return (
                    <span className="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-purple-950/80 text-purple-400 border border-purple-800/60">
                        <Clock className="w-3 h-3" />
                        <span>{label}</span>
                    </span>
                );
            case 'REFUNDED':
                return (
                    <span className="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-cyan-950/80 text-cyan-400 border border-cyan-800/60">
                        <RefreshCw className="w-3 h-3" />
                        <span>{label}</span>
                    </span>
                );
            case 'FAILED':
            default:
                return (
                    <span className="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-1 rounded-full bg-rose-950/80 text-rose-400 border border-rose-800/60">
                        <AlertCircle className="w-3 h-3" />
                        <span>{label}</span>
                    </span>
                );
        }
    };

    const formatDate = (iso: string) => {
        try {
            const date = new Date(iso);
            return new Intl.DateTimeFormat('ar-EG', {
                dateStyle: 'short',
                timeStyle: 'short',
            }).format(date);
        } catch {
            return iso;
        }
    };

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col antialiased pb-24 selection:bg-emerald-500 selection:text-white">
            <Head title="سجل الطلبات والعمليات | أكوادك" />

            {/* Header */}
            <header className="sticky top-0 z-30 bg-slate-950/85 backdrop-blur-xl border-b border-slate-800 px-4 py-3">
                <div className="max-w-md mx-auto">
                    <div className="flex items-center justify-between mb-3">
                        <div className="flex items-center gap-2">
                            <div className="w-8 h-8 rounded-lg bg-teal-500/10 text-teal-400 flex items-center justify-center font-bold">
                                <History className="w-4 h-4" />
                            </div>
                            <h1 className="text-base font-bold text-white">سجل العمليات والطلبات</h1>
                        </div>
                    </div>

                    {/* Search */}
                    <form onSubmit={handleSearch} className="relative">
                        <div className="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-500">
                            <Search className="w-4 h-4" />
                        </div>
                        <input
                            type="search"
                            placeholder="ابحث برقم الطلب (مثال: ORD-2609...)"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            className="w-full pl-3 pr-9 py-2.5 bg-slate-900 border border-slate-800 rounded-xl text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/40"
                        />
                    </form>
                </div>
            </header>

            {/* Filter Pills */}
            <div className="max-w-md mx-auto w-full px-4 pt-3">
                <div className="flex gap-2 overflow-x-auto no-scrollbar pb-1">
                    <button
                        onClick={() => handleFilterStatus('')}
                        className={`px-3 py-1 rounded-full text-xs font-semibold whitespace-nowrap transition ${
                            !filters.status
                                ? 'bg-emerald-500 text-slate-950 font-bold shadow-md shadow-emerald-500/20'
                                : 'bg-slate-900 border border-slate-800 text-slate-400'
                        }`}
                    >
                        الكل
                    </button>
                    {['SUCCESS', 'PROCESSING', 'PENDING', 'UNKNOWN', 'FAILED', 'REFUNDED'].map((st) => (
                        <button
                            key={st}
                            onClick={() => handleFilterStatus(st)}
                            className={`px-3 py-1 rounded-full text-xs font-semibold whitespace-nowrap transition ${
                                filters.status === st
                                    ? 'bg-emerald-500 text-slate-950 font-bold shadow-md shadow-emerald-500/20'
                                    : 'bg-slate-900 border border-slate-800 text-slate-400'
                            }`}
                        >
                            {statuses.find((s) => s.value === st)?.label || st}
                        </button>
                    ))}
                </div>
            </div>

            {/* Order Cards List */}
            <main className="max-w-md mx-auto w-full px-4 pt-4 flex-1">
                {orders.data.length === 0 ? (
                    <div className="text-center py-16 bg-slate-900/40 rounded-3xl border border-slate-800 p-6">
                        <History className="w-12 h-12 text-slate-600 mx-auto mb-3" />
                        <h3 className="text-sm font-bold text-slate-300 mb-1">لا توجد طلبات مسجلة</h3>
                        <p className="text-xs text-slate-500">لم يتم العثور على أي طلبات مطابقة لمعايير البحث.</p>
                    </div>
                ) : (
                    <div className="space-y-3">
                        {orders.data.map((order) => (
                            <Link
                                key={order.id}
                                href={`/orders/${order.id}`}
                                className="block p-4 rounded-2xl bg-slate-900/85 hover:bg-slate-900 border border-slate-800 hover:border-emerald-500/40 transition shadow-lg shadow-black/30 group active:scale-[0.99]"
                            >
                                <div className="flex items-start justify-between gap-2 mb-2">
                                    <div>
                                        <div className="text-xs font-mono font-bold text-emerald-400 group-hover:text-emerald-300 transition">
                                            {order.order_number}
                                        </div>
                                        <div className="text-[11px] text-slate-400 mt-0.5">
                                            {formatDate(order.created_at)}
                                        </div>
                                    </div>
                                    <div>{getStatusBadge(order.status, order.status_label)}</div>
                                </div>

                                <div className="flex items-center justify-between pt-2 border-t border-slate-800/80">
                                    <div className="min-w-0">
                                        <div className="text-xs font-bold text-slate-200 truncate">
                                            {order.product.name_ar}
                                        </div>
                                        <div className="text-[10px] text-slate-500">
                                            {order.product_type === 'direct_topup' ? 'شحن فوري بالمعرف' : 'كود بطاقة رقمية'}
                                        </div>
                                    </div>

                                    <div className="text-left shrink-0">
                                        <div className="text-xs font-bold font-mono text-white">
                                            {parseFloat(order.merchant_cost).toFixed(2)} {order.currency}
                                        </div>
                                    </div>
                                </div>
                            </Link>
                        ))}
                    </div>
                )}
            </main>

            {/* Bottom Nav */}
            <nav className="fixed bottom-0 inset-x-0 z-40 bg-slate-950/90 backdrop-blur-xl border-t border-slate-800 max-w-md mx-auto">
                <div className="flex items-center justify-around py-2 px-3">
                    <Link
                        href="/"
                        className="flex flex-col items-center gap-1 text-slate-500 hover:text-slate-300 py-1 px-3 rounded-xl transition"
                    >
                        <ShoppingBag className="w-5 h-5" />
                        <span className="text-[10px] font-medium">الرئيسية</span>
                    </Link>
                    <Link
                        href="/products"
                        className="flex flex-col items-center gap-1 text-slate-500 hover:text-slate-300 py-1 px-3 rounded-xl transition"
                    >
                        <CreditCard className="w-5 h-5" />
                        <span className="text-[10px] font-medium">المنتجات</span>
                    </Link>
                    <Link
                        href="/wallet"
                        className="flex flex-col items-center gap-1 text-slate-500 hover:text-slate-300 py-1 px-3 rounded-xl transition"
                    >
                        <Wallet className="w-5 h-5" />
                        <span className="text-[10px] font-medium">المحفظة</span>
                    </Link>
                    <Link
                        href="/orders"
                        className="flex flex-col items-center gap-1 text-emerald-400 py-1 px-3 rounded-xl"
                    >
                        <History className="w-5 h-5" />
                        <span className="text-[10px] font-bold">الطلبات</span>
                    </Link>
                </div>
            </nav>
        </div>
    );
}
