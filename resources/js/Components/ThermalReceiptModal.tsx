import React, { useRef } from 'react';
import { Printer, X, Sparkles, AlertCircle, ShieldAlert } from 'lucide-react';

interface ThermalReceiptProps {
    isOpen: boolean;
    onClose: () => void;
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
    onPrint?: () => void;
}

export default function ThermalReceiptModal({
    isOpen,
    onClose,
    receipt,
    onPrint
}: ThermalReceiptProps) {
    if (!isOpen) return null;

    const handlePrintClick = () => {
        if (onPrint) onPrint();
        window.print();
    };

    return (
        <div 
            className="fixed inset-0 z-50 bg-black/80 backdrop-blur-sm flex items-center justify-center p-4 overflow-y-auto"
            onClick={onClose}
        >
            <div 
                className="relative bg-slate-900 border border-slate-800 rounded-3xl max-w-sm w-full p-5 space-y-4 shadow-2xl text-slate-100"
                onClick={(e) => e.stopPropagation()}
            >
                {/* Header Actions */}
                <div className="flex items-center justify-between pb-3 border-b border-slate-800 no-print">
                    <div className="flex items-center gap-2 text-emerald-400 font-bold text-xs">
                        <Printer className="w-4 h-4" />
                        <span>معاينة إيصال حراري (58 مم)</span>
                    </div>
                    <button
                        onClick={onClose}
                        className="p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition"
                        aria-label="إغلاق"
                    >
                        <X className="w-4 h-4" />
                    </button>
                </div>

                {/* Printable 58mm Thermal Receipt Area */}
                <div 
                    id="thermal-receipt-container" 
                    className="bg-white text-slate-950 p-4 rounded-xl font-mono text-[11px] leading-tight shadow-inner space-y-3 print:p-0 print:m-0 print:shadow-none print:w-[58mm]"
                    style={{ direction: 'rtl' }}
                >
                    {/* Header */}
                    <div className="text-center pb-2 border-b border-dashed border-slate-400 space-y-1">
                        <div className="font-extrabold text-sm tracking-wider">منصة أكوادك</div>
                        <div className="text-[10px] text-slate-600">AKWADAK PLATFORM</div>
                        <div className="text-[10px] font-bold mt-1">{receipt.store_name}</div>
                        {receipt.merchant_phone && (
                            <div className="text-[9px] text-slate-600">هاتف: {receipt.merchant_phone}</div>
                        )}
                    </div>

                    {/* Demo Watermark Banner */}
                    {receipt.is_demo && (
                        <div className="bg-slate-100 border border-dashed border-slate-400 p-1 text-center font-bold text-[9px] text-slate-700">
                            *** بيئة تجريبية - غير صالح للاستخدام ***
                        </div>
                    )}

                    {/* Metadata */}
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

                    {/* Product Line Item */}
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

                    {/* Fulfillment Details (Voucher or Direct Topup) */}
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
                    <div className="text-center pt-1 text-[9px] text-slate-500 space-y-1">
                        <div>شكرًا لتعاملكم معنا</div>
                        <div className="text-[8px]">support@akwadak.com</div>
                    </div>
                </div>

                {/* Modal Actions */}
                <div className="pt-2 flex items-center gap-2 no-print">
                    <button
                        type="button"
                        onClick={onClose}
                        className="flex-1 py-2.5 px-3 rounded-xl border border-slate-800 text-xs font-bold text-slate-400 hover:bg-slate-800 transition"
                    >
                        إغلاق
                    </button>
                    <button
                        type="button"
                        onClick={handlePrintClick}
                        className="flex-2 py-2.5 px-4 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition flex items-center justify-center gap-1.5 shadow-lg shadow-emerald-500/20"
                    >
                        <Printer className="w-4 h-4" />
                        <span>طباعة الإيصال الآن</span>
                    </button>
                </div>
            </div>
        </div>
    );
}
