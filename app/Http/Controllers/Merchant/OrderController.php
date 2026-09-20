<?php

declare(strict_types=1);

namespace App\Http\Controllers\Merchant;

use App\Domain\Catalog\Models\Product;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Services\OrderCreationService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\CreateOrderRequest;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(
        protected OrderCreationService $orderCreationService
    ) {}

    public function index(Request $request): Response|JsonResponse
    {
        $merchant = $request->user('merchant')->merchant;
        $statusFilter = $request->query('status');
        $search = $request->query('search');

        $query = Order::query()
            ->where('merchant_id', $merchant->id)
            ->with(['product', 'product.brand', 'voucherCode'])
            ->orderBy('created_at', 'desc');

        if ($statusFilter && in_array($statusFilter, array_column(OrderStatus::cases(), 'value'), true)) {
            $query->where('status', $statusFilter);
        }

        if ($search) {
            $query->where('order_number', 'ilike', "%{$search}%");
        }

        $orders = $query->paginate(15)->withQueryString();

        $mappedOrders = $orders->through(function (Order $order) {
            return [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'product_type' => $order->product_type->value,
                'merchant_cost' => $order->merchant_cost,
                'currency' => $order->currency,
                'product' => [
                    'id' => $order->product->id,
                    'name_ar' => $order->product->name_ar,
                    'face_value' => $order->product->face_value,
                ],
                'has_voucher' => $order->voucherCode !== null,
                'is_voucher_revealed' => $order->voucherCode?->isRevealed() ?? false,
                'created_at' => $order->created_at->toIso8601String(),
                'completed_at' => $order->completed_at?->toIso8601String(),
            ];
        });

        $payload = [
            'orders' => $mappedOrders,
            'filters' => [
                'status' => $statusFilter,
                'search' => $search,
            ],
            'statuses' => array_map(fn (OrderStatus $s) => [
                'value' => $s->value,
                'label' => $s->label(),
            ], OrderStatus::cases()),
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Orders/Index', $payload);
    }

    public function store(CreateOrderRequest $request): RedirectResponse|JsonResponse
    {
        $merchant = $request->user('merchant')->merchant;
        $user = $request->user('merchant');

        $product = Product::findOrFail($request->input('product_id'));
        $idempotencyKey = $request->input('idempotency_key') ?: (string) Str::uuid();

        $payload = [];
        if ($product->isDirectTopup()) {
            $payload['player_id'] = (string) $request->input('player_id');
        }

        try {
            $order = $this->orderCreationService->createOrder(
                merchant: $merchant,
                user: $user,
                product: $product,
                idempotencyKey: $idempotencyKey,
                payload: $payload
            );
        } catch (DomainException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return redirect()->back()->withErrors(['error' => $e->getMessage()]);
        }

        if ($request->wantsJson()) {
            $status = $order->wasRecentlyCreated ? 201 : 200;

            return response()->json([
                'message' => $order->wasRecentlyCreated
                    ? 'تم إنشاء الطلب وحجز الرصيد بنجاح.'
                    : 'تم استرجاع الطلب المسجل مسبقاً بنجاح (طلب متطابق).',
                'order' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'status' => $order->status->value,
                    'merchant_cost' => $order->merchant_cost,
                ],
            ], $status);
        }

        return redirect()->route('merchant.orders.show', $order->id)->with(
            'success',
            'تم تسجيل طلبك بنجاح وجاري إرساله للمورد.'
        );
    }

    public function show(Request $request, Order $order): Response|JsonResponse
    {
        $merchant = $request->user('merchant')->merchant;

        if ($order->merchant_id !== $merchant->id) {
            abort(403, 'غير مصرح لك باستعراض هذا الطلب.');
        }

        $order->load(['product', 'product.brand', 'statusHistory', 'voucherCode']);

        $payload = [
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'product_type' => $order->product_type->value,
                'merchant_cost' => $order->merchant_cost,
                'currency' => $order->currency,
                'input_payload' => $order->input_payload,
                'idempotency_key' => $order->idempotency_key,
                'created_at' => $order->created_at->toIso8601String(),
                'completed_at' => $order->completed_at?->toIso8601String(),
                'product' => [
                    'id' => $order->product->id,
                    'name_ar' => $order->product->name_ar,
                    'name_en' => $order->product->name_en,
                    'face_value' => $order->product->face_value,
                    'face_currency' => $order->product->face_currency,
                ],
                'voucher' => $order->voucherCode ? [
                    'id' => $order->voucherCode->id,
                    'is_revealed' => $order->voucherCode->isRevealed(),
                    'masked_code' => $order->voucherCode->isRevealed() ? '••••-••••-••••' : null,
                    'expiry_at' => $order->voucherCode->expiry_at?->toIso8601String(),
                ] : null,
                'history' => $order->statusHistory->map(fn ($h) => [
                    'from' => $h->from_status?->value,
                    'to' => $h->to_status->value,
                    'to_label' => $h->to_status->label(),
                    'reason' => $h->reason,
                    'created_at' => $h->created_at->toIso8601String(),
                ]),
            ],
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Orders/Show', $payload);
    }
}
