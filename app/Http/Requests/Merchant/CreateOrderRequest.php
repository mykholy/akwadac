<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant;

use App\Domain\Catalog\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('merchant') !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $productId = $this->input('product_id');
        $product = $productId ? Product::find($productId) : null;
        $isDirectTopup = $product && $product->isDirectTopup();

        return [
            'product_id' => ['required', 'string', 'exists:products,id'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'player_id' => [
                $isDirectTopup ? 'required' : 'nullable',
                'string',
                'max:100',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'يرجى اختيار المنتج المطلوب شراؤه.',
            'product_id.exists' => 'المنتج المحدد غير موجود في الكتالوج.',
            'player_id.required' => 'يرجى إدخال معرف اللاعب أو رقم الحساب المطلوب للشحن المباشر.',
        ];
    }
}
