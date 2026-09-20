<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Filament\Resources\OrderResource\Pages\ViewOrder;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'العمليات والطلبات';

    protected static \UnitEnum|string|null $navigationGroup = 'العمليات والتنفيذ';

    protected static ?string $modelLabel = 'طلب';

    protected static ?string $pluralModelLabel = 'الطلبات';

    protected static ?string $recordTitleAttribute = 'order_number';

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('معلومات الطلب الأساسية')
                    ->components([
                        TextEntry::make('order_number')->label('رقم الطلب')->copyable(),
                        TextEntry::make('merchant.name')->label('المتجر'),
                        TextEntry::make('merchantUser.name')->label('المستخدم / الكاشير'),
                        TextEntry::make('product.name_ar')->label('المنتج'),
                        TextEntry::make('status')
                            ->label('الحالة')
                            ->badge()
                            ->color(fn (Order $record): string => match ($record->status) {
                                OrderStatus::SUCCESS => 'success',
                                OrderStatus::FAILED => 'danger',
                                OrderStatus::REFUNDED => 'info',
                                OrderStatus::UNKNOWN => 'primary',
                                default => 'warning',
                            }),
                        TextEntry::make('merchant_cost')
                            ->label('تكلفة التاجر')
                            ->formatStateUsing(fn ($state, $record) => number_format((float) $state, 2)." {$record->currency}"),
                        TextEntry::make('selectedProvider.name')
                            ->label('المورد المنفذ')
                            ->placeholder('لم يحدد بعد'),
                        TextEntry::make('provider_reference')
                            ->label('مرجع المورد الخارجي')
                            ->placeholder('لا يوجد'),
                        TextEntry::make('is_demo')->label('تجريبي')->badge(),
                        TextEntry::make('created_at')->label('تاريخ الإنشاء')->dateTime(),
                        TextEntry::make('completed_at')->label('تاريخ الاكتمال')->dateTime()->placeholder('قيد التنفيذ'),
                    ])->columns(3),

                Section::make('سجل التحولات وحالات الطلب (Audit History)')
                    ->components([
                        RepeatableEntry::make('statusHistory')
                            ->label('المراحل')
                            ->components([
                                TextEntry::make('from_status')->label('من')->placeholder('بداية الطلب'),
                                TextEntry::make('to_status')->label('إلى')->badge(),
                                TextEntry::make('reason')->label('السبب / ملاحظات'),
                                TextEntry::make('created_at')->label('الوقت')->dateTime(),
                            ])->columns(4),
                    ]),

                Section::make('محاولات التوجيه والموردين (Provider Routing Attempts)')
                    ->components([
                        RepeatableEntry::make('providerAttempts')
                            ->label('المحاولات')
                            ->components([
                                TextEntry::make('provider.name')->label('المورد'),
                                TextEntry::make('attempt_number')->label('رقم المحاولة'),
                                TextEntry::make('status')->label('حالة المحاولة')->badge(),
                                TextEntry::make('latency_ms')->label('زمن الاستجابة (ms)'),
                                TextEntry::make('error_message_sanitized')->label('رسالة الخطأ')->placeholder('ناجحة'),
                                TextEntry::make('started_at')->label('بدأت في')->dateTime(),
                            ])->columns(3),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('order_number')
            ->columns([
                TextColumn::make('order_number')
                    ->label('رقم الطلب')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('merchant.name')
                    ->label('المتجر')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('product.name_ar')
                    ->label('المنتج')
                    ->searchable(),
                TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->color(fn (Order $record): string => match ($record->status) {
                        OrderStatus::SUCCESS => 'success',
                        OrderStatus::FAILED => 'danger',
                        OrderStatus::REFUNDED => 'info',
                        OrderStatus::UNKNOWN => 'primary',
                        default => 'warning',
                    }),
                TextColumn::make('merchant_cost')
                    ->label('التكلفة')
                    ->formatStateUsing(fn ($state, $record) => number_format((float) $state, 2)." {$record->currency}")
                    ->sortable(),
                TextColumn::make('selectedProvider.name')
                    ->label('المورد المنفذ')
                    ->placeholder('-')
                    ->sortable(),
                IconColumn::make('is_demo')
                    ->label('تجريبي')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('التاريخ')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('حالة الطلب')
                    ->options(collect(OrderStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
