<?php

declare(strict_types=1);

namespace App\Domain\Providers\KuwaitStar;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class EezeePayClient
{
    public static function configured(): bool
    {
        $url = (string) config('kuwait-star.base_url');
        $parts = parse_url($url);
        $mode = config('kuwait-star.mode');

        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https'
            || empty($parts['host']) || isset($parts['user'], $parts['pass'])
            || isset($parts['user']) || isset($parts['query']) || isset($parts['fragment'])
            || ! in_array($parts['path'] ?? '', ['', '/'], true)) {
            return false;
        }

        $sandbox = strtolower($parts['host']) === 'sandbox.eezee-pay.com';
        return (($mode === 'sandbox' && $sandbox)
            || ($mode === 'production' && ! $sandbox && config('kuwait-star.live_confirmed') === true))
            && filled(config('kuwait-star.username')) && filled(config('kuwait-star.password'));
    }

    public static function ordersEnabled(): bool
    {
        return self::configured() && config('kuwait-star.orders_enabled') === true
            && (config('kuwait-star.mode') !== 'sandbox' || ! app()->environment('production'));
    }

    private function key(): string
    {
        return 'kuwait-star:token:'.hash('sha256', config('kuwait-star.base_url').'|'.config('kuwait-star.username'));
    }

    private function http(): \Illuminate\Http\Client\PendingRequest
    {
        if (! self::configured()) {
            throw new KuwaitStarInspectionException('Invalid provider configuration: check HTTPS base URL, mode and API credentials.');
        }

        return Http::baseUrl(rtrim((string) config('kuwait-star.base_url'), '/').'/api/v1')
            ->acceptJson()->asJson()->connectTimeout(5)->timeout(15)
            ->withOptions(['allow_redirects' => false]);
    }

    private function token(?string $rejected = null): string
    {
        return Cache::lock($this->key().':lock', 25)->block(20, function () use ($rejected): string {
            $cached = Cache::get($this->key());
            if (is_string($cached) && $cached !== '' && $cached !== $rejected) {
                return $cached;
            }

            $response = $this->http()->post('/login', [
                'username' => config('kuwait-star.username'),
                'password' => config('kuwait-star.password'),
            ]);
            $data = $response->json();
            $token = data_get($data, 'data.token.access_token');
            if (! $response->successful() || ($data['success'] ?? false) !== true
                || ! is_string($token) || $token === '') {
                throw new KuwaitStarInspectionException('Authentication failed (HTTP '.$response->status().', API '.(int) ($data['status'] ?? 0).'). Check credentials, activation and whitelisted egress IP.');
            }

            Cache::put($this->key(), $token, now()->addMinutes(50));

            return $token;
        });
    }

    public function read(string $method, string $path, array $payload = []): array
    {
        if (! in_array($method.' '.$path, [
            'POST /me', 'POST /categories', 'GET /show', 'GET /products',
            'GET /products/show', 'POST /products/check', 'GET /me/balance', 'GET /order/show',
        ], true)) {
            throw new KuwaitStarInspectionException('Endpoint is not approved for read-only requests.');
        }

        $token = $this->token();
        $response = $this->send($method, $path, $payload, $token);
        if (in_array($response->status(), [401, 403], true)
            || in_array((int) $response->json('status'), [401, 403], true)) {
            $response = $this->send($method, $path, $payload, $this->token($token));
        }

        $body = $response->json();
        if (! $response->successful() || ! is_array($body)
            || ($body['success'] ?? false) !== true || (int) ($body['status'] ?? 0) !== 200
            || ! is_array($body['data'] ?? null)) {
            throw new KuwaitStarInspectionException('Read request failed (HTTP '.$response->status().', API '.(int) ($body['status'] ?? 0).').');
        }

        return $body['data'];
    }

    public function createOrder(string $paymentRef, int $productId): array
    {
        if (! self::ordersEnabled()) {
            throw new RuntimeException('Kuwait Star order submission is disabled.');
        }

        // Never retry a purchase, even on an authentication error or timeout.
        $response = $this->send('POST', '/order/create', [
            'payment_ref' => $paymentRef,
            'cart' => [['product_id' => $productId, 'qty' => 1]],
        ], $this->token());

        $body = $response->json();
        if (! $response->successful() || ! is_array($body)
            || ($body['success'] ?? false) !== true || (int) ($body['status'] ?? 0) !== 200
            || ! is_array($body['data'] ?? null)) {
            throw new RuntimeException('Kuwait Star purchase outcome is unconfirmed.');
        }

        return $body['data'];
    }

    private function send(string $method, string $path, array $payload, string $token): \Illuminate\Http\Client\Response
    {
        $http = $this->http()->withToken($token);

        return $method === 'GET' ? $http->get($path, $payload) : $http->post($path, $payload);
    }

    public function categories(): array
    {
        return $this->read('POST', '/categories');
    }

    public function products(int $categoryId): array
    {
        return $this->read('GET', '/products', ['category_id' => $categoryId]);
    }
}
