<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Providers\Enums\CircuitState;
use App\Domain\Providers\Enums\ProviderEnvironment;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Services\CircuitBreakerService;
use App\Filament\Resources\ProviderResource\Pages\CreateProvider;
use App\Filament\Resources\ProviderResource\Pages\EditProvider;
use App\Filament\Resources\ProviderResource\Pages\ListProviders;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProviderResource extends Resource
{
    protected static ?string $model = Provider::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedServerStack;

    protected static ?string $navigationLabel = 'الموردون ومسارات التوجيه';

    protected static \UnitEnum|string|null $navigationGroup = 'التوجيه والموردون';

    protected static ?string $modelLabel = 'مورد';

    protected static ?string $pluralModelLabel = 'الموردون';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('رمز المورد (الكود الداخلي)')
                    ->required()
                    ->maxLength(50),
                TextInput::make('name')
                    ->label('اسم المورد')
                    ->required()
                    ->maxLength(255),
                Select::make('environment')
                    ->label('البيئة')
                    ->options([
                        ProviderEnvironment::DEMO->value => 'تجريبي (Demo)',
                        ProviderEnvironment::PRODUCTION->value => 'إنتاجي (Production)',
                    ])
                    ->default(ProviderEnvironment::DEMO->value)
                    ->required(),
                TextInput::make('manual_priority')
                    ->label('الأولوية اليدوية (0-100)')
                    ->numeric()
                    ->default(0)
                    ->required(),
                Toggle::make('active')
                    ->label('مفعّل في نظام التوجيه')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('code')
                    ->label('الرمز')
                    ->fontFamily('mono')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('name')
                    ->label('اسم المورد')
                    ->searchable(),
                TextColumn::make('environment')
                    ->label('البيئة')
                    ->badge()
                    ->color(fn ($state) => $state === ProviderEnvironment::DEMO ? 'warning' : 'success'),
                TextColumn::make('manual_priority')
                    ->label('الأولوية')
                    ->sortable(),
                TextColumn::make('circuit_breaker')
                    ->label('حالة قاطع الدائرة')
                    ->badge()
                    ->state(function (Provider $record): string {
                        $cb = app(CircuitBreakerService::class);

                        return $cb->getCircuitState($record)->value;
                    })
                    ->color(fn (string $state): string => match ($state) {
                        CircuitState::CLOSED->value => 'success',
                        CircuitState::OPEN->value => 'danger',
                        CircuitState::HALF_OPEN->value => 'warning',
                        default => 'secondary',
                    }),
                IconColumn::make('active')
                    ->label('مفعّل')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('trip_circuit')
                    ->label('فصل قاطع الدائرة (Trip)')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Provider $record): void {
                        $cb = app(CircuitBreakerService::class);
                        $cb->trip($record);

                        Notification::make()
                            ->title("تم فصل قاطع الدائرة للمورد {$record->name} إلى OPEN")
                            ->danger()
                            ->send();
                    }),
                Action::make('reset_circuit')
                    ->label('إعادة ضبط القاطع (Reset)')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Provider $record): void {
                        $cb = app(CircuitBreakerService::class);
                        $cb->reset($record);

                        Notification::make()
                            ->title("تمت إعادة ضبط قاطع الدائرة للمورد {$record->name} إلى CLOSED")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProviders::route('/'),
            'create' => CreateProvider::route('/create'),
            'edit' => EditProvider::route('/{record}/edit'),
        ];
    }
}
