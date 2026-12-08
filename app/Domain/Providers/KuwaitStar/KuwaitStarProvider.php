<?php

declare(strict_types=1);

namespace App\Domain\Providers\KuwaitStar;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Providers\Contracts\ProviderInterface;
use App\Domain\Providers\DataTransferObjects\ProductRequest;
use App\Domain\Providers\DataTransferObjects\ProviderBalance;
use App\Domain\Providers\DataTransferObjects\ProviderHealth;
use App\Domain\Providers\DataTransferObjects\ProviderOrderStatus;
use App\Domain\Providers\DataTransferObjects\ProviderPurchaseResult;
use App\Domain\Providers\DataTransferObjects\ProviderQuote;
use App\Domain\Providers\DataTransferObjects\PurchaseRequest;
use App\Domain\Providers\Enums\ProviderResultStatus as Status;
use App\Domain\Wallet\ValueObjects\Money;
use RuntimeException;
use Throwable;

final class KuwaitStarProvider implements ProviderInterface
{
    public const CODE = 'KUWAIT_STAR';

    public function __construct(private EezeePayClient $client) {}

    public function getProviderCode(): string
    {
        return self::CODE;
    }

    public function getBalance(): ProviderBalance
    {
        $data = $this->client->read('GET', '/me/balance');
        if (! in_array($data['wallet_currency_symbol'] ?? null, ['$', 'USD'], true)) {
            throw new RuntimeException('Unexpected Kuwait Star wallet currency.');
        }

        return new ProviderBalance(self::CODE, $this->money($data['wallet_balance'] ?? null), 'USD');
    }

    public function quote(ProductRequest $request): ProviderQuote
    {
        $id = $this->productId($request->providerSku);
        $data = $this->client->read('POST', '/products/check', ['product_id' => $id, 'qty' => 1]);
        $cost = $this->money($data['total_amount'] ?? null);

        return new ProviderQuote($request->providerSku, $cost,
            ($data['is_available'] ?? false) === true && ($data['stock'] ?? false) === true
            && $cost->isPositive() && ! $this->money($data['wallet_balance'] ?? null)->isLessThan($cost));
    }

    public function purchase(PurchaseRequest $request): ProviderPurchaseResult
    {
        $started = microtime(true);
        if (! EezeePayClient::ordersEnabled() || $request->productType !== ProductType::VOUCHER
            || $request->amount->currency !== 'USD') {
            return new ProviderPurchaseResult(Status::UNAVAILABLE, errorCode: 'KS_DISABLED_OR_UNSUPPORTED');
        }

        // All failures before createOrder are safe to fail over.
        try {
            $id = $this->productId($request->providerSku);
            $quote = $this->quote(new ProductRequest($request->productId, $request->providerSku, 'USD'));
            if (! $quote->available) {
                return new ProviderPurchaseResult(Status::UNAVAILABLE, errorCode: 'KS_STOCK_OR_BALANCE');
            }
            if ($quote->cost->isGreaterThan($request->amount)) {
                return new ProviderPurchaseResult(Status::UNAVAILABLE, errorCode: 'KS_PRICE_CHANGED');
            }
        } catch (Throwable) {
            return new ProviderPurchaseResult(Status::UNAVAILABLE, errorCode: 'KS_PREFLIGHT_FAILED');
        }

        // Stable tracing identifier; supplier documentation does NOT guarantee idempotency.
        $paymentRef = 'RK-'.$request->orderId;
        $reference = null;
        try {
            $data = $this->client->createOrder($paymentRef, $id);
            $reference = $this->nonempty($data['code'] ?? null);
            $item = $data['items'][0] ?? [];
            $pin = $this->nonempty($item['pin'] ?? null);
            $serial = $this->nonempty($item['serial'] ?? null);
            if (($data['status'] ?? null) === 'Done' && $reference !== null
                && (int) ($data['qty'] ?? 0) === 1 && count($data['items'] ?? []) === 1
                && (int) ($item['product_id'] ?? 0) === $id && $pin !== null
                && in_array($data['currency'] ?? null, ['$', 'USD'], true)
                && $this->money($data['total'] ?? null)->isPositive()
                && ! $this->money($data['total'])->isGreaterThan($request->amount)) {
                return new ProviderPurchaseResult(
                    Status::SUCCESS, $reference, $pin, $serial,
                    rawPayload: ['payment_ref' => $paymentRef, 'supplier_total' => (string) $data['total'], 'currency' => 'USD'],
                    latencyMs: (int) ((microtime(true) - $started) * 1000)
                );
            }
        } catch (Throwable) {
            // Do not leak provider response, credentials or voucher PIN into logs/metadata.
        }

        return new ProviderPurchaseResult(
            Status::UNKNOWN, $reference,
            rawPayload: ['payment_ref' => $paymentRef],
            latencyMs: (int) ((microtime(true) - $started) * 1000),
            errorCode: 'KS_UNCONFIRMED_PURCHASE',
            errorMessage: 'Kuwait Star purchase requires reconciliation; do not retry.'
        );
    }

    public function getOrderStatus(string $reference): ProviderOrderStatus
    {
        // The documented show endpoint returns a summary, not the PIN.
        // Even Done is not sufficient to settle a voucher without its code.
        try {
            $data = $this->client->read('GET', '/order/show', ['code' => $reference]);
            $status = is_string($data['status'] ?? null) ? $data['status'] : 'unknown';
            return new ProviderOrderStatus(Status::UNKNOWN, $reference,
                rawPayload: ['supplier_status' => $status], message: 'Confirm purchase and retrieve PIN through supplier support.');
        } catch (Throwable) {
            return new ProviderOrderStatus(Status::UNKNOWN, $reference, message: 'Supplier status unavailable.');
        }
    }

    public function healthCheck(): ProviderHealth
    {
        $started = microtime(true);
        try {
            $this->getBalance();
            return new ProviderHealth(true, (int) ((microtime(true) - $started) * 1000));
        } catch (Throwable) {
            return new ProviderHealth(false, (int) ((microtime(true) - $started) * 1000), message: 'Kuwait Star unavailable.');
        }
    }

    private function productId(string $sku): int
    {
        $id = filter_var($sku, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new RuntimeException('Kuwait Star provider SKU must be a numeric product ID.');
        }
        return $id;
    }

    private function money(mixed $value): Money
    {
        if (! (is_int($value) || is_float($value) || is_string($value))
            || ! preg_match('/^\d+(?:\.\d{1,6})?$/D', (string) $value)) {
            throw new RuntimeException('Invalid Kuwait Star money amount.');
        }
        return Money::of((string) $value, 'USD');
    }

    private function nonempty(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? $value : null;
    }
}
