import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { ArrowRight, Wallet, ArrowDownLeft, ArrowUpRight, Lock, RotateCcw, PlusCircle, Sparkles, ShieldCheck, CreditCard, ShoppingBag, History } from 'lucide-react';

interface WalletData {
    id: string;
    available_balance: string;
    reserved_balance: string;
    total_balance: string;
    currency: string;
}

interface TransactionItem {
    id: string;
    type: string;
    amount: string;
    currency: string;
    reference_type: string;
    reference_id: string;
    balance_available_after: string;
    balance_reserved_after: string;
    metadata?: Record<string, any> | null;
    created_at: string;
}

interface WalletIndexProps extends PageProps {
    wallet: WalletData;
    transactions: {
        data: TransactionItem[];
        current_page: number;
        last_page: number;
        next_page_url?: string | null;
        prev_page_url?: string | null;
    };
    filters: {
        type?: string;
    };
    is_demo: boolean;
    can_demo_topup: boolean;
    flash: {
        success?: string;
        error?: string;
    };
}

export default function WalletIndex({ wallet, transactions, filters, can_demo_topup, flash }: WalletIndexProps) {
    const [topupAmount, setTopupAmount] = useState('1000');
    const [isSubmitting, setIsSubmitting] = useState(false);

    const handleDemoTopup = (amount: string) => {
        setIsSubmitting(true);
        router.post(
            '/wallet/demo-topup',
            { amount },
            {
                onFinish: () => setIsSubmitting(false),
            }
        );
    };

    const handleFilterType = (type: string) => {
        router.get(
            '/wallet',
            { type: type || undefined },
            { preserveState: true, replace: true }
        );
    };

    const formatMoney = (val?: string) => {
        const num = parseFloat(val || '0');
        return new Intl.NumberFormat('ar-EG', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(num);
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

    const getTxDetails = (type: string) => {
        switch (type) {
            case 'demo_bonus':
                return {
                    label: 'رصيد تجريبي مبدئي',
                    icon: PlusCircle,
                    color: 'text-emerald-400',
                    bg: 'bg-emerald-950/60',
                    isCredit: true,
                };
            case 'credit':
                return {
                    label: 'إيداع رصيد بالمحفظة',
                    icon: ArrowDownLeft,
                    color: 'text-emerald-400',
                    bg: 'bg-emerald-950/60',
                    isCredit: true,
                };
            case 'reserve':
                return {
                    label: 'حجز رصيد لطلب قيد التنفيذ',
                    icon: Lock,
                    color: 'text-amber-400',
                    bg: 'bg-amber-950/60',
                    isCredit: false,
                };
            case 'release':
                return {
                    label: 'فك حجز رصيد بعد إلغاء/فشل',
                    icon: RotateCcw,
                    color: 'text-cyan-400',
                    bg: 'bg-cyan-950/60',
                    isCredit: true,
                };
            case 'debit':
                return {
                    label: 'خصم نهائي لاكتمال الطلب',
                    icon: ArrowUpRight,
                    color: 'text-rose-400',
                    bg: 'bg-rose-950/60',
                    isCredit: false,
                };
            case 'refund':
                return {
                    label: 'استرداد قيمة طلب ملغي',
                    icon: RotateCcw,
                    color: 'text-emerald-400',
                    bg: 'bg-emerald-950/60',
                    isCredit: true,
                };
            default:
                return {
                    label: 'حركة رصيد',
                    icon: Wallet,
                    color: 'text-slate-300',
                    bg: 'bg-slate-800',
                    isCredit: true,
                };
        }
    };

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col antialiased pb-24 selection:bg-emerald-500 selection:text-white">
            <Head title="محفظة التاجر وسجل الحركات | أكوادك" />

            {/* Header */}
            <header className="sticky top-0 z-30 bg-slate-950/85 backdrop-blur-xl border-b border-slate-800 px-4 py-3">
                <div className="max-w-md mx-auto flex items-center justify-between">
                    <Link
                        href="/"
                        className="flex items-center gap-1.5 text-xs text-slate-400 hover:text-emerald-400 transition"
                    >
                        <ArrowRight className="w-4 h-4" />
                        <span>الرئيسية</span>
                    </Link>
                    <h1 className="text-sm font-bold text-white">محفظة التاجر الرقمية</h1>
                </div>
            </header>

            <main className="max-w-md mx-auto w-full px-4 pt-4 space-y-4 flex-1">
                {flash.success && (
                    <div className="p-3 rounded-2xl bg-emerald-950/50 border border-emerald-800/60 text-emerald-300 text-xs font-medium text-center">
                        {flash.success}
                    </div>
                )}

                {/* Hero Balance Card */}
                <div className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-950/80 via-slate-900 to-slate-900 border border-emerald-800/60 p-5 shadow-2xl shadow-black/50">
                    <div className="flex items-center justify-between text-xs text-emerald-400 mb-2 font-medium">
                        <span className="flex items-center gap-1.5">
                            <Wallet className="w-4 h-4" />
                            <span>الرصيد المتاح للاستخدام</span>
                        </span>
                        <span className="text-[11px] font-mono text-slate-400">{wallet.currency}</span>
                    </div>

                    <div className="flex items-baseline gap-2 mb-4">
                        <span className="text-3xl font-extrabold tracking-tight text-white font-mono">
                            {formatMoney(wallet.available_balance)}
                        </span>
                        <span className="text-sm font-bold text-emerald-400">جنيه مصري</span>
                    </div>

                    <div className="grid grid-cols-2 gap-2 pt-3 border-t border-slate-800/80 text-xs">
                        <div className="bg-slate-950/50 p-2.5 rounded-xl border border-slate-800/60">
                            <div className="text-[10px] text-slate-400 mb-0.5">الرصيد المحجوز</div>
                            <div className="font-mono font-bold text-amber-400">
                                {formatMoney(wallet.reserved_balance)} ج.م
                            </div>
                        </div>
                        <div className="bg-slate-950/50 p-2.5 rounded-xl border border-slate-800/60">
                            <div className="text-[10px] text-slate-400 mb-0.5">إجمالي رصيد المحفظة</div>
                            <div className="font-mono font-bold text-slate-200">
                                {formatMoney(wallet.total_balance)} ج.م
                            </div>
                        </div>
                    </div>
                </div>

                {/* Demo Top-up Card (Only visible in Demo/Testing environment) */}
                {can_demo_topup && (
                    <div className="rounded-3xl bg-slate-900/90 border border-slate-800 p-5 shadow-xl shadow-black/40">
                        <div className="flex items-center justify-between mb-3">
                            <div className="text-xs font-bold text-emerald-400 flex items-center gap-1.5">
                                <Sparkles className="w-4 h-4" />
                                <span>شحن رصيد تجريبي فوري</span>
                            </div>
                            <span className="text-[10px] bg-emerald-950 text-emerald-400 px-2 py-0.5 rounded border border-emerald-800 font-mono">
                                بيئة تجريبية
                            </span>
                        </div>

                        <div className="grid grid-cols-4 gap-2 mb-3">
                            {['500', '1000', '5000', '10000'].map((amt) => (
                                <button
                                    key={amt}
                                    type="button"
                                    onClick={() => setTopupAmount(amt)}
                                    className={`py-2 rounded-xl text-xs font-bold font-mono transition ${
                                        topupAmount === amt
                                            ? 'bg-emerald-500 text-slate-950 shadow-md shadow-emerald-500/20'
                                            : 'bg-slate-950 border border-slate-800 text-slate-300 hover:border-slate-700'
                                    }`}
                                >
                                    +{amt}
                                </button>
                            ))}
                        </div>

                        <div className="flex gap-2">
                            <input
                                type="number"
                                dir="ltr"
                                min="10"
                                max="100000"
                                value={topupAmount}
                                onChange={(e) => setTopupAmount(e.target.value)}
                                className="flex-1 px-3 py-2 bg-slate-950 border border-slate-800 rounded-xl text-sm font-mono text-right text-slate-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/40"
                                placeholder="مبلغ الشحن..."
                            />
                            <button
                                type="button"
                                disabled={isSubmitting}
                                onClick={() => handleDemoTopup(topupAmount)}
                                className="px-4 py-2 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 text-slate-950 font-bold rounded-xl text-xs transition disabled:opacity-50"
                            >
                                {isSubmitting ? 'جاري الشحن...' : 'شحن الآن'}
                            </button>
                        </div>
                    </div>
                )}

                {/* Ledger Transactions History */}
                <div className="space-y-3">
                    <div className="flex items-center justify-between pt-2">
                        <h2 className="text-xs font-bold text-slate-300">سجل حركات المحفظة (Ledger)</h2>
                        <span className="text-[10px] text-slate-500 font-mono">سجل محاسبي غير قابل للتعديل</span>
                    </div>

                    {/* Filter Pills */}
                    <div className="flex gap-1.5 overflow-x-auto no-scrollbar pb-1">
                        {[
                            { key: '', label: 'الكل' },
                            { key: 'credit', label: 'إيداع' },
                            { key: 'reserve', label: 'حجز' },
                            { key: 'release', label: 'فك حجز' },
                            { key: 'debit', label: 'خصم' },
                            { key: 'refund', label: 'استرداد' },
                        ].map((flt) => (
                            <button
                                key={flt.key}
                                onClick={() => handleFilterType(flt.key)}
                                className={`text-[11px] px-2.5 py-1 rounded-lg border whitespace-nowrap transition ${
                                    (filters.type || '') === flt.key
                                        ? 'bg-emerald-950 border-emerald-700 text-emerald-300'
                                        : 'bg-slate-900 border-slate-800 text-slate-400 hover:text-slate-200'
                                }`}
                            >
                                {flt.label}
                            </button>
                        ))}
                    </div>

                    {/* Transaction List */}
                    {transactions.data.length === 0 ? (
                        <div className="text-center py-10 bg-slate-900/40 rounded-2xl border border-slate-800 text-xs text-slate-500">
                            لا توجد حركات مسجلة في هذا التصنيف.
                        </div>
                    ) : (
                        <div className="space-y-2">
                            {transactions.data.map((tx) => {
                                const details = getTxDetails(tx.type);
                                const IconComponent = details.icon;

                                return (
                                    <div
                                        key={tx.id}
                                        className="p-3 rounded-2xl bg-slate-900/80 border border-slate-800/80 flex items-center justify-between gap-3 shadow-md shadow-black/20"
                                    >
                                        <div className="flex items-center gap-3 min-w-0">
                                            <div className={`w-9 h-9 rounded-xl ${details.bg} ${details.color} flex items-center justify-center shrink-0`}>
                                                <IconComponent className="w-4 h-4" />
                                            </div>
                                            <div className="min-w-0">
                                                <div className="text-xs font-bold text-slate-200 truncate">
                                                    {details.label}
                                                </div>
                                                <div className="text-[10px] text-slate-500 font-mono mt-0.5">
                                                    {formatDate(tx.created_at)} • مرجع: {tx.reference_id}
                                                </div>
                                            </div>
                                        </div>

                                        <div className="text-left shrink-0">
                                            <div className={`text-xs font-bold font-mono ${details.isCredit ? 'text-emerald-400' : 'text-slate-200'}`}>
                                                {details.isCredit ? '+' : '-'}{formatMoney(tx.amount)} ج.م
                                            </div>
                                            <div className="text-[9px] text-slate-500 font-mono mt-0.5">
                                                بعد الحركة: {formatMoney(tx.balance_available_after)}
                                            </div>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>
            </main>

            {/* Mobile Bottom Navigation Bar */}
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
                        className="flex flex-col items-center gap-1 text-emerald-400 py-1 px-3 rounded-xl"
                    >
                        <Wallet className="w-5 h-5" />
                        <span className="text-[10px] font-bold">المحفظة</span>
                    </Link>
                    <Link
                        href="/orders"
                        className="flex flex-col items-center gap-1 text-slate-500 hover:text-slate-300 py-1 px-3 rounded-xl transition"
                    >
                        <History className="w-5 h-5" />
                        <span className="text-[10px] font-medium">الطلبات</span>
                    </Link>
                </div>
            </nav>
        </div>
    );
}
