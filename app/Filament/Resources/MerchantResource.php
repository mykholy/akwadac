<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Merchants\Enums\MerchantStatus;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Wallet\Services\WalletLedgerService;
use App\Domain\Wallet\ValueObjects\Money;
use App\Filament\Resources\MerchantResource\Pages\CreateMerchant;
use App\Filament\Resources\MerchantResource\Pages\EditMerchant;
use App\Filament\Resources\MerchantResource\Pages\ListMerchants;
use App\Filament\Resources\MerchantResource\Pages\ViewMerchant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MerchantResource extends Resource
{
    protected static ?string $model = Merchant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?string $navigationLabel = 'التجار';

    protected static ?string $modelLabel = 'تاجر';

    protected static ?string $pluralModelLabel = 'التجار';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('اسم المتجر')
                    ->required()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('رقم الهاتف')
                    ->tel()
                    ->required()
                    ->maxLength(255),
                Select::make('status')
                    ->label('الحالة')
                    ->options([
                        MerchantStatus::ACTIVE->value => 'نشط',
                        MerchantStatus::SUSPENDED->value => 'معلق',
                        MerchantStatus::PENDING->value => 'قيد المراجعة',
                    ])
                    ->default(MerchantStatus::ACTIVE->value)
                    ->required(),
                Toggle::make('is_demo')
                    ->label('بيئة تجريبية')
                    ->default(true),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name')->label('اسم المتجر'),
                TextEntry::make('phone')->label('رقم الهاتف'),
                TextEntry::make('status')->label('الحالة'),
                TextEntry::make('is_demo')->label('تجريبي')->badge(),
                TextEntry::make('created_at')->label('تاريخ التسجيل')->dateTime(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('اسم المتجر')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label('رقم الهاتف')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->color(fn (Merchant $record): string => match ($record->status) {
                        MerchantStatus::ACTIVE => 'success',
                        MerchantStatus::SUSPENDED => 'danger',
                        default => 'warning',
                    }),
                IconColumn::make('is_demo')
                    ->label('تجريبي')
                    ->boolean(),
                TextColumn::make('wallet.available_balance')
                    ->label('الرصيد المتاح')
                    ->formatStateUsing(fn ($state) => number_format((float) ($state ?? 0), 2).' ج.م')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('تاريخ التسجيل')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('add_demo_balance')
                    ->label('شحن رصيد تجريبي')
                    ->icon(Heroicon::OutlinedBanknotes)
                    ->color('success')
                    ->form([
                        TextInput::make('amount')
                            ->label('المبلغ (ج.م)')
                            ->numeric()
                            ->default('5000')
                            ->required(),
                        TextInput::make('notes')
                            ->label('ملاحظات العملية')
                            ->default('شحن رصيد تجريبي عبر لوحة الإدارة'),
                    ])
                    ->action(function (Merchant $record, array $data): void {
                        $wallet = $record->wallet;
                        if (! $wallet) {
                            Notification::make()
                                ->title('لا توجد محفظة لهذا التاجر')
                                ->danger()
                                ->send();

                            return;
                        }

                        $service = app(WalletLedgerService::class);
                        $amountMoney = Money::from((string) $data['amount'], 'EGP');

                        $service->credit(
                            wallet: $wallet,
                            amount: $amountMoney,
                            type: 'demo_bonus',
                            referenceType: 'admin_action',
                            referenceId: (string) auth()->id(),
                            notes: (string) ($data['notes'] ?? 'شحن رصيد تجريبي من لوحة الإدارة')
                        );

                        Notification::make()
                            ->title('تم شحن الرصيد التجريبي بنجاح')
                            ->success()
                            ->send();
                    }),
                Action::make('toggle_status')
                    ->label(fn (Merchant $record): string => $record->isActive() ? 'تعليق المتجر' : 'تفعيل المتجر')
                    ->icon(Heroicon::OutlinedPower)
                    ->color(fn (Merchant $record): string => $record->isActive() ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(function (Merchant $record): void {
                        $nextStatus = $record->isActive() ? MerchantStatus::SUSPENDED : MerchantStatus::ACTIVE;
                        $record->update(['status' => $nextStatus]);

                        Notification::make()
                            ->title("تم تحديث حالة المتجر إلى {$nextStatus->label()}")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMerchants::route('/'),
            'create' => CreateMerchant::route('/create'),
            'view' => ViewMerchant::route('/{record}'),
            'edit' => EditMerchant::route('/{record}/edit'),
        ];
    }
}
