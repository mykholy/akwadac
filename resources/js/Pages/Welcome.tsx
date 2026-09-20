import React from 'react';
import { Head } from '@inertiajs/react';
import { ShieldCheck, Smartphone, Zap } from 'lucide-react';

export default function Welcome() {
    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col justify-between p-6">
            <Head title="منصة أكوادك للتاجر" />
            
            {/* Header */}
            <header className="flex items-center justify-between py-4">
                <div className="flex items-center gap-3">
                    <div className="w-10 h-10 rounded-xl bg-gradient-to-tr from-emerald-500 to-cyan-500 flex items-center justify-center shadow-lg shadow-emerald-500/20">
                        <Zap className="w-6 h-6 text-slate-950 stroke-[2.5]" />
                    </div>
                    <div>
                        <h1 className="text-xl font-extrabold tracking-tight bg-gradient-to-r from-emerald-400 via-teal-300 to-cyan-400 bg-clip-text text-transparent">
                            أكوادك
                        </h1>
                        <p className="text-xs text-slate-400 font-medium">بوابة التاجر الذكية</p>
                    </div>
                </div>
                <div className="px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs font-semibold">
                    نسخة تجريبية
                </div>
            </header>

            {/* Hero Section */}
            <main className="flex-1 flex flex-col justify-center items-center text-center my-8 max-w-sm mx-auto">
                <div className="relative mb-6">
                    <div className="w-24 h-24 rounded-3xl bg-slate-900/80 border border-slate-800 flex items-center justify-center shadow-2xl">
                        <Smartphone className="w-12 h-12 text-emerald-400" />
                    </div>
                    <div className="absolute -bottom-2 -right-2 p-2 rounded-xl bg-emerald-500 text-slate-950 shadow-lg">
                        <ShieldCheck className="w-5 h-5" />
                    </div>
                </div>

                <h2 className="text-2xl font-black mb-3 leading-snug">
                    منصة شحن وبطاقات رقمية صُممت لأجلك
                </h2>
                <p className="text-sm text-slate-400 leading-relaxed mb-8">
                    كل ما يحتاجه متجرك من بطاقات ألعاب وشحن فوري برصيد موحد وأسعار واضحة مع إيصالات فورية للطباعة.
                </p>

                <div className="w-full space-y-3">
                    <a
                        href="/login"
                        className="w-full py-3.5 px-6 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-400 hover:to-teal-500 text-slate-950 font-bold text-base shadow-xl shadow-emerald-500/20 flex items-center justify-center transition-all active:scale-[0.98]"
                    >
                        تسجيل الدخول للمتجر
                    </a>
                    <a
                        href="/admin"
                        className="w-full py-3.5 px-6 rounded-2xl bg-slate-900/60 hover:bg-slate-900 text-slate-300 border border-slate-800 font-semibold text-sm flex items-center justify-center transition-all"
                    >
                        لوحة تحكم الإدارة (Filament)
                    </a>
                </div>
            </main>

            {/* Footer */}
            <footer className="text-center text-xs text-slate-500 py-3">
                &copy; 2026 أكوادك — جميع الحقوق محفوظة
            </footer>
        </div>
    );
}
