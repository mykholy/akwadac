<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Domain\Audit\Models\AuditLog;
use App\Filament\Resources\AuditLogResource\Pages\ListAuditLogs;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'سجلات التدقيق والأمان';

    protected static \UnitEnum|string|null $navigationGroup = 'الأمان والرقابة';

    protected static ?string $modelLabel = 'سجل تدقيق';

    protected static ?string $pluralModelLabel = 'سجلات التدقيق';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('event')
                    ->label('الحدث')
                    ->badge()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('actor_type')
                    ->label('نوع الفاعل')
                    ->formatStateUsing(fn ($state) => class_basename($state)),
                TextColumn::make('actor_id')
                    ->label('معرف الفاعل')
                    ->fontFamily('mono')
                    ->searchable(),
                TextColumn::make('merchant.name')
                    ->label('المتجر')
                    ->placeholder('عام')
                    ->searchable(),
                TextColumn::make('subject_type')
                    ->label('الهدف')
                    ->formatStateUsing(fn ($state) => $state ? class_basename($state) : '-'),
                TextColumn::make('created_at')
                    ->label('التاريخ والوقت')
                    ->dateTime()
                    ->sortable(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
        ];
    }
}
