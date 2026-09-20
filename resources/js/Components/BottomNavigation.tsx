import React, { useState } from 'react';
import { Link, router, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { 
    Home, 
    ShoppingBag, 
    History, 
    Wallet, 
    MoreHorizontal, 
    LogOut, 
    ShieldCheck, 
    Store, 
    User, 
    Sparkles, 
    X, 
    HelpCircle,
    Download
} from 'lucide-react';

interface AuthProps extends PageProps {
    auth?: {
        user?: {
            id: string;
            name: string;
            phone: string;
            role: string;
            is_owner: boolean;
            is_staff: boolean;
        } | null;
        merchant?: {
            id: string;
            name: string;
            phone: string;
            status: string;
            is_active: boolean;
            is_demo: boolean;
        } | null;
        wallet?: {
            available_balance: string;
            reserved_balance: string;
            currency: string;
        } | null;
    };
}

interface BottomNavigationProps {
    activeTab?: 'home' | 'products' | 'orders' | 'wallet' | 'more';
}

export default function BottomNavigation({ activeTab }: BottomNavigationProps) {
    const { auth } = usePage<AuthProps>().props;
    const [isMoreOpen, setIsMoreOpen] = useState(false);

    // Determine current path if activeTab not explicitly passed
    const pathname = typeof window !== 'undefined' ? window.location.pathname : '/';
    const currentTab = activeTab || (
        pathname === '/' ? 'home' :
        pathname.startsWith('/products') ? 'products' :
        pathname.startsWith('/orders') ? 'orders' :
        pathname.startsWith('/wallet') ? 'wallet' : 'home'
    );

    const handleLogout = () => {
        router.post('/logout');
    };

    return (
        <>
            {/* Slide-up "More" Drawer */}
            {isMoreOpen && (
                <div 
                    className="fixed inset-0 z-50 bg-black/70 backdrop-blur-sm flex flex-col justify-end animate-in fade-in duration-200"
                    onClick={() => setIsMoreOpen(false)}
                >
                    <div 
                        className="bg-slate-900 border-t border-slate-800 rounded-t-3xl max-w-md w-full mx-auto p-5 space-y-4 shadow-2xl animate-in slide-in-from-bottom-5 duration-300"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="flex items-center justify-between pb-3 border-b border-slate-800">
                            <div className="flex items-center gap-3">
                                <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-400 to-teal-600 text-slate-950 flex items-center justify-center font-black shadow-md shadow-emerald-500/20">
                                    <Sparkles className="w-5 h-5" />
                                </div>
                                <div>
                                    <div className="text-sm font-bold text-white flex items-center gap-1.5">
                                        <span>{auth?.merchant?.name || 'متجر أكوادك'}</span>
                                        {auth?.merchant?.is_demo && (
                                            <span className="text-[10px] bg-emerald-950 text-emerald-400 px-1.5 py-0.5 rounded border border-emerald-800 font-semibold">
                                                تجريبي
                                            </span>
                                        )}
                                    </div>
                                    <div className="text-xs text-slate-400">
                                        {auth?.user?.name} ({auth?.user?.is_owner ? 'المالك' : 'موظف'})
                                    </div>
                                </div>
                            </div>
                            <button
                                onClick={() => setIsMoreOpen(false)}
                                className="p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition min-w-[44px] min-h-[44px] flex items-center justify-center"
                                aria-label="إغلاق القائمة"
                            >
                                <X className="w-5 h-5" />
                            </button>
                        </div>

                        {/* Merchant Details Info */}
                        <div className="bg-slate-950/60 rounded-2xl p-3 border border-slate-800/80 space-y-2 text-xs">
                            <div className="flex items-center justify-between text-slate-400">
                                <span className="flex items-center gap-1.5">
                                    <Store className="w-3.5 h-3.5 text-emerald-400" />
                                    <span>رقم هاتف المتجر:</span>
                                </span>
                                <span className="font-mono text-slate-200">{auth?.merchant?.phone || '-'}</span>
                            </div>
                            <div className="flex items-center justify-between text-slate-400">
                                <span className="flex items-center gap-1.5">
                                    <User className="w-3.5 h-3.5 text-teal-400" />
                                    <span>رقم هاتف المستخدم:</span>
                                </span>
                                <span className="font-mono text-slate-200">{auth?.user?.phone || '-'}</span>
                            </div>
                            <div className="flex items-center justify-between text-slate-400">
                                <span className="flex items-center gap-1.5">
                                    <ShieldCheck className="w-3.5 h-3.5 text-emerald-400" />
                                    <span>حالة المتجر:</span>
                                </span>
                                <span className="text-emerald-400 font-medium">نشط ومعتمد</span>
                            </div>
                        </div>

                        {/* Quick links & Logout */}
                        <div className="space-y-2 pt-1">
                            <Link
                                href="/wallet"
                                onClick={() => setIsMoreOpen(false)}
                                className="flex items-center justify-between p-3 rounded-xl bg-slate-800/50 hover:bg-slate-800 text-slate-200 text-xs font-semibold transition"
                            >
                                <div className="flex items-center gap-2.5">
                                    <Wallet className="w-4 h-4 text-emerald-400" />
                                    <span>إدارة المحفظة والرصيد</span>
                                </div>
                                <span className="text-emerald-400 font-mono font-bold">
                                    {auth?.wallet?.available_balance || '0.00'} {auth?.wallet?.currency || 'EGP'}
                                </span>
                            </Link>

                            <button
                                onClick={handleLogout}
                                className="w-full flex items-center justify-center gap-2 p-3 rounded-xl bg-rose-500/10 hover:bg-rose-500/20 text-rose-400 text-xs font-bold transition border border-rose-500/20 min-h-[44px]"
                            >
                                <LogOut className="w-4 h-4" />
                                <span>تسجيل الخروج من الحساب</span>
                            </button>
                        </div>
                    </div>
                </div>
            )}

            {/* Fixed Mobile Bottom Navigation Bar (390px baseline) */}
            <nav 
                aria-label="شريط التنقل السفلي"
                className="fixed bottom-0 inset-x-0 z-40 bg-slate-950/95 backdrop-blur-xl border-t border-slate-800 max-w-md mx-auto"
            >
                <div className="grid grid-cols-5 py-1.5 px-1">
                    {/* 1. الرئيسية */}
                    <Link
                        href="/"
                        className={`flex flex-col items-center justify-center py-1.5 px-1 rounded-xl transition min-h-[48px] ${
                            currentTab === 'home'
                                ? 'text-emerald-400 font-bold'
                                : 'text-slate-400 hover:text-slate-200 font-medium'
                        }`}
                        aria-current={currentTab === 'home' ? 'page' : undefined}
                    >
                        <Home className={`w-5 h-5 mb-1 transition ${currentTab === 'home' ? 'scale-110' : ''}`} />
                        <span className="text-[10px]">الرئيسية</span>
                    </Link>

                    {/* 2. المنتجات */}
                    <Link
                        href="/products"
                        className={`flex flex-col items-center justify-center py-1.5 px-1 rounded-xl transition min-h-[48px] ${
                            currentTab === 'products'
                                ? 'text-emerald-400 font-bold'
                                : 'text-slate-400 hover:text-slate-200 font-medium'
                        }`}
                        aria-current={currentTab === 'products' ? 'page' : undefined}
                    >
                        <ShoppingBag className={`w-5 h-5 mb-1 transition ${currentTab === 'products' ? 'scale-110' : ''}`} />
                        <span className="text-[10px]">المنتجات</span>
                    </Link>

                    {/* 3. العمليات */}
                    <Link
                        href="/orders"
                        className={`flex flex-col items-center justify-center py-1.5 px-1 rounded-xl transition min-h-[48px] ${
                            currentTab === 'orders'
                                ? 'text-emerald-400 font-bold'
                                : 'text-slate-400 hover:text-slate-200 font-medium'
                        }`}
                        aria-current={currentTab === 'orders' ? 'page' : undefined}
                    >
                        <History className={`w-5 h-5 mb-1 transition ${currentTab === 'orders' ? 'scale-110' : ''}`} />
                        <span className="text-[10px]">العمليات</span>
                    </Link>

                    {/* 4. الرصيد */}
                    <Link
                        href="/wallet"
                        className={`flex flex-col items-center justify-center py-1.5 px-1 rounded-xl transition min-h-[48px] ${
                            currentTab === 'wallet'
                                ? 'text-emerald-400 font-bold'
                                : 'text-slate-400 hover:text-slate-200 font-medium'
                        }`}
                        aria-current={currentTab === 'wallet' ? 'page' : undefined}
                    >
                        <Wallet className={`w-5 h-5 mb-1 transition ${currentTab === 'wallet' ? 'scale-110' : ''}`} />
                        <span className="text-[10px]">الرصيد</span>
                    </Link>

                    {/* 5. المزيد */}
                    <button
                        onClick={() => setIsMoreOpen(true)}
                        className={`flex flex-col items-center justify-center py-1.5 px-1 rounded-xl transition min-h-[48px] ${
                            isMoreOpen
                                ? 'text-emerald-400 font-bold'
                                : 'text-slate-400 hover:text-slate-200 font-medium'
                        }`}
                        aria-label="المزيد من الخيارات"
                    >
                        <MoreHorizontal className="w-5 h-5 mb-1" />
                        <span className="text-[10px]">المزيد</span>
                    </button>
                </div>
            </nav>
        </>
    );
}
