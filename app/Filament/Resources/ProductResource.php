<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Catalog\Models\Product;
use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Filament\Resources\ProductResource\Pages\ViewProduct;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static ?string $navigationLabel = 'المنتجات والبطاقات';

    protected static \UnitEnum|string|null $navigationGroup = 'الكتالوج والمنتجات';

    protected static ?string $modelLabel = 'منتج';

    protected static ?string $pluralModelLabel = 'المنتجات';

    protected static ?string $recordTitleAttribute = 'name_ar';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('category_id')
                    ->label('القسم')
                    ->relationship('category', 'name_ar')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('brand_id')
                    ->label('العلامة التجارية')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload()
                    ->nullable(),
                TextInput::make('name_ar')
                    ->label('الاسم بالعربية')
                    ->required()
                    ->maxLength(255),
                TextInput::make('name_en')
                    ->label('الاسم بالإنجليزية')
                    ->maxLength(255),
                TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->maxLength(255),
                Select::make('product_type')
                    ->label('نوع المنتج')
                    ->options([
                        ProductType::VOUCHER->value => 'كود قسيمة رقمية',
                        ProductType::DIRECT_TOPUP->value => 'شحن مباشر للحساب',
                    ])
                    ->default(ProductType::VOUCHER->value)
                    ->required(),
                TextInput::make('country_code')
                    ->label('رمز الدولة (ISO)')
                    ->default('EG')
                    ->maxLength(5),
                TextInput::make('face_value')
                    ->label('القيمة الاسمية')
                    ->numeric()
                    ->nullable(),
                TextInput::make('face_currency')
                    ->label('عملة القيمة الاسمية')
                    ->default('EGP')
                    ->maxLength(10),
                TextInput::make('image')
                    ->label('رابط الصورة')
                    ->maxLength(255),
                Toggle::make('active')
                    ->label('نشط في الكتالوج')
                    ->default(true),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('category.name_ar')->label('القسم'),
                TextEntry::make('brand.name')->label('العلامة التجارية'),
                TextEntry::make('name_ar')->label('الاسم بالعربية'),
                TextEntry::make('product_type')->label('نوع المنتج')->badge(),
                TextEntry::make('face_value')->label('القيمة الاسمية'),
                TextEntry::make('face_currency')->label('العملة'),
                TextEntry::make('active')->label('الحالة')->badge(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name_ar')
            ->columns([
                TextColumn::make('name_ar')
                    ->label('اسم المنتج')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name_ar')
                    ->label('القسم')
                    ->sortable(),
                TextColumn::make('brand.name')
                    ->label('العلامة')
                    ->sortable(),
                TextColumn::make('product_type')
                    ->label('النوع')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === ProductType::VOUCHER ? 'قسيمة' : 'شحن مباشر')
                    ->color(fn ($state) => $state === ProductType::VOUCHER ? 'info' : 'primary'),
                TextColumn::make('face_value')
                    ->label('القيمة')
                    ->formatStateUsing(fn ($state, $record) => $state ? "{$state} {$record->face_currency}" : '-')
                    ->sortable(),
                IconColumn::make('active')
                    ->label('نشط')
                    ->boolean(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'view' => ViewProduct::route('/{record}'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
