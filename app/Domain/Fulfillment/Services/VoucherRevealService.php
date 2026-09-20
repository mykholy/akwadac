<?php

declare(strict_types=1);

namespace App\Domain\Fulfillment\Services;

use App\Domain\Fulfillment\Enums\RevealAction;
use App\Domain\Fulfillment\Models\CodeRevealLog;
use App\Domain\Fulfillment\Models\VoucherCode;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class VoucherRevealService
{
    /**
     * Reveal a voucher code (first reveal without password, re-reveal requires password).
     *
     * @param  array<string, mixed>  $deviceMetadata
     * @return array{code: string, serial: ?string, action: string, is_re_reveal: bool}
     */
    public function revealVoucher(
        Order $order,
        MerchantUser $user,
        ?string $password = null,
        array $deviceMetadata = []
    ): array {
        // Enforce authorization: user must belong to order's merchant
        if ($order->merchant_id !== $user->merchant_id) {
            throw new AuthorizationException('غير مصرح لك بالوصول إلى بيانات هذا الكود.');
        }

        if ($order->status !== OrderStatus::SUCCESS) {
            throw new DomainException('لا يمكن كشف كود لطلب غير مكتمل بنجاح.');
        }

        /** @var VoucherCode|null $voucher */
        $voucher = $order->voucherCode;

        if ($voucher === null) {
            throw new DomainException('لا يوجد كود رقمي مرتبط بهذا الطلب.');
        }

        // Case 1: First Reveal
        if (! $voucher->isRevealed()) {
            $voucher->update([
                'revealed_at' => now(),
                'first_revealed_by' => $user->id,
            ]);

            CodeRevealLog::create([
                'order_id' => $order->id,
                'merchant_user_id' => $user->id,
                'action' => RevealAction::FIRST_REVEAL,
                'device_metadata' => $deviceMetadata,
                'created_at' => now(),
            ]);

            return [
                'code' => (string) $voucher->code_encrypted,
                'serial' => $voucher->serial_encrypted ? (string) $voucher->serial_encrypted : null,
                'action' => RevealAction::FIRST_REVEAL->value,
                'is_re_reveal' => false,
            ];
        }

        // Case 2: Re-reveal (Requires Password)
        if (empty($password) || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'password' => ['كلمة المرور غير صحيحة لتأكيد إعادة كشف الكود.'],
            ]);
        }

        CodeRevealLog::create([
            'order_id' => $order->id,
            'merchant_user_id' => $user->id,
            'action' => RevealAction::RE_REVEAL,
            'device_metadata' => $deviceMetadata,
            'created_at' => now(),
        ]);

        return [
            'code' => (string) $voucher->code_encrypted,
            'serial' => $voucher->serial_encrypted ? (string) $voucher->serial_encrypted : null,
            'action' => RevealAction::RE_REVEAL->value,
            'is_re_reveal' => true,
        ];
    }

    /**
     * Log auxiliary voucher actions (copy, print, reprint).
     *
     * @param  array<string, mixed>  $deviceMetadata
     */
    public function logAction(
        Order $order,
        MerchantUser $user,
        RevealAction $action,
        array $deviceMetadata = []
    ): CodeRevealLog {
        if ($order->merchant_id !== $user->merchant_id) {
            throw new AuthorizationException('غير مصرح لك بتسجيل هذا الإجراء.');
        }

        // If action is print, check if previously printed to classify as reprint
        if ($action === RevealAction::PRINT) {
            $hasPrinted = CodeRevealLog::where('order_id', $order->id)
                ->whereIn('action', [RevealAction::PRINT, RevealAction::REPRINT])
                ->exists();

            if ($hasPrinted) {
                $action = RevealAction::REPRINT;
            }
        }

        return CodeRevealLog::create([
            'order_id' => $order->id,
            'merchant_user_id' => $user->id,
            'action' => $action,
            'device_metadata' => $deviceMetadata,
            'created_at' => now(),
        ]);
    }

    /**
     * Mask a sensitive voucher code for non-authorized or summary views.
     */
    public function maskCode(string $code): string
    {
        $len = strlen($code);
        if ($len <= 4) {
            return str_repeat('•', $len);
        }

        // Retain last 4 characters and mask preceding characters with bullets
        $suffix = substr($code, -4);
        $maskedPrefix = str_repeat('•', max(4, $len - 4));

        return $maskedPrefix.'-'.$suffix;
    }
}
