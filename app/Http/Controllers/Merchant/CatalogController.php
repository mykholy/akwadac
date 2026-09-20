<?php

declare(strict_types=1);

namespace App\Http\Controllers\Merchant;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Catalog\Models\Brand;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Pricing\Services\PricingCalculationService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function __construct(
        protected PricingCalculationService $pricingService
    ) {}

    public function index(Request $request): Response|JsonResponse
    {
        $merchant = $request->user('merchant')?->merchant;

        $categorySlug = $request->query('category');
        $brandSlug = $request->query('brand');
        $productType = $request->query('type');
        $search = $request->query('search');

        $query = Product::query()
            ->where('active', true)
            ->with(['category', 'brand']);

        if ($categorySlug) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($brandSlug) {
            $query->whereHas('brand', fn ($q) => $q->where('slug', $brandSlug));
        }

        if ($productType && in_array($productType, [ProductType::VOUCHER->value, ProductType::DIRECT_TOPUP->value], true)) {
            $query->where('product_type', $productType);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name_ar', 'ilike', "%{$search}%")
                    ->orWhere('name_en', 'ilike', "%{$search}%");
            });
        }

        $products = $query->orderBy('name_ar', 'asc')->get();

        $mappedProducts = $products->map(function (Product $product) use ($merchant) {
            $pricing = $this->pricingService->calculate($product, $merchant);

            return [
                'id' => $product->id,
                'name_ar' => $product->name_ar,
                'name_en' => $product->name_en,
                'slug' => $product->slug,
                'product_type' => $product->product_type->value,
                'is_voucher' => $product->isVoucher(),
                'is_direct_topup' => $product->isDirectTopup(),
                'category' => [
                    'id' => $product->category->id,
                    'name_ar' => $product->category->name_ar,
                    'slug' => $product->category->slug,
                ],
                'brand' => $product->brand ? [
                    'id' => $product->brand->id,
                    'name' => $product->brand->name,
                    'slug' => $product->brand->slug,
                ] : null,
                'face_value' => $product->face_value ? number_format((float) $product->face_value, 2, '.', '') : null,
                'image' => $product->image,
                'merchant_cost' => $pricing->merchantCost->toDecimal(2),
                'suggested_retail_price' => $pricing->suggestedRetailPrice->toDecimal(2),
                'expected_profit' => $pricing->expectedProfit->toDecimal(2),
                'currency' => $pricing->currency,
                'is_available' => $pricing->isAvailable,
                'metadata' => $product->metadata,
            ];
        });

        $categories = Category::query()->where('active', true)->orderBy('sort_order', 'asc')->get(['id', 'name_ar', 'slug', 'icon']);
        $brands = Brand::query()->where('active', true)->orderBy('name', 'asc')->get(['id', 'name', 'slug']);

        if ($request->wantsJson()) {
            return response()->json([
                'products' => $mappedProducts,
                'categories' => $categories,
                'brands' => $brands,
            ]);
        }

        return Inertia::render('Catalog/Index', [
            'products' => $mappedProducts,
            'categories' => $categories,
            'brands' => $brands,
            'filters' => [
                'category' => $categorySlug,
                'brand' => $brandSlug,
                'type' => $productType,
                'search' => $search,
            ],
        ]);
    }

    public function show(Request $request, Product $product): Response|JsonResponse
    {
        $merchant = $request->user('merchant')?->merchant;
        $pricing = $this->pricingService->calculate($product, $merchant);

        $payload = [
            'id' => $product->id,
            'name_ar' => $product->name_ar,
            'name_en' => $product->name_en,
            'slug' => $product->slug,
            'product_type' => $product->product_type->value,
            'is_voucher' => $product->isVoucher(),
            'is_direct_topup' => $product->isDirectTopup(),
            'category' => [
                'id' => $product->category->id,
                'name_ar' => $product->category->name_ar,
                'slug' => $product->category->slug,
            ],
            'brand' => $product->brand ? [
                'id' => $product->brand->id,
                'name' => $product->brand->name,
                'slug' => $product->brand->slug,
            ] : null,
            'face_value' => $product->face_value ? number_format((float) $product->face_value, 2, '.', '') : null,
            'image' => $product->image,
            'merchant_cost' => $pricing->merchantCost->toDecimal(2),
            'suggested_retail_price' => $pricing->suggestedRetailPrice->toDecimal(2),
            'expected_profit' => $pricing->expectedProfit->toDecimal(2),
            'currency' => $pricing->currency,
            'is_available' => $pricing->isAvailable,
            'metadata' => $product->metadata,
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Catalog/Show', [
            'product' => $payload,
        ]);
    }
}
