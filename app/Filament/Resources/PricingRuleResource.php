<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Pricing\Enums\MarkupType;
use App\Domain\Pricing\Models\PricingRule;
use App\Filament\Resources\PricingRuleResource\Pages\CreatePricingRule;
use App\Filament\Resources\PricingRuleResource\Pages\EditPricingRule;
use App\Filament\Resources\PricingRuleResource\Pages\ListPricingRules;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PricingRuleResource extends Resource
{
    protected static ?string $model = PricingRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static ?string $navigationLabel = 'قواعد التسعير والربح';

    protected static \UnitEnum|string|null $navigationGroup = 'التسعير والأرباح';

    protected static ?string $modelLabel = 'قاعدة تسعير';

    protected static ?string $pluralModelLabel = 'قواعد التسعير';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_id')
                    ->label('المنتج (فارغ = يطبق عاماً على الجميع)')
                    ->relationship('product', 'name_ar')
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Select::make('merchant_id')
                    ->label('التاجر (فارغ = يطبق على جميع التجار)')
                    ->relationship('merchant', 'name')
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Select::make('markup_type')
                    ->label('نوع الهامش الربحي')
                    ->options([
                        MarkupType::PERCENTAGE->value => 'نسبة مئوية (%)',
                        MarkupType::FIXED->value => 'مبلغ ثابت (ج.م)',
                    ])
                    ->default(MarkupType::PERCENTAGE->value)
                    ->required(),
                TextInput::make('markup_value')
                    ->label('قيمة الهامش')
                    ->numeric()
                    ->default('3.00')
                    ->required(),
                TextInput::make('suggested_retail_markup')
                    ->label('نسبة هامش سعر التجزئة المقترح (%)')
                    ->numeric()
                    ->default('5.00')
                    ->nullable(),
                TextInput::make('priority')
                    ->label('الأولوية (الأعلى يطبق أولاً)')
                    ->numeric()
                    ->default(10)
                    ->required(),
                Toggle::make('active')
                    ->label('نشط')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name_ar')
                    ->label('المنتج')
                    ->placeholder('عام (جميع المنتجات)')
                    ->sortable(),
                TextColumn::make('merchant.name')
                    ->label('التاجر')
                    ->placeholder('عام (جميع التجار)')
                    ->sortable(),
                TextColumn::make('markup_type')
                    ->label('نوع الهامش')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === MarkupType::PERCENTAGE ? 'نسبة مئوية' : 'ثابت'),
                TextColumn::make('markup_value')
                    ->label('الهامش')
                    ->formatStateUsing(fn ($state, $record) => $record->markup_type === MarkupType::PERCENTAGE ? "{$state}%" : "{$state} ج.م")
                    ->sortable(),
                TextColumn::make('priority')
                    ->label('الأولوية')
                    ->sortable(),
                IconColumn::make('active')
                    ->label('نشط')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPricingRules::route('/'),
            'create' => CreatePricingRule::route('/create'),
            'edit' => EditPricingRule::route('/{record}/edit'),
        ];
    }
}
