<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Domain\Providers\Enums\CircuitState;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderProduct;
use App\Domain\Providers\Services\CircuitBreakerService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class DemoControls extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $navigationLabel = 'التحكم بالبيئة التجريبية';

    protected static \UnitEnum|string|null $navigationGroup = 'التوجيه والموردون';

    protected static ?string $title = 'لوحة التحكم بالسيناريوهات التجريبية (Demo Engine Controls)';

    protected string $view = 'filament.pages.demo-controls';

    /**
     * @return Collection<int, Provider>
     */
    public function getProviders(): Collection
    {
        return Provider::where('environment', 'demo')->with(['providerProducts.product'])->get();
    }

    public function setScenario(string $providerProductId, string $scenario): void
    {
        $pp = ProviderProduct::findOrFail($providerProductId);
        $metadata = $pp->provider_metadata ?? [];
        $metadata['demo_scenario'] = $scenario;
        $pp->update(['provider_metadata' => $metadata]);

        Notification::make()
            ->title("تم تحديث السيناريو إلى {$scenario} للمنتج {$pp->product?->name_ar}")
            ->success()
            ->send();
    }

    public function toggleStock(string $providerProductId): void
    {
        $pp = ProviderProduct::findOrFail($providerProductId);
        $pp->update(['available' => ! $pp->available]);

        $statusText = $pp->available ? 'متاح بالمخزون' : 'نفد من المخزون (Out of Stock)';
        Notification::make()
            ->title("تم تحديث حالة المخزون للمنتج {$pp->product?->name_ar}: {$statusText}")
            ->success()
            ->send();
    }

    public function updateCost(string $providerProductId, string $newCost): void
    {
        $pp = ProviderProduct::findOrFail($providerProductId);
        $pp->update(['provider_cost' => $newCost]);

        Notification::make()
            ->title("تم تحديث تكلفة المورد للمنتج {$pp->product?->name_ar} إلى {$newCost}")
            ->success()
            ->send();
    }

    public function toggleCircuit(string $providerId): void
    {
        $provider = Provider::findOrFail($providerId);
        $cb = app(CircuitBreakerService::class);
        $currentState = $cb->getCircuitState($provider);

        if ($currentState === CircuitState::OPEN) {
            $cb->reset($provider);
            $msg = "تمت إعادة ضبط قاطع الدائرة للمورد {$provider->name} إلى CLOSED";
        } else {
            $cb->trip($provider);
            $msg = "تم فصل قاطع الدائرة للمورد {$provider->name} إلى OPEN";
        }

        Notification::make()
            ->title($msg)
            ->success()
            ->send();
    }

    public function getCircuitState(Provider $provider): string
    {
        $cb = app(CircuitBreakerService::class);

        return $cb->getCircuitState($provider)->value;
    }
}
