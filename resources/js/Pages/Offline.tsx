import React from 'react';
import { Head, Link } from '@inertiajs/react';
import { WifiOff, RefreshCw, ShoppingBag, ShieldAlert } from 'lucide-react';

export default function Offline() {
    const handleReload = () => {
        window.location.reload();
    };

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col items-center justify-center p-6 text-center antialiased selection:bg-emerald-500 selection:text-white">
            <Head title="غير متصل بالإنترنت | أكوادك" />

            <div className="w-16 h-16 rounded-3xl bg-rose-500/10 border border-rose-500/20 text-rose-400 flex items-center justify-center mb-6 shadow-xl shadow-rose-500/5">
                <WifiOff className="w-8 h-8" />
            </div>

            <h1 className="text-xl font-bold text-white mb-2">
                أنت غير متصل بالإنترنت
            </h1>

            <p className="text-xs text-slate-400 max-w-xs leading-relaxed mb-6">
                للحفاظ على سلامة محفظتك وضمان دقة الأكواد والشحن، تتطلب العمليات المالية اتصالاً فعالاً بالشبكة.
            </p>

            <div className="bg-slate-900/80 border border-slate-800 rounded-2xl p-4 max-w-xs w-full text-right text-xs text-slate-300 mb-6 space-y-2">
                <div className="flex items-center gap-2 text-amber-400 font-bold">
                    <ShieldAlert className="w-4 h-4" />
                    <span>سياسة الأمان المالي:</span>
                </div>
                <p className="text-[11px] text-slate-400 leading-relaxed">
                    لا نقوم بتخزين بيانات الطلبات أو الشحن المالي محلياً عند انقطاع الاتصال لمنع ازدواج العمليات.
                </p>
            </div>

            <div className="flex flex-col gap-3 w-full max-w-xs">
                <button
                    onClick={handleReload}
                    className="w-full py-3 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition flex items-center justify-center gap-2 shadow-lg shadow-emerald-500/20"
                >
                    <RefreshCw className="w-4 h-4" />
                    <span>إعادة المحاولة والاتصال</span>
                </button>

                <Link
                    href="/"
                    className="w-full py-3 px-4 rounded-xl border border-slate-800 hover:bg-slate-900 text-slate-400 text-xs font-semibold transition flex items-center justify-center gap-2"
                >
                    <ShoppingBag className="w-4 h-4" />
                    <span>العودة للرئيسية</span>
                </Link>
            </div>
        </div>
    );
}
