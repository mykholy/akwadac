import React, { useEffect, useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import {
    ArrowRight,
    CheckCircle2,
    Clock,
    AlertCircle,
    RefreshCw,
    Printer,
    Copy,
    Check,
    Lock,
    Eye,
    ShieldCheck,
    Zap,
    Send,
    EyeOff,
    KeyRound,
    X,
    Loader2
} from 'lucide-react';
import BottomNavigation from '@/Components/BottomNavigation';
import ThermalReceiptModal from '@/Components/ThermalReceiptModal';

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
    is_demo?: boolean;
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
    auth?: {
        merchant?: {
            name: string;
            phone: string;
            is_demo: boolean;
        };
    };
}

export default function OrderShow({ order, flash, auth }: OrderShowProps) {
    const [copied, setCopied] = useState(false);
    const [unmaskedCode, setUnmaskedCode] = useState<string | null>(null);
    const [unmaskedSerial, setUnmaskedSerial] = useState<string | null>(null);
    const [isRevealing, setIsRevealing] = useState(false);
    const [showPasswordModal, setShowPasswordModal] = useState(false);
    const [passwordInput, setPasswordInput] = useState('');
    const [passwordError, setPasswordError] = useState<string | null>(null);
    const [showThermalModal, setShowThermalModal] = useState(false);

    const isSuccess = order.status === 'SUCCESS';
    const isProcessing = ['BALANCE_RESERVED', 'ROUTING', 'PROCESSING', 'PENDING'].includes(order.status);
    const isFailed = order.status === 'FAILED';
    const isRefunded = order.status === 'REFUNDED';
    const isUnknown = order.status === 'UNKNOWN';

    // Auto-poll order status while processing
    useEffect(() => {
        if (!isProcessing) return;

        const interval = setInterval(() => {
            router.reload({ only: ['order'] });
        }, 2000);

        return () => clearInterval(interval);
    }, [isProcessing]);

    const formatDate = (iso: string) => {
        try {
            const date = new Date(iso);
            return new Intl.DateTimeFormat('ar-EG', {
                dateStyle: 'short',
                timeStyle: 'medium',
            }).format(date);
        } catch {
            return iso;
        }
    };

    const handleFirstReveal = async () => {
        setIsRevealing(true);
        try {
            const res = await fetch(`/orders/${order.id}/voucher/reveal`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
                },
                body: JSON.stringify({}),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                setUnmaskedCode(data.code);
                setUnmaskedSerial(data.serial);
            }
        } catch (e) {
            console.error('Failed to reveal voucher', e);
        } finally {
            setIsRevealing(false);
        }
    };

    const handlePasswordReReveal = async (e: React.FormEvent) => {
        e.preventDefault();
        setPasswordError(null);
        setIsRevealing(true);

        try {
            const res = await fetch(`/orders/${order.id}/voucher/reveal`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
                },
                body: JSON.stringify({ password: passwordInput }),
            });

            const data = await res.json();
            if (res.ok && data.success) {
                setUnmaskedCode(data.code);
                setUnmaskedSerial(data.serial);
                setShowPasswordModal(false);
                setPasswordInput('');
            } else {
                setPasswordError(data.message || 'كلمة المرور غير صحيحة.');
            }
        } catch (e) {
            setPasswordError('حدث خطأ أثناء الاتصال بالخادم.');
        } finally {
            setIsRevealing(false);
        }
    };

    const handleCopy = (text: string) => {
        navigator.clipboard.writeText(text);
        setCopied(true);
        setTimeout(() => setCopied(false), 2000);

        // Audit copy action
        fetch(`/orders/${order.id}/voucher/audit`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
            },
            body: JSON.stringify({ action: 'copy' }),
        }).catch(() => {});
    };

    const handlePrintClick = () => {
        setShowThermalModal(true);

        // Audit print action
        fetch(`/orders/${order.id}/voucher/audit`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '',
            },
            body: JSON.stringify({ action: 'print' }),
        }).catch(() => {});
    };

    const maskPlayerId = (id: string) => {
        if (!id || id.length <= 4) return id;
        const visible = id.slice(0, 3);
        return `${visible}${'•'.repeat(Math.max(4, id.length - 3))}`;
    };

    const displayCode = unmaskedCode || (order.voucher?.is_revealed ? (order.voucher?.masked_code ?? '••••-••••-••••') : null);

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
                <div className={`rounded-3xl p-6 border shadow-xl shadow-black/40 text-center relative overflow-hidden ${
                    isSuccess
                        ? 'bg-gradient-to-b from-emerald-950/70 to-slate-900 border-emerald-800/50'
                        : isProcessing
                        ? 'bg-gradient-to-b from-amber-950/70 to-slate-900 border-amber-800/50'
                        : isUnknown
                        ? 'bg-gradient-to-b from-purple-950/70 to-slate-900 border-purple-800/50'
                        : isRefunded
                        ? 'bg-gradient-to-b from-cyan-950/70 to-slate-900 border-cyan-800/50'
                        : 'bg-gradient-to-b from-rose-950/70 to-slate-900 border-rose-800/50'
                }`}>
                    <div className="w-14 h-14 rounded-2xl mx-auto flex items-center justify-center mb-3 shadow-lg">
                        {isSuccess && (
                            <div className="w-14 h-14 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                                <CheckCircle2 className="w-8 h-8" />
                            </div>
                        )}
                        {isProcessing && (
                            <div className="w-14 h-14 rounded-2xl bg-amber-500/20 text-amber-400 flex items-center justify-center">
                                <RefreshCw className="w-8 h-8 animate-spin" />
                            </div>
                        )}
                        {isUnknown && (
                            <div className="w-14 h-14 rounded-2xl bg-purple-500/20 text-purple-400 flex items-center justify-center">
                                <Clock className="w-8 h-8 animate-pulse" />
                            </div>
                        )}
                        {isRefunded && (
                            <div className="w-14 h-14 rounded-2xl bg-cyan-500/20 text-cyan-400 flex items-center justify-center">
                                <RefreshCw className="w-8 h-8" />
                            </div>
                        )}
                        {isFailed && (
                            <div className="w-14 h-14 rounded-2xl bg-rose-500/20 text-rose-400 flex items-center justify-center">
                                <AlertCircle className="w-8 h-8" />
                            </div>
                        )}
                    </div>

                    <h1 className="text-lg font-bold text-white mb-1">
                        {order.status_label}
                    </h1>

                    <div className="text-xs font-mono text-slate-400">
                        رقم العملية: {order.order_number}
                    </div>

                    {isProcessing && (
                        <div className="mt-4 p-3 rounded-xl bg-amber-950/40 border border-amber-800/40 text-xs text-amber-300">
                            جاري تنفيذ العملية ومطابقتها. لا تقم بإعادة إرسال الطلب.
                        </div>
                    )}

                    {isUnknown && (
                        <div className="mt-4 p-3 rounded-xl bg-purple-950/40 border border-purple-800/40 text-xs text-purple-300">
                            العملية قيد التحقق والمطابقة مع المورد لمنع الازدواج. سيتم التحديث تلقائياً دون خصم إضافي.
                        </div>
                    )}

                    {isRefunded && (
                        <div className="mt-4 p-3 rounded-xl bg-cyan-950/40 border border-cyan-800/40 text-xs text-cyan-300">
                            تم رد الرصيد المحجوز بالكامل إلى محفظتك لعدم اكتمال العملية.
                        </div>
                    )}
                </div>

                {/* Fulfillment Result Section (Success only) */}
                {isSuccess && (
                    <div className="rounded-3xl bg-slate-900/90 border border-slate-800 p-5 shadow-xl shadow-black/30 space-y-4">
                        <div className="flex items-center justify-between pb-2 border-b border-slate-800">
                            <span className="text-xs font-bold text-emerald-400 flex items-center gap-1.5">
                                <Zap className="w-4 h-4 fill-emerald-400" />
                                <span>بيانات التسليم</span>
                            </span>
                            <span className="text-[11px] font-mono text-slate-500">
                                اكتمال: {order.completed_at ? formatDate(order.completed_at) : 'الآن'}
                            </span>
                        </div>

                        {order.product_type === 'voucher' ? (
                            <div className="space-y-3">
                                <div className="p-4 rounded-2xl bg-slate-950 border border-slate-800">
                                    <div className="flex items-center justify-between mb-2">
                                        <div className="text-[11px] text-slate-400 font-medium">كود القسيمة الرقمية (PIN):</div>
                                        {order.voucher?.is_revealed && !unmaskedCode && (
                                            <span className="text-[10px] text-amber-400/90 font-medium bg-amber-950/60 px-2 py-0.5 rounded border border-amber-800/50">
                                                كود مشفّر (تم كشفه مسبقاً)
                                            </span>
                                        )}
                                    </div>

                                    <div className="flex items-center justify-between gap-2">
                                        <div className="text-base font-mono font-extrabold text-white tracking-widest select-all" dir="ltr">
                                            {displayCode || '••••-••••-••••'}
                                        </div>

                                        <div className="flex items-center gap-1.5">
                                            {/* Action buttons based on reveal status */}
                                            {!order.voucher?.is_revealed && !unmaskedCode ? (
                                                <button
                                                    type="button"
                                                    onClick={handleFirstReveal}
                                                    disabled={isRevealing}
                                                    className="px-3 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-xs flex items-center gap-1 shadow transition"
                                                >
                                                    {isRevealing ? <Loader2 className="w-3.5 h-3.5 animate-spin" /> : <Eye className="w-3.5 h-3.5" />}
                                                    <span>كشف الكود الآن</span>
                                                </button>
                                            ) : order.voucher?.is_revealed && !unmaskedCode ? (
                                                <button
                                                    type="button"
                                                    onClick={() => setShowPasswordModal(true)}
                                                    className="px-3 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-emerald-400 font-bold text-xs flex items-center gap-1 border border-slate-700 transition"
                                                >
                                                    <KeyRound className="w-3.5 h-3.5" />
                                                    <span>إعادة الكشف</span>
                                                </button>
                                            ) : (
                                                <button
                                                    type="button"
                                                    onClick={() => handleCopy(unmaskedCode || '')}
                                                    className="p-2 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white hover:bg-slate-800 transition min-w-[40px] min-h-[40px] flex items-center justify-center"
                                                    title="نسخ الكود"
                                                >
                                                    {copied ? <Check className="w-4 h-4 text-emerald-400" /> : <Copy className="w-4 h-4" />}
                                                </button>
                                            )}
                                        </div>
                                    </div>

                                    {unmaskedSerial && (
                                        <div className="text-[10px] text-slate-500 font-mono mt-2 pt-2 border-t border-slate-900">
                                            الرقم التسلسلي: {unmaskedSerial}
                                        </div>
                                    )}
                                </div>

                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        onClick={handlePrintClick}
                                        className="flex-1 py-3 px-4 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition flex items-center justify-center gap-2 min-h-[44px]"
                                    >
                                        <Printer className="w-4 h-4 text-slate-400" />
                                        <span>طباعة الإيصال (58mm)</span>
                                    </button>
                                </div>
                            </div>
                        ) : (
                            <div className="space-y-3">
                                <div className="p-4 rounded-2xl bg-cyan-950/30 border border-cyan-800/40 text-center space-y-1">
                                    <div className="text-xs text-cyan-300 font-semibold">تم شحن الحساب بنجاح</div>
                                    <div className="text-base font-mono font-extrabold text-white">
                                        {maskPlayerId(order.input_payload?.player_id || '')}
                                    </div>
                                    <div className="text-[11px] text-slate-400">
                                        تم تأكيد إضافة الرصيد إلى حساب العميل مباشرة.
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    onClick={handlePrintClick}
                                    className="w-full py-3 px-4 rounded-2xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition flex items-center justify-center gap-2 min-h-[44px]"
                                >
                                    <Printer className="w-4 h-4 text-slate-400" />
                                    <span>طباعة إشعار الشحن (58mm)</span>
                                </button>
                            </div>
                        )}
                    </div>
                )}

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

            {/* Re-reveal Password Modal */}
            {showPasswordModal && (
                <div 
                    className="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4"
                    onClick={() => setShowPasswordModal(false)}
                >
                    <div 
                        className="bg-slate-900 border border-slate-800 rounded-3xl max-w-sm w-full p-5 space-y-4 shadow-2xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="flex items-center justify-between pb-3 border-b border-slate-800">
                            <div className="flex items-center gap-2 text-white font-bold text-sm">
                                <Lock className="w-4 h-4 text-emerald-400" />
                                <span>تأكيد إعادة كشف الكود</span>
                            </div>
                            <button
                                onClick={() => setShowPasswordModal(false)}
                                className="p-1 rounded-lg text-slate-400 hover:text-white"
                            >
                                <X className="w-4 h-4" />
                            </button>
                        </div>

                        <p className="text-xs text-slate-400 leading-relaxed">
                            تم كشف هذا الكود مسبقاً. لأسباب أمنية وحماية لرصيد متجرك، يرجى إدخال كلمة مرور حسابك لإعادة كشف الكود.
                        </p>

                        <form onSubmit={handlePasswordReReveal} className="space-y-3">
                            <div>
                                <label className="block text-xs font-medium text-slate-300 mb-1">
                                    كلمة المرور
                                </label>
                                <input
                                    type="password"
                                    value={passwordInput}
                                    onChange={(e) => setPasswordInput(e.target.value)}
                                    placeholder="••••••••"
                                    className="w-full px-3.5 py-2.5 rounded-xl bg-slate-950 border border-slate-800 text-white text-sm focus:border-emerald-500 focus:outline-none"
                                    required
                                    autoFocus
                                />
                                {passwordError && (
                                    <div className="text-[11px] text-rose-400 mt-1 font-medium">
                                        {passwordError}
                                    </div>
                                )}
                            </div>

                            <div className="flex items-center gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setShowPasswordModal(false)}
                                    className="flex-1 py-2.5 rounded-xl border border-slate-800 text-xs font-bold text-slate-400 hover:bg-slate-800 transition"
                                >
                                    إلغاء
                                </button>
                                <button
                                    type="submit"
                                    disabled={isRevealing || !passwordInput}
                                    className="flex-1 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition flex items-center justify-center gap-1 shadow disabled:opacity-50"
                                >
                                    {isRevealing ? <Loader2 className="w-3.5 h-3.5 animate-spin" /> : <Eye className="w-3.5 h-3.5" />}
                                    <span>كشف الكود</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            )}

            {/* Thermal 58mm Receipt Modal */}
            <ThermalReceiptModal
                isOpen={showThermalModal}
                onClose={() => setShowThermalModal(false)}
                receipt={{
                    store_name: auth?.merchant?.name || 'متجر أكوادك',
                    merchant_phone: auth?.merchant?.phone || '',
                    order_number: order.order_number,
                    product_name: order.product.name_ar,
                    face_value: order.product.face_value,
                    amount: order.merchant_cost,
                    currency: order.currency,
                    created_at: formatDate(order.created_at),
                    is_demo: order.is_demo ?? true,
                    product_type: order.product_type,
                    target_id: order.input_payload?.player_id,
                    voucher_code: displayCode,
                    serial_number: unmaskedSerial,
                }}
            />

            {/* Mobile Bottom Navigation */}
            <BottomNavigation activeTab="orders" />
        </div>
    );
}
