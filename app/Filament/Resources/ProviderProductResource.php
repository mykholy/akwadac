<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Providers\Models\ProviderProduct;
use App\Filament\Resources\ProviderProductResource\Pages\CreateProviderProduct;
use App\Filament\Resources\ProviderProductResource\Pages\EditProviderProduct;
use App\Filament\Resources\ProviderProductResource\Pages\ListProviderProducts;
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

class ProviderProductResource extends Resource
{
    protected static ?string $model = ProviderProduct::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $navigationLabel = 'ربط المنتجات بالموردين';

    protected static \UnitEnum|string|null $navigationGroup = 'التوجيه والموردون';

    protected static ?string $modelLabel = 'ربط منتج بمورد';

    protected static ?string $pluralModelLabel = 'ربط المنتجات بالموردين';

    protected static ?string $recordTitleAttribute = 'provider_sku';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('provider_id')
                    ->label('المورد')
                    ->relationship('provider', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('product_id')
                    ->label('المنتج الداخلي')
                    ->relationship('product', 'name_ar')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('provider_sku')
                    ->label('رمز المورد للمنتج (SKU)')
                    ->required()
                    ->maxLength(255),
                TextInput::make('provider_cost')
                    ->label('تكلفة المورد الأساسية')
                    ->numeric()
                    ->required(),
                TextInput::make('cost_currency')
                    ->label('عملة التكلفة')
                    ->default('EGP')
                    ->maxLength(10)
                    ->required(),
                Toggle::make('available')
                    ->label('متاح للشراء لدى المورد (Stock)')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('provider.name')
                    ->label('المورد')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('product.name_ar')
                    ->label('المنتج الداخلي')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('provider_sku')
                    ->label('SKU المورد')
                    ->fontFamily('mono')
                    ->searchable(),
                TextColumn::make('provider_cost')
                    ->label('تكلفة المورد')
                    ->formatStateUsing(fn ($state, $record) => number_format((float) $state, 2)." {$record->cost_currency}")
                    ->sortable(),
                IconColumn::make('available')
                    ->label('متاح في المخزون')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProviderProducts::route('/'),
            'create' => CreateProviderProduct::route('/create'),
            'edit' => EditProviderProduct::route('/{record}/edit'),
        ];
    }
}
