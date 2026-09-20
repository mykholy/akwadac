import React from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { Sparkles, Wallet, LogOut, ShieldCheck, ShoppingBag, History, CreditCard, ChevronLeft } from 'lucide-react';

interface AuthProps extends PageProps {
    auth: {
        user: {
            id: string;
            name: string;
            phone: string;
            role: string;
            is_owner: boolean;
            is_staff: boolean;
        } | null;
        merchant: {
            id: string;
            name: string;
            phone: string;
            status: string;
            is_active: boolean;
            is_demo: boolean;
        } | null;
        wallet: {
            available_balance: string;
            reserved_balance: string;
            currency: string;
        } | null;
    };
    flash: {
        success?: string;
        error?: string;
    };
}

export default function Home() {
    const { auth, flash } = usePage<AuthProps>().props;

    const handleLogout = () => {
        router.post('/logout');
    };

    const formatCurrency = (amount?: string) => {
        const num = parseFloat(amount || '0');
        return new Intl.NumberFormat('ar-EG', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(num);
    };

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col antialiased pb-20 selection:bg-emerald-500 selection:text-white">
            <Head title="الرئيسية | أكوادك" />

            {/* Top Bar */}
            <header className="sticky top-0 z-30 bg-slate-950/80 backdrop-blur-xl border-b border-slate-800/80 px-4 py-3">
                <div className="max-w-md mx-auto flex items-center justify-between">
                    <div className="flex items-center gap-2.5">
                        <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-400 to-teal-600 text-slate-950 flex items-center justify-center font-black shadow-md shadow-emerald-500/20">
                            <Sparkles className="w-5 h-5" />
                        </div>
                        <div>
                            <div className="text-sm font-bold text-slate-100 flex items-center gap-1.5">
                                <span>{auth.merchant?.name || 'متجر أكوادك'}</span>
                                {auth.merchant?.is_demo && (
                                    <span className="text-[10px] bg-emerald-950 text-emerald-400 px-1.5 py-0.5 rounded border border-emerald-800">
                                        تجريبي
                                    </span>
                                )}
                            </div>
                            <div className="text-[11px] text-slate-400 font-medium">
                                {auth.user?.name} • {auth.user?.is_owner ? 'المالك' : 'موظف'}
                            </div>
                        </div>
                    </div>

                    <button
                        onClick={handleLogout}
                        className="p-2 rounded-xl text-slate-400 hover:text-rose-400 hover:bg-slate-900 transition"
                        title="تسجيل الخروج"
                    >
                        <LogOut className="w-5 h-5" />
                    </button>
                </div>
            </header>

            {/* Main Content Area (Mobile Container 390px baseline) */}
            <main className="max-w-md mx-auto w-full px-4 pt-4 flex-1">
                {flash.success && (
                    <div className="mb-4 p-3 rounded-2xl bg-emerald-950/50 border border-emerald-800/60 text-emerald-300 text-xs font-medium text-center">
                        {flash.success}
                    </div>
                )}

                {/* Wallet Balance Card */}
                <div className="relative overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-950/70 via-slate-900 to-slate-900 border border-emerald-800/50 p-5 shadow-xl shadow-black/40 mb-5">
                    <div className="absolute top-0 left-0 w-40 h-40 bg-emerald-500/10 rounded-full blur-2xl pointer-events-none" />
                    
                    <div className="flex items-center justify-between text-xs font-medium text-emerald-400 mb-2">
                        <span className="flex items-center gap-1.5">
                            <Wallet className="w-4 h-4" />
                            <span>رصيد المحفظة المتاح</span>
                        </span>
                        <span className="text-[11px] font-mono text-slate-400">
                            {auth.wallet?.currency || 'EGP'}
                        </span>
                    </div>

                    <div className="flex items-baseline gap-2 mb-3">
                        <span className="text-3xl font-extrabold tracking-tight text-white font-mono">
                            {formatCurrency(auth.wallet?.available_balance)}
                        </span>
                        <span className="text-sm font-bold text-emerald-400">
                            جنيه مصري
                        </span>
                    </div>

                    {parseFloat(auth.wallet?.reserved_balance || '0') > 0 && (
                        <div className="text-xs text-amber-400/90 pt-2 border-t border-slate-800 flex justify-between">
                            <span>الرصيد المحجوز لطلبات قيد التنفيذ:</span>
                            <span className="font-mono font-bold">
                                {formatCurrency(auth.wallet?.reserved_balance)} ج.م
                            </span>
                        </div>
                    )}
                </div>

                {/* Quick Action Navigation Buttons */}
                <div className="grid grid-cols-2 gap-3 mb-6">
                    <Link
                        href="/products"
                        className="flex flex-col items-center justify-center p-4 rounded-2xl bg-slate-900/90 border border-slate-800 hover:border-emerald-500/50 transition group shadow-lg shadow-black/20"
                    >
                        <div className="w-10 h-10 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center mb-2 group-hover:scale-110 transition">
                            <ShoppingBag className="w-5 h-5" />
                        </div>
                        <span className="text-xs font-bold text-slate-200">كتالوج البطاقات</span>
                        <span className="text-[10px] text-slate-500 mt-0.5">شراء فوري ومباشر</span>
                    </Link>

                    <Link
                        href="/orders"
                        className="flex flex-col items-center justify-center p-4 rounded-2xl bg-slate-900/90 border border-slate-800 hover:border-emerald-500/50 transition group shadow-lg shadow-black/20"
                    >
                        <div className="w-10 h-10 rounded-xl bg-teal-500/10 text-teal-400 flex items-center justify-center mb-2 group-hover:scale-110 transition">
                            <History className="w-5 h-5" />
                        </div>
                        <span className="text-xs font-bold text-slate-200">سجل العمليات</span>
                        <span className="text-[10px] text-slate-500 mt-0.5">الفواتير والأكواد</span>
                    </Link>
                </div>

                {/* Status Notice */}
                <div className="bg-slate-900/50 border border-slate-800/80 rounded-2xl p-4 text-xs text-slate-400 leading-relaxed">
                    <div className="flex items-center gap-2 text-emerald-400 font-bold mb-1">
                        <ShieldCheck className="w-4 h-4" />
                        <span>نظام أكوادك المباشر</span>
                    </div>
                    أنت متصل بالبيئة التجريبية للتاجر. يمكنك تصفح المنتجات والشحن الفوري واختبار سيناريوهات الأمان بسلاسة.
                </div>
            </main>

            {/* Mobile Bottom Navigation Bar */}
            <nav className="fixed bottom-0 inset-x-0 z-40 bg-slate-950/90 backdrop-blur-xl border-t border-slate-800 max-w-md mx-auto">
                <div className="flex items-center justify-around py-2 px-3">
                    <Link
                        href="/"
                        className="flex flex-col items-center gap-1 text-emerald-400 py-1 px-3 rounded-xl"
                    >
                        <ShoppingBag className="w-5 h-5" />
                        <span className="text-[10px] font-bold">الرئيسية</span>
                    </Link>
                    <Link
                        href="/products"
                        className="flex flex-col items-center gap-1 text-slate-500 hover:text-slate-300 py-1 px-3 rounded-xl transition"
                    >
                        <CreditCard className="w-5 h-5" />
                        <span className="text-[10px] font-medium">المنتجات</span>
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
