import React, { useState } from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import {
    ArrowRight,
    CheckCircle2,
    XCircle,
    User,
    Zap,
    Sparkles,
    Wallet as WalletIcon,
    AlertTriangle,
    X,
    Check,
    Loader2
} from 'lucide-react';
import BottomNavigation from '@/Components/BottomNavigation';

interface ProductDetail {
    id: string;
    name_ar: string;
    name_en?: string;
    slug: string;
    product_type: 'voucher' | 'direct_topup';
    is_voucher: boolean;
    is_direct_topup: boolean;
    category: {
        id: string;
        name_ar: string;
        slug: string;
    };
    brand?: {
        id: string;
        name: string;
        slug: string;
    } | null;
    face_value?: string | null;
    image?: string | null;
    merchant_cost: string;
    suggested_retail_price: string;
    expected_profit: string;
    currency: string;
    is_available: boolean;
    metadata?: Record<string, any> | null;
}

interface SharedAuthProps {
    user: { id: string; name: string; phone: string } | null;
    merchant: { id: string; name: string; is_demo: boolean } | null;
    wallet: {
        available_balance: string;
        reserved_balance: string;
        currency: string;
    } | null;
}

interface CatalogShowProps extends PageProps {
    product: ProductDetail;
    auth: SharedAuthProps;
}

export default function CatalogShow({ product, auth }: CatalogShowProps) {
    const [playerId, setPlayerId] = useState('');
    const [error, setError] = useState('');
    const [showConfirmModal, setShowConfirmModal] = useState(false);
    const [isSubmitting, setIsSubmitting] = useState(false);

    const availableBalance = parseFloat(auth?.wallet?.available_balance ?? '0');
    const merchantCost = parseFloat(product.merchant_cost);
    const balanceAfterPurchase = availableBalance - merchantCost;
    const hasSufficientBalance = balanceAfterPurchase >= 0;

    const playerIdLabel = product.metadata?.player_id_label || 'معرف اللاعب أو رقم الحساب';

    const handleOpenCheckout = () => {
        if (product.is_direct_topup && !playerId.trim()) {
            setError('يرجى إدخال معرف اللاعب أولاً قبل المتابعة');
            return;
        }
        setError('');
        setShowConfirmModal(true);
    };

    const handleConfirmPurchase = () => {
        if (isSubmitting) return;

        setIsSubmitting(true);
        const idempotencyKey = typeof crypto !== 'undefined' && crypto.randomUUID
            ? crypto.randomUUID()
            : `idem_${Date.now()}_${Math.random().toString(36).substring(2, 9)}`;

        router.post('/orders', {
            product_id: product.id,
            player_id: playerId,
            idempotency_key: idempotencyKey,
        }, {
            onFinish: () => setIsSubmitting(false),
        });
    };

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col antialiased pb-28 selection:bg-emerald-500 selection:text-white">
            <Head title={`${product.name_ar} | تفاصيل المنتج`} />

            {/* Top Navigation */}
            <header className="sticky top-0 z-30 bg-slate-950/85 backdrop-blur-xl border-b border-slate-800 px-4 py-3">
                <div className="max-w-md mx-auto flex items-center justify-between">
                    <Link
                        href="/products"
                        className="flex items-center gap-1.5 text-xs text-slate-400 hover:text-emerald-400 transition"
                    >
                        <ArrowRight className="w-4 h-4" />
                        <span>العودة للكتالوج</span>
                    </Link>
                    <span className="text-xs font-semibold text-slate-300">
                        تفاصيل المنتج
                    </span>
                </div>
            </header>

            {/* Product Details Container (390px baseline) */}
            <main className="max-w-md mx-auto w-full px-4 pt-5 space-y-4 flex-1">
                {/* Hero Product Card */}
                <div className="relative overflow-hidden rounded-3xl bg-slate-900/90 border border-slate-800 p-6 shadow-xl shadow-black/40">
                    <div className="flex items-center justify-between mb-3">
                        <span className="text-xs font-semibold px-2.5 py-1 rounded-lg bg-slate-800 text-slate-300">
                            {product.category.name_ar}
                        </span>
                        <span className={`text-xs font-medium px-2.5 py-1 rounded-lg ${
                            product.is_direct_topup
                                ? 'bg-cyan-950 text-cyan-300 border border-cyan-800'
                                : 'bg-emerald-950 text-emerald-300 border border-emerald-800'
                        }`}>
                            {product.is_direct_topup ? 'شحن مباشر فوري' : 'كود رقمي فوري'}
                        </span>
                    </div>

                    <h1 className="text-xl font-extrabold text-white leading-snug mb-2">
                        {product.name_ar}
                    </h1>

                    {product.brand && (
                        <div className="text-xs text-slate-400 font-medium mb-3">
                            العلامة التجارية: <span className="text-slate-200 font-semibold">{product.brand.name}</span>
                        </div>
                    )}

                    <div className="flex items-center justify-between pt-3 border-t border-slate-800">
                        <div className="flex items-center gap-1.5">
                            {product.is_available ? (
                                <span className="inline-flex items-center gap-1 text-xs font-semibold text-emerald-400">
                                    <CheckCircle2 className="w-4 h-4" />
                                    <span>جاهز للتنفيذ الفوري</span>
                                </span>
                            ) : (
                                <span className="inline-flex items-center gap-1 text-xs font-semibold text-rose-400">
                                    <XCircle className="w-4 h-4" />
                                    <span>غير متوفر بالمخزون حالياً</span>
                                </span>
                            )}
                        </div>

                        {product.face_value && (
                            <span className="text-xs font-mono font-bold bg-slate-950 px-2.5 py-1 rounded-lg border border-slate-800 text-slate-300">
                                القيمة: {product.face_value} ج.م
                            </span>
                        )}
                    </div>
                </div>

                {/* Pricing & Profit Transparency Box */}
                <div className="rounded-3xl bg-gradient-to-br from-emerald-950/60 via-slate-900 to-slate-900 border border-emerald-800/60 p-5 shadow-xl shadow-black/40">
                    <div className="text-xs font-bold text-emerald-400 mb-3 flex items-center gap-1.5">
                        <Sparkles className="w-4 h-4" />
                        <span>تفاصيل التكلفة والأرباح</span>
                    </div>

                    <div className="space-y-2.5">
                        <div className="flex items-center justify-between text-xs pb-2 border-b border-slate-800/80">
                            <span className="text-slate-400">تكلفة الشراء من رصيدك:</span>
                            <span className="font-extrabold font-mono text-base text-white">
                                {product.merchant_cost} <span className="text-xs font-sans text-slate-400 font-normal">ج.م</span>
                            </span>
                        </div>

                        <div className="flex items-center justify-between text-xs pb-2 border-b border-slate-800/80">
                            <span className="text-slate-400">سعر البيع المقترح للعميل:</span>
                            <span className="font-bold font-mono text-slate-200">
                                {product.suggested_retail_price} ج.م
                            </span>
                        </div>

                        <div className="flex items-center justify-between text-xs pt-1">
                            <span className="text-emerald-300 font-bold">صافي ربحك في هذه العملية:</span>
                            <span className="font-extrabold font-mono text-sm text-emerald-400 bg-emerald-950 px-2 py-0.5 rounded-lg border border-emerald-800">
                                +{product.expected_profit} ج.م
                            </span>
                        </div>
                    </div>
                </div>

                {/* Direct Top-up Input Field */}
                {product.is_direct_topup && (
                    <div className="rounded-3xl bg-slate-900 border border-slate-800 p-5 shadow-xl shadow-black/40">
                        <label className="block text-xs font-bold text-slate-200 mb-1.5" htmlFor="playerId">
                            {playerIdLabel}
                        </label>
                        <div className="relative">
                            <div className="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-500">
                                <User className="w-4 h-4" />
                            </div>
                            <input
                                id="playerId"
                                type="text"
                                dir="ltr"
                                placeholder="مثال: 5123984729"
                                value={playerId}
                                onChange={(e) => {
                                    setPlayerId(e.target.value);
                                    setError('');
                                }}
                                className="w-full pl-3 pr-10 py-3 bg-slate-950 border border-slate-800 rounded-xl text-slate-100 placeholder:text-slate-600 focus:outline-none focus:ring-2 focus:ring-cyan-500/40 focus:border-cyan-500 transition text-sm font-mono text-right"
                                required
                            />
                        </div>
                        {error && (
                            <div className="text-xs text-rose-400 mt-2 font-medium">
                                {error}
                            </div>
                        )}
                        <p className="text-[11px] text-slate-500 mt-2">
                            يرجى التأكد من صحة المعرف، حيث يتم الشحن فورياً لحساب اللاعب.
                        </p>
                    </div>
                )}
            </main>

            {/* Fixed Bottom Purchase Bar */}
            <div className="fixed bottom-0 inset-x-0 z-40 bg-slate-950/90 backdrop-blur-xl border-t border-slate-800 max-w-md mx-auto p-4">
                {product.is_available ? (
                    <button
                        type="button"
                        id="buy-button"
                        onClick={handleOpenCheckout}
                        className="w-full py-3.5 px-4 bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 active:scale-[0.98] text-slate-950 font-bold rounded-2xl transition duration-150 shadow-lg shadow-emerald-500/25 flex items-center justify-center gap-2 text-sm cursor-pointer"
                    >
                        <Zap className="w-4 h-4 fill-slate-950" />
                        <span>تأكيد الشراء الفوري ({product.merchant_cost} ج.م)</span>
                    </button>
                ) : (
                    <button
                        type="button"
                        disabled
                        className="w-full py-3.5 px-4 bg-slate-900 border border-slate-800 text-slate-500 font-bold rounded-2xl cursor-not-allowed text-sm text-center"
                    >
                        المنتج غير متوفر حالياً
                    </button>
                )}
            </div>

            {/* Interactive Checkout Drawer / Modal */}
            {showConfirmModal && (
                <div className="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/70 backdrop-blur-sm p-4 animate-in fade-in duration-200">
                    <div className="w-full max-w-md bg-slate-900 border border-slate-800 rounded-3xl p-5 shadow-2xl space-y-4 animate-in slide-in-from-bottom duration-300">
                        <div className="flex items-center justify-between pb-3 border-b border-slate-800">
                            <div className="flex items-center gap-2 text-sm font-bold text-white">
                                <WalletIcon className="w-4 h-4 text-emerald-400" />
                                <span>مراجعة وتأكيد الطلب</span>
                            </div>
                            <button
                                type="button"
                                onClick={() => setShowConfirmModal(false)}
                                disabled={isSubmitting}
                                className="p-1.5 text-slate-400 hover:text-white rounded-lg transition"
                            >
                                <X className="w-5 h-5" />
                            </button>
                        </div>

                        {/* Order breakdown */}
                        <div className="space-y-2.5 text-xs">
                            <div className="flex items-center justify-between pb-2 border-b border-slate-800/60">
                                <span className="text-slate-400">المنتج المطلوب:</span>
                                <span className="font-bold text-white text-right">{product.name_ar}</span>
                            </div>

                            {product.is_direct_topup && playerId && (
                                <div className="flex items-center justify-between pb-2 border-b border-slate-800/60">
                                    <span className="text-slate-400">معرف اللاعب:</span>
                                    <span className="font-mono font-bold text-cyan-400">{playerId}</span>
                                </div>
                            )}

                            <div className="flex items-center justify-between pb-2 border-b border-slate-800/60">
                                <span className="text-slate-400">رصيدك المتاح حالياً:</span>
                                <span className="font-mono font-bold text-slate-200">{availableBalance.toFixed(2)} ج.م</span>
                            </div>

                            <div className="flex items-center justify-between pb-2 border-b border-slate-800/60">
                                <span className="text-slate-400">المبلغ المطلوب خصمه:</span>
                                <span className="font-mono font-extrabold text-rose-400">-{merchantCost.toFixed(2)} ج.م</span>
                            </div>

                            <div className="flex items-center justify-between pt-1 font-bold">
                                <span className="text-slate-300">الرصيد المتبقي بعد العملية:</span>
                                <span className={`font-mono text-sm ${hasSufficientBalance ? 'text-emerald-400' : 'text-rose-400'}`}>
                                    {balanceAfterPurchase.toFixed(2)} ج.م
                                </span>
                            </div>
                        </div>

                        {/* Insufficient balance warning */}
                        {!hasSufficientBalance && (
                            <div className="p-3 rounded-2xl bg-rose-950/40 border border-rose-800/50 flex items-start gap-2 text-rose-300 text-xs">
                                <AlertTriangle className="w-4 h-4 text-rose-400 shrink-0 mt-0.5" />
                                <div>
                                    <div className="font-bold">رصيد المحفظة غير كافٍ</div>
                                    <p className="text-[11px] text-rose-300/80 mt-0.5">
                                        يرجى شحن محفظتك لإتمام هذه العملية.
                                    </p>
                                    <Link
                                        href="/wallet"
                                        className="inline-block mt-2 font-bold underline text-emerald-400 hover:text-emerald-300"
                                    >
                                        انتقل إلى المحفظة لشحن الرصيد التجريبي &larr;
                                    </Link>
                                </div>
                            </div>
                        )}

                        {/* Actions */}
                        <div className="pt-2 flex items-center gap-2">
                            <button
                                type="button"
                                onClick={() => setShowConfirmModal(false)}
                                disabled={isSubmitting}
                                className="flex-1 py-3 px-4 rounded-xl border border-slate-800 text-xs font-bold text-slate-300 hover:bg-slate-800 transition"
                            >
                                إلغاء
                            </button>

                            <button
                                type="button"
                                id="confirm-order-button"
                                onClick={handleConfirmPurchase}
                                disabled={!hasSufficientBalance || isSubmitting}
                                className={`flex-2 py-3 px-4 rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition shadow-lg ${
                                    hasSufficientBalance && !isSubmitting
                                        ? 'bg-emerald-500 hover:bg-emerald-400 text-slate-950 shadow-emerald-500/20 cursor-pointer'
                                        : 'bg-slate-800 text-slate-500 cursor-not-allowed shadow-none'
                                }`}
                            >
                                {isSubmitting ? (
                                    <>
                                        <Loader2 className="w-4 h-4 animate-spin" />
                                        <span>جارٍ إرسال الطلب...</span>
                                    </>
                                ) : (
                                    <>
                                        <Check className="w-4 h-4" />
                                        <span>تأكيد الخصم والشراء</span>
                                    </>
                                )}
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
