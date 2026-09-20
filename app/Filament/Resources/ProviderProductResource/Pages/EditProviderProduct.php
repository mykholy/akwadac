<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProviderProductResource\Pages;

use App\Filament\Resources\ProviderProductResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProviderProduct extends EditRecord
{
    protected static string $resource = ProviderProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
