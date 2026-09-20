<?php

declare(strict_types=1);

namespace App\Domain\Fulfillment\Controllers;

namespace App\Http\Controllers\Merchant;

use App\Domain\Fulfillment\Enums\RevealAction;
use App\Domain\Fulfillment\Services\VoucherRevealService;
use App\Domain\Orders\Models\Order;
use App\Http\Controllers\Controller;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class VoucherRevealController extends Controller
{
    public function __construct(
        protected readonly VoucherRevealService $voucherRevealService
    ) {}

    /**
     * Reveal a voucher code (first reveal or re-reveal).
     */
    public function reveal(Request $request, Order $order): JsonResponse
    {
        $user = $request->user('merchant');

        $deviceMetadata = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'timestamp' => now()->toIso8601String(),
        ];

        try {
            $result = $this->voucherRevealService->revealVoucher(
                order: $order,
                user: $user,
                password: $request->input('password'),
                deviceMetadata: $deviceMetadata
            );

            return response()->json([
                'success' => true,
                'code' => $result['code'],
                'serial' => $result['serial'],
                'action' => $result['action'],
                'is_re_reveal' => $result['is_re_reveal'],
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * Audit copy / print / reprint actions.
     */
    public function audit(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'action' => ['required', 'string', 'in:copy,print,reprint'],
        ]);

        $user = $request->user('merchant');

        $actionEnum = match ($request->input('action')) {
            'copy' => RevealAction::COPY,
            'print' => RevealAction::PRINT,
            'reprint' => RevealAction::REPRINT,
        };

        $deviceMetadata = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'timestamp' => now()->toIso8601String(),
        ];

        try {
            $log = $this->voucherRevealService->logAction(
                order: $order,
                user: $user,
                action: $actionEnum,
                deviceMetadata: $deviceMetadata
            );

            return response()->json([
                'success' => true,
                'action' => $log->action->value,
                'logged_at' => $log->created_at->toIso8601String(),
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }

    /**
     * Printable thermal 58mm receipt view.
     */
    public function receipt(Request $request, Order $order): Response|JsonResponse
    {
        $user = $request->user('merchant');
        $merchant = $user->merchant;

        if ($order->merchant_id !== $merchant->id) {
            abort(403, 'غير مصرح لك بطباعة هذا الإيصال.');
        }

        $order->load(['product', 'product.brand', 'voucherCode']);

        // Log print action
        $deviceMetadata = [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'timestamp' => now()->toIso8601String(),
        ];

        $this->voucherRevealService->logAction(
            order: $order,
            user: $user,
            action: RevealAction::PRINT,
            deviceMetadata: $deviceMetadata
        );

        $voucher = $order->voucherCode;
        $code = null;
        if ($voucher) {
            // Only show decrypted code on receipt if already revealed
            $code = $voucher->isRevealed() ? (string) $voucher->code_encrypted : '••••-••••-••••';
        }

        $payload = [
            'receipt' => [
                'store_name' => $merchant->name,
                'merchant_phone' => $merchant->phone,
                'order_number' => $order->order_number,
                'product_name' => $order->product->name_ar,
                'face_value' => $order->product->face_value,
                'amount' => $order->merchant_cost,
                'currency' => $order->currency,
                'created_at' => $order->created_at->format('Y-m-d H:i:s'),
                'is_demo' => $order->is_demo,
                'product_type' => $order->product_type->value,
                'target_id' => $order->input_payload['player_id'] ?? null,
                'voucher_code' => $code,
                'serial_number' => $voucher?->serial_encrypted ? (string) $voucher->serial_encrypted : null,
            ],
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Orders/Receipt', $payload);
    }
}
