import React, { useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Phone, Lock, Eye, EyeOff, Sparkles, ShieldCheck, ArrowLeft } from 'lucide-react';

interface LoginProps {
    status?: string;
    canResetPassword?: boolean;
    demoCredentials?: {
        phone: string;
        password: string;
    } | null;
}

export default function Login({ status, demoCredentials }: LoginProps) {
    const [showPassword, setShowPassword] = useState(false);

    const { data, setData, post, processing, errors } = useForm({
        phone: '',
        password: '',
        remember: true,
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/login');
    };

    const fillDemoCredentials = () => {
        if (demoCredentials) {
            setData({
                ...data,
                phone: demoCredentials.phone,
                password: demoCredentials.password,
            });
        }
    };

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col justify-center items-center px-4 py-8 antialiased selection:bg-emerald-500 selection:text-white">
            <Head title="تسجيل الدخول | أكوادك" />

            {/* Background Glow Orbs */}
            <div className="fixed inset-0 overflow-hidden pointer-events-none -z-10">
                <div className="absolute -top-32 -left-32 w-80 h-80 bg-emerald-600/20 rounded-full blur-3xl" />
                <div className="absolute -bottom-32 -right-32 w-80 h-80 bg-teal-600/20 rounded-full blur-3xl" />
            </div>

            <div className="w-full max-w-md">
                {/* Brand Header */}
                <div className="text-center mb-6">
                    <div className="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-600 text-slate-950 shadow-xl shadow-emerald-500/25 mb-4">
                        <Sparkles className="w-8 h-8 stroke-[2.5]" />
                    </div>
                    <h1 className="text-3xl font-extrabold tracking-tight bg-gradient-to-r from-emerald-400 via-teal-300 to-cyan-400 bg-clip-text text-transparent">
                        أكوادك
                    </h1>
                    <p className="text-sm text-slate-400 mt-1 font-medium">
                        بوابة التاجر الذكية للبطاقات الرقمية والشحن الفوري
                    </p>
                </div>

                {/* Main Card */}
                <div className="bg-slate-900/85 backdrop-blur-xl border border-slate-800/80 rounded-3xl p-6 sm:p-8 shadow-2xl shadow-black/60">
                    <div className="flex items-center justify-between pb-4 mb-5 border-b border-slate-800">
                        <div className="flex items-center gap-2 text-emerald-400 text-sm font-semibold">
                            <ShieldCheck className="w-4 h-4" />
                            <span>دخول آمن للمتجر</span>
                        </div>
                        <span className="text-[11px] font-mono bg-emerald-950/70 text-emerald-400 px-2.5 py-1 rounded-full border border-emerald-800/60">
                            تجريبي • Pilot
                        </span>
                    </div>

                    {status && (
                        <div className="mb-5 p-3 rounded-xl bg-emerald-950/40 border border-emerald-700/50 text-emerald-300 text-xs text-center font-medium">
                            {status}
                        </div>
                    )}

                    {errors.phone && (
                        <div className="mb-5 p-3 rounded-xl bg-rose-950/50 border border-rose-800/60 text-rose-300 text-xs font-medium text-center">
                            {errors.phone}
                        </div>
                    )}

                    <form onSubmit={submit} className="space-y-4">
                        {/* Phone input */}
                        <div>
                            <label className="block text-xs font-semibold text-slate-300 mb-1.5" htmlFor="phone">
                                رقم هاتف التاجر
                            </label>
                            <div className="relative">
                                <div className="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-500">
                                    <Phone className="w-4 h-4" />
                                </div>
                                <input
                                    id="phone"
                                    type="tel"
                                    dir="ltr"
                                    placeholder="01000000000"
                                    value={data.phone}
                                    onChange={(e) => setData('phone', e.target.value)}
                                    className="w-full pl-3 pr-10 py-3 bg-slate-950/70 border border-slate-800 rounded-xl text-slate-100 placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500 transition text-sm font-mono text-right"
                                    required
                                    autoFocus
                                />
                            </div>
                        </div>

                        {/* Password input */}
                        <div>
                            <label className="block text-xs font-semibold text-slate-300 mb-1.5" htmlFor="password">
                                كلمة المرور
                            </label>
                            <div className="relative">
                                <div className="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-500">
                                    <Lock className="w-4 h-4" />
                                </div>
                                <input
                                    id="password"
                                    type={showPassword ? 'text' : 'password'}
                                    dir="ltr"
                                    placeholder="••••••••••••"
                                    value={data.password}
                                    onChange={(e) => setData('password', e.target.value)}
                                    className="w-full pl-10 pr-10 py-3 bg-slate-950/70 border border-slate-800 rounded-xl text-slate-100 placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-emerald-500/50 focus:border-emerald-500 transition text-sm font-mono text-right"
                                    required
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowPassword(!showPassword)}
                                    className="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-500 hover:text-slate-300 transition"
                                >
                                    {showPassword ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
                                </button>
                            </div>
                        </div>

                        {/* Remember me */}
                        <div className="flex items-center justify-between pt-1">
                            <label className="flex items-center gap-2 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    checked={data.remember}
                                    onChange={(e) => setData('remember', e.target.checked)}
                                    className="w-4 h-4 rounded bg-slate-950 border-slate-800 text-emerald-500 focus:ring-emerald-500/30 focus:ring-offset-0"
                                />
                                <span className="text-xs text-slate-400 font-medium">تذكر هذا الجهاز</span>
                            </label>
                            <span className="text-[11px] text-slate-500">جلسة مشفرة وآمنة</span>
                        </div>

                        {/* Submit button */}
                        <button
                            type="submit"
                            disabled={processing}
                            className="w-full mt-2 py-3.5 px-4 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 active:scale-[0.98] text-slate-950 font-bold rounded-xl transition duration-150 shadow-lg shadow-emerald-500/25 flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed text-sm"
                        >
                            {processing ? (
                                <span className="inline-block w-4 h-4 border-2 border-slate-950 border-t-transparent rounded-full animate-spin" />
                            ) : (
                                <>
                                    <span>تسجيل الدخول إلى المتجر</span>
                                    <ArrowLeft className="w-4 h-4" />
                                </>
                            )}
                        </button>
                    </form>

                    {/* Demo Credentials Autofill Helper */}
                    {demoCredentials && (
                        <div className="mt-6 pt-5 border-t border-slate-800/80">
                            <div className="bg-emerald-950/30 border border-emerald-800/40 rounded-2xl p-3.5 text-center">
                                <div className="text-xs font-bold text-emerald-300 mb-1 flex items-center justify-center gap-1.5">
                                    <span>⚡ حساب التاجر التجريبي الجاهز</span>
                                </div>
                                <p className="text-[11px] text-slate-400 mb-2.5">
                                    (متجر النور • رصيد 50,000 ج.م تجريبي)
                                </p>
                                <button
                                    type="button"
                                    onClick={fillDemoCredentials}
                                    className="w-full py-2 px-3 bg-emerald-900/40 hover:bg-emerald-800/50 text-emerald-300 border border-emerald-700/60 rounded-xl text-xs font-semibold transition"
                                >
                                    تعبئة بيانات حساب "متجر النور" تلقائيًا
                                </button>
                            </div>
                        </div>
                    )}
                </div>

                {/* Footer */}
                <div className="text-center mt-6 text-xs text-slate-500 font-medium">
                    منصة أكوادك للتوزيع الرقمي © 2026 • جميع الحقوق محفوظة
                </div>
            </div>
        </div>
    );
}
