import React, { useEffect } from 'react';
import { Head, Link } from '@inertiajs/react';
import { ArrowRight, Printer } from 'lucide-react';

interface ReceiptProps {
    receipt: {
        store_name: string;
        merchant_phone: string;
        order_number: string;
        product_name: string;
        face_value?: string | null;
        amount: string;
        currency: string;
        created_at: string;
        is_demo: boolean;
        product_type: string;
        target_id?: string | null;
        voucher_code?: string | null;
        serial_number?: string | null;
    };
}

export default function Receipt({ receipt }: ReceiptProps) {
    useEffect(() => {
        // Auto trigger print when page opens directly
        const timer = setTimeout(() => {
            window.print();
        }, 500);
        return () => clearTimeout(timer);
    }, []);

    return (
        <div className="min-h-screen bg-slate-900 text-slate-100 flex flex-col items-center justify-center p-4 print:p-0 print:bg-white print:text-black">
            <Head title={`إيصال ${receipt.order_number} | أكوادك`} />

            {/* Navigation Bar (Hidden on print) */}
            <div className="max-w-[58mm] w-full mb-4 flex items-center justify-between no-print">
                <button
                    onClick={() => window.history.back()}
                    className="flex items-center gap-1 text-xs text-slate-400 hover:text-white transition"
                >
                    <ArrowRight className="w-4 h-4" />
                    <span>رجوع</span>
                </button>
                <button
                    onClick={() => window.print()}
                    className="flex items-center gap-1 text-xs font-bold bg-emerald-500 hover:bg-emerald-400 text-slate-950 px-3 py-1.5 rounded-lg shadow transition"
                >
                    <Printer className="w-3.5 h-3.5" />
                    <span>طباعة</span>
                </button>
            </div>

            {/* 58mm Thermal Receipt Container */}
            <div 
                className="w-full max-w-[58mm] bg-white text-slate-950 p-3 rounded-xl shadow-2xl font-mono text-[11px] leading-tight space-y-3 print:shadow-none print:rounded-none print:w-[58mm] print:p-0 print:m-0"
                style={{ direction: 'rtl' }}
            >
                {/* Header */}
                <div className="text-center pb-2 border-b border-dashed border-slate-400 space-y-0.5">
                    <div className="font-extrabold text-sm tracking-wider">منصة أكوادك</div>
                    <div className="text-[10px] text-slate-600">AKWADAK PLATFORM</div>
                    <div className="text-[10px] font-bold mt-1">{receipt.store_name}</div>
                    {receipt.merchant_phone && (
                        <div className="text-[9px] text-slate-600">هاتف: {receipt.merchant_phone}</div>
                    )}
                </div>

                {/* Demo Watermark */}
                {receipt.is_demo && (
                    <div className="bg-slate-100 border border-dashed border-slate-400 p-1 text-center font-bold text-[9px] text-slate-700">
                        *** بيئة تجريبية - غير صالح للاستخدام ***
                    </div>
                )}

                {/* Order Meta */}
                <div className="space-y-1 text-[10px] pb-2 border-b border-dashed border-slate-400">
                    <div className="flex justify-between">
                        <span>رقم الطلب:</span>
                        <span className="font-bold">{receipt.order_number}</span>
                    </div>
                    <div className="flex justify-between">
                        <span>التاريخ:</span>
                        <span>{receipt.created_at}</span>
                    </div>
                    <div className="flex justify-between">
                        <span>نوع العملية:</span>
                        <span>{receipt.product_type === 'voucher' ? 'كود بطاقة رقمية' : 'شحن مباشر'}</span>
                    </div>
                </div>

                {/* Items */}
                <div className="py-1 border-b border-dashed border-slate-400 space-y-1">
                    <div className="font-bold text-xs">{receipt.product_name}</div>
                    {receipt.face_value && (
                        <div className="text-[10px] text-slate-600">الفئة: {receipt.face_value}</div>
                    )}
                    <div className="flex justify-between font-bold pt-1">
                        <span>المبلغ:</span>
                        <span>{parseFloat(receipt.amount).toFixed(2)} {receipt.currency}</span>
                    </div>
                </div>

                {/* Voucher or Topup Code */}
                <div className="py-2 border-b border-dashed border-slate-400 text-center space-y-2">
                    {receipt.product_type === 'voucher' ? (
                        <div>
                            <div className="text-[9px] text-slate-600 mb-1">كود البطاقة الرقمية (PIN):</div>
                            <div className="bg-slate-100 p-2 rounded border border-slate-300 font-extrabold text-xs tracking-widest select-all">
                                {receipt.voucher_code || '••••-••••-••••'}
                            </div>
                            {receipt.serial_number && (
                                <div className="text-[9px] text-slate-500 mt-1">
                                    الرقم التسلسلي: {receipt.serial_number}
                                </div>
                            )}
                        </div>
                    ) : (
                        <div>
                            <div className="text-[9px] text-slate-600 mb-0.5">معرف اللاعب / الحساب:</div>
                            <div className="font-bold text-xs">{receipt.target_id || '-'}</div>
                            <div className="text-[9px] text-emerald-800 font-semibold mt-1">
                                ✓ تم إرسال الشحن مباشرة للحساب
                            </div>
                        </div>
                    )}
                </div>

                {/* Footer */}
                <div className="text-center pt-1 text-[9px] text-slate-500 space-y-0.5">
                    <div>شكرًا لتعاملكم معنا</div>
                    <div className="text-[8px]">support@akwadak.com</div>
                </div>
            </div>
        </div>
    );
}
