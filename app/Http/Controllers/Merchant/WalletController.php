<?php

declare(strict_types=1);

namespace App\Http\Controllers\Merchant;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Wallet\Actions\CreditWallet;
use App\Domain\Wallet\Enums\WalletTransactionType;
use App\Domain\Wallet\ValueObjects\Money;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class WalletController extends Controller
{
    public function __construct(
        protected CreditWallet $creditWallet
    ) {}

    public function index(Request $request): Response|JsonResponse
    {
        $merchant = $request->user('merchant')->merchant;
        $wallet = $merchant->wallet;

        $typeFilter = $request->query('type');

        $query = $wallet->transactions();

        if ($typeFilter && in_array($typeFilter, array_column(WalletTransactionType::cases(), 'value'), true)) {
            $query->where('type', $typeFilter);
        }

        $transactions = $query->paginate(15)->withQueryString();

        $payload = [
            'wallet' => [
                'id' => $wallet->id,
                'available_balance' => $wallet->available_balance,
                'reserved_balance' => $wallet->reserved_balance,
                'total_balance' => $wallet->totalBalanceMoney()->amount,
                'currency' => $wallet->currency,
            ],
            'transactions' => $transactions,
            'filters' => [
                'type' => $typeFilter,
            ],
            'is_demo' => (bool) $merchant->is_demo,
            'can_demo_topup' => config('app.env') !== 'production' && $merchant->is_demo,
        ];

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        return Inertia::render('Wallet/Index', $payload);
    }

    public function demoTopup(Request $request): RedirectResponse|JsonResponse
    {
        $merchant = $request->user('merchant')->merchant;

        // Security check: strictly forbidden in production or on non-demo merchants
        if (config('app.env') === 'production' || ! $merchant->is_demo) {
            abort(403, 'شحن الرصيد التجريبي متاح فقط في البيئة التجريبية.');
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:10', 'max:100000'],
        ], [
            'amount.required' => 'يرجى تحديد مبلغ الشحن التجريبي.',
            'amount.min' => 'الحد الأدنى للشحن التجريبي هو 10 ج.م.',
            'amount.max' => 'الحد الأقصى للشحن التجريبي هو 100,000 ج.م.',
        ]);

        $amountMoney = Money::of((string) $validated['amount'], $merchant->wallet->currency);

        $tx = $this->creditWallet->execute(
            wallet: $merchant->wallet,
            amount: $amountMoney,
            referenceType: 'demo_topup',
            referenceId: 'demo_'.Str::random(10),
            metadata: [
                'user_id' => $request->user('merchant')->id,
                'ip' => $request->ip(),
                'note' => 'شحن تجريبي اختباري من لوحة التاجر',
            ],
            type: WalletTransactionType::DEMO_BONUS
        );

        AuditLog::create([
            'actor_type' => 'merchant_user',
            'actor_id' => $request->user('merchant')->id,
            'merchant_id' => $merchant->id,
            'event' => 'wallet.demo_topup',
            'subject_type' => 'wallet_transaction',
            'subject_id' => $tx->id,
            'metadata' => [
                'amount' => $amountMoney->amount,
                'currency' => $amountMoney->currency,
            ],
            'created_at' => now(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => "تم شحن المحفظة التجريبية بنجاح بمبلغ {$amountMoney->toDecimal(2)} ج.م",
                'new_available_balance' => $tx->balance_available_after,
            ]);
        }

        return redirect()->back()->with(
            'success',
            "تم شحن المحفظة التجريبية بنجاح بمبلغ {$amountMoney->toDecimal(2)} ج.م"
        );
    }
}
