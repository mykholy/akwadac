import React from 'react';
import { Head, Link } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { ArrowRight, CheckCircle2, Clock, AlertCircle, RefreshCw, Eye, Printer, ShieldCheck, Tag } from 'lucide-react';

interface OrderDetail {
    id: string;
    order_number: string;
    status: string;
    status_label: string;
    product_type: 'voucher' | 'direct_topup';
    merchant_cost: string;
    currency: string;
    input_payload?: Record<string, any> | null;
    idempotency_key: string;
    created_at: string;
    completed_at?: string | null;
    product: {
        id: string;
        name_ar: string;
        name_en?: string;
        face_value?: string | null;
        face_currency?: string | null;
    };
    voucher?: {
        id: string;
        is_revealed: boolean;
        masked_code?: string | null;
        expiry_at?: string | null;
    } | null;
    history: Array<{
        from?: string | null;
        to: string;
        to_label: string;
        reason?: string | null;
        created_at: string;
    }>;
}

interface OrderShowProps extends PageProps {
    order: OrderDetail;
    flash: {
        success?: string;
        error?: string;
    };
}

export default function OrderShow({ order, flash }: OrderShowProps) {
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

    const isSuccess = order.status === 'SUCCESS';
    const isProcessing = ['BALANCE_RESERVED', 'ROUTING', 'PROCESSING', 'PENDING'].includes(order.status);
    const isFailed = order.status === 'FAILED';
    const isRefunded = order.status === 'REFUNDED';
    const isUnknown = order.status === 'UNKNOWN';

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col antialiased pb-28 selection:bg-emerald-500 selection:text-white">
            <Head title={`طلب رقم ${order.order_number} | أكوادك`} />

            {/* Header */}
            <header className="sticky top-0 z-30 bg-slate-950/85 backdrop-blur-xl border-b border-slate-800 px-4 py-3">
                <div className="max-w-md mx-auto flex items-center justify-between">
                    <Link
                        href="/orders"
                        className="flex items-center gap-1.5 text-xs text-slate-400 hover:text-emerald-400 transition"
                    >
                        <ArrowRight className="w-4 h-4" />
                        <span>سجل الطلبات</span>
                    </Link>
                    <span className="text-xs font-mono font-bold text-slate-300">
                        {order.order_number}
                    </span>
                </div>
            </header>

            <main className="max-w-md mx-auto w-full px-4 pt-4 space-y-4 flex-1">
                {flash.success && (
                    <div className="p-3 rounded-2xl bg-emerald-950/50 border border-emerald-800/60 text-emerald-300 text-xs font-medium text-center">
                        {flash.success}
                    </div>
                )}

                {/* Status Hero Card */}
                <div className={`rounded-3xl p-6 border shadow-xl shadow-black/40 text-center ${
                    isSuccess
                        ? 'bg-gradient-to-br from-emerald-950/80 via-slate-900 to-slate-900 border-emerald-700/60'
                        : isProcessing
                        ? 'bg-gradient-to-br from-amber-950/80 via-slate-900 to-slate-900 border-amber-700/60'
                        : isFailed
                        ? 'bg-gradient-to-br from-rose-950/80 via-slate-900 to-slate-900 border-rose-700/60'
                        : 'bg-slate-900 border-slate-800'
                }`}>
                    <div className="inline-flex items-center justify-center w-14 h-14 rounded-2xl mb-3 shadow-lg">
                        {isSuccess && <CheckCircle2 className="w-8 h-8 text-emerald-400" />}
                        {isProcessing && <RefreshCw className="w-8 h-8 text-amber-400 animate-spin" />}
                        {isFailed && <AlertCircle className="w-8 h-8 text-rose-400" />}
                        {isRefunded && <RefreshCw className="w-8 h-8 text-cyan-400" />}
                        {isUnknown && <Clock className="w-8 h-8 text-purple-400" />}
                    </div>

                    <h1 className="text-lg font-extrabold text-white mb-1">
                        {order.status_label}
                    </h1>
                    <p className="text-xs text-slate-400 font-mono">
                        {formatDate(order.created_at)}
                    </p>
                </div>

                {/* Product & Order Details Card */}
                <div className="rounded-3xl bg-slate-900/90 border border-slate-800 p-5 shadow-xl shadow-black/30 space-y-3">
                    <div className="flex items-center justify-between pb-3 border-b border-slate-800">
                        <span className="text-xs text-slate-400">المنتج</span>
                        <span className="text-sm font-bold text-white">{order.product.name_ar}</span>
                    </div>

                    <div className="flex items-center justify-between pb-3 border-b border-slate-800">
                        <span className="text-xs text-slate-400">نوع المنتج</span>
                        <span className="text-xs font-semibold text-slate-300">
                            {order.product_type === 'direct_topup' ? 'شحن فوري بالمعرف' : 'كود بطاقة رقمية'}
                        </span>
                    </div>

                    {order.input_payload?.player_id && (
                        <div className="flex items-center justify-between pb-3 border-b border-slate-800">
                            <span className="text-xs text-slate-400">معرف الحساب / اللاعب</span>
                            <span className="text-xs font-mono font-bold text-cyan-400">
                                {order.input_payload.player_id}
                            </span>
                        </div>
                    )}

                    <div className="flex items-center justify-between pt-1">
                        <span className="text-xs text-slate-400">تكلفة الشراء المخصومة</span>
                        <span className="text-base font-mono font-extrabold text-emerald-400">
                            {parseFloat(order.merchant_cost).toFixed(2)} {order.currency}
                        </span>
                    </div>
                </div>

                {/* Status Timeline History */}
                <div className="rounded-3xl bg-slate-900/90 border border-slate-800 p-5 shadow-xl shadow-black/30">
                    <h2 className="text-xs font-bold text-slate-300 mb-3 flex items-center gap-1.5">
                        <Clock className="w-4 h-4 text-emerald-400" />
                        <span>مراحل معالجة الطلب</span>
                    </h2>

                    <div className="space-y-3 relative pr-3 border-r border-slate-800">
                        {order.history.map((step, idx) => (
                            <div key={idx} className="relative pr-4">
                                <div className="absolute right-[-19px] top-1.5 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-4 ring-slate-950" />
                                <div className="text-xs font-bold text-slate-200">{step.to_label}</div>
                                {step.reason && (
                                    <div className="text-[11px] text-slate-400 mt-0.5">{step.reason}</div>
                                )}
                                <div className="text-[10px] text-slate-500 font-mono mt-0.5">
                                    {formatDate(step.created_at)}
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
            </main>
        </div>
    );
}
