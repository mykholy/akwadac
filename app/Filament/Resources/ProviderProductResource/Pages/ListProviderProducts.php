<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProviderProductResource\Pages;

use App\Filament\Resources\ProviderProductResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProviderProducts extends ListRecords
{
    protected static string $resource = ProviderProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
