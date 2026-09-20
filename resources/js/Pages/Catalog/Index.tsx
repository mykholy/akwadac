import React, { useState } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { Search, ShoppingBag, CreditCard, History, Zap, CheckCircle2, XCircle, ArrowLeft, Gamepad2, Gift, Smartphone, Tv, Tag } from 'lucide-react';

interface ProductItem {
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
}

interface CatalogIndexProps extends PageProps {
    products: ProductItem[];
    categories: Array<{ id: string; name_ar: string; slug: string; icon?: string }>;
    brands: Array<{ id: string; name: string; slug: string }>;
    filters: {
        category?: string;
        brand?: string;
        type?: string;
        search?: string;
    };
}

export default function CatalogIndex({ products, categories, filters }: CatalogIndexProps) {
    const [searchTerm, setSearchTerm] = useState(filters.search || '');
    const [selectedCategory, setSelectedCategory] = useState(filters.category || '');
    const [selectedType, setSelectedType] = useState(filters.type || '');

    const applyFilters = (cat?: string, type?: string, search?: string) => {
        router.get(
            '/products',
            {
                category: cat !== undefined ? cat : selectedCategory,
                type: type !== undefined ? type : selectedType,
                search: search !== undefined ? search : searchTerm,
            },
            { preserveState: true, replace: true }
        );
    };

    const handleCategoryClick = (slug: string) => {
        const nextCat = selectedCategory === slug ? '' : slug;
        setSelectedCategory(nextCat);
        applyFilters(nextCat, undefined, undefined);
    };

    const handleTypeClick = (type: string) => {
        const nextType = selectedType === type ? '' : type;
        setSelectedType(nextType);
        applyFilters(undefined, nextType, undefined);
    };

    const handleSearchSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        applyFilters(undefined, undefined, searchTerm);
    };

    return (
        <div className="min-h-screen bg-slate-950 text-slate-100 flex flex-col antialiased pb-24 selection:bg-emerald-500 selection:text-white">
            <Head title="كتالوج البطاقات والشحن | أكوادك" />

            {/* Sticky Header */}
            <header className="sticky top-0 z-30 bg-slate-950/85 backdrop-blur-xl border-b border-slate-800/80 px-4 py-3">
                <div className="max-w-md mx-auto">
                    <div className="flex items-center justify-between mb-3">
                        <div className="flex items-center gap-2">
                            <div className="w-8 h-8 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center font-bold">
                                <ShoppingBag className="w-4 h-4" />
                            </div>
                            <h1 className="text-base font-bold text-white">كتالوج البطاقات الرقمية</h1>
                        </div>
                        <span className="text-xs text-slate-400 font-mono">
                            {products.length} منتج
                        </span>
                    </div>

                    {/* Search Input */}
                    <form onSubmit={handleSearchSubmit} className="relative">
                        <div className="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-500">
                            <Search className="w-4 h-4" />
                        </div>
                        <input
                            type="search"
                            placeholder="ابحث عن بطاقة، لعبة، أو رصيد..."
                            value={searchTerm}
                            onChange={(e) => setSearchTerm(e.target.value)}
                            className="w-full pl-3 pr-9 py-2.5 bg-slate-900 border border-slate-800 rounded-xl text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:border-emerald-500 transition"
                        />
                    </form>
                </div>
            </header>

            {/* Category Filter Pills (Horizontal Scrolling) */}
            <div className="max-w-md mx-auto w-full px-4 pt-3">
                <div className="flex gap-2 overflow-x-auto no-scrollbar pb-1">
                    <button
                        onClick={() => handleCategoryClick('')}
                        className={`px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition ${
                            selectedCategory === ''
                                ? 'bg-emerald-500 text-slate-950 shadow-md shadow-emerald-500/20'
                                : 'bg-slate-900 border border-slate-800 text-slate-400 hover:text-slate-200'
                        }`}
                    >
                        الكل
                    </button>
                    {categories.map((cat) => (
                        <button
                            key={cat.id}
                            onClick={() => handleCategoryClick(cat.slug)}
                            className={`px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition ${
                                selectedCategory === cat.slug
                                    ? 'bg-emerald-500 text-slate-950 shadow-md shadow-emerald-500/20'
                                    : 'bg-slate-900 border border-slate-800 text-slate-400 hover:text-slate-200'
                            }`}
                        >
                            {cat.name_ar}
                        </button>
                    ))}
                </div>

                {/* Product Type Filter Chips */}
                <div className="flex gap-2 mt-2">
                    <button
                        onClick={() => handleTypeClick('voucher')}
                        className={`text-[11px] px-2.5 py-1 rounded-lg border transition ${
                            selectedType === 'voucher'
                                ? 'bg-teal-950/70 border-teal-600 text-teal-300'
                                : 'bg-slate-900/40 border-slate-800/80 text-slate-400'
                        }`}
                    >
                        كود رقمي (قسيمة)
                    </button>
                    <button
                        onClick={() => handleTypeClick('direct_topup')}
                        className={`text-[11px] px-2.5 py-1 rounded-lg border transition ${
                            selectedType === 'direct_topup'
                                ? 'bg-cyan-950/70 border-cyan-600 text-cyan-300'
                                : 'bg-slate-900/40 border-slate-800/80 text-slate-400'
                        }`}
                    >
                        شحن مباشر (بالـ ID)
                    </button>
                </div>
            </div>

            {/* Products Grid */}
            <main className="max-w-md mx-auto w-full px-4 pt-4 flex-1">
                {products.length === 0 ? (
                    <div className="text-center py-16 bg-slate-900/40 rounded-3xl border border-slate-800 p-6">
                        <ShoppingBag className="w-12 h-12 text-slate-600 mx-auto mb-3" />
                        <h3 className="text-sm font-bold text-slate-300 mb-1">لا توجد بطاقات مطابقة</h3>
                        <p className="text-xs text-slate-500">جرب البحث بكلمة أخرى أو تغيير تصنيف المنتجات.</p>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 gap-3">
                        {products.map((product) => (
                            <Link
                                key={product.id}
                                href={`/products/${product.slug}`}
                                className="block group bg-slate-900/85 hover:bg-slate-900 border border-slate-800 hover:border-emerald-500/40 rounded-2xl p-4 transition shadow-lg shadow-black/30 active:scale-[0.99]"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div className="flex-1 min-w-0">
                                        <div className="flex items-center gap-2 mb-1.5 flex-wrap">
                                            <span className="text-[10px] font-semibold px-2 py-0.5 rounded-md bg-slate-800 text-slate-300">
                                                {product.category.name_ar}
                                            </span>
                                            <span className={`text-[10px] font-medium px-2 py-0.5 rounded-md ${
                                                product.is_direct_topup
                                                    ? 'bg-cyan-950/80 text-cyan-400 border border-cyan-800/60'
                                                    : 'bg-emerald-950/80 text-emerald-400 border border-emerald-800/60'
                                            }`}>
                                                {product.is_direct_topup ? 'شحن فوري مباشر' : 'كود رقمي'}
                                            </span>
                                        </div>

                                        <h3 className="text-sm font-bold text-white group-hover:text-emerald-300 transition truncate">
                                            {product.name_ar}
                                        </h3>

                                        {product.face_value && (
                                            <div className="text-[11px] text-slate-400 mt-0.5">
                                                القيمة الاسمية: <span className="font-mono text-slate-300 font-semibold">{product.face_value} ج.م</span>
                                            </div>
                                        )}
                                    </div>

                                    {/* Availability Tag */}
                                    <div className="text-right">
                                        {product.is_available ? (
                                            <span className="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-400">
                                                <CheckCircle2 className="w-3.5 h-3.5" />
                                                <span>متوفر</span>
                                            </span>
                                        ) : (
                                            <span className="inline-flex items-center gap-1 text-[11px] font-medium text-rose-400">
                                                <XCircle className="w-3.5 h-3.5" />
                                                <span>غير متوفر</span>
                                            </span>
                                        )}
                                    </div>
                                </div>

                                {/* Pricing Breakdown Footer */}
                                <div className="mt-3 pt-3 border-t border-slate-800/80 flex items-center justify-between">
                                    <div>
                                        <div className="text-[10px] text-slate-500 font-medium">سعر الشراء للتاجر</div>
                                        <div className="text-sm font-extrabold font-mono text-slate-100">
                                            {product.merchant_cost} <span className="text-[10px] font-sans text-slate-400">ج.م</span>
                                        </div>
                                    </div>

                                    {/* Prominent Profit Pill */}
                                    <div className="bg-emerald-950/80 border border-emerald-700/60 px-2.5 py-1 rounded-xl text-center">
                                        <div className="text-[9px] text-emerald-400 font-medium">ربحك المتوقع</div>
                                        <div className="text-xs font-bold font-mono text-emerald-300">
                                            +{product.expected_profit} ج.م
                                        </div>
                                    </div>

                                    <div className="text-left">
                                        <div className="text-[10px] text-slate-500 font-medium">سعر البيع المقترح</div>
                                        <div className="text-xs font-bold font-mono text-slate-300">
                                            {product.suggested_retail_price} ج.م
                                        </div>
                                    </div>
                                </div>
                            </Link>
                        ))}
                    </div>
                )}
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
                        className="flex flex-col items-center gap-1 text-emerald-400 py-1 px-3 rounded-xl"
                    >
                        <CreditCard className="w-5 h-5" />
                        <span className="text-[10px] font-bold">المنتجات</span>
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
