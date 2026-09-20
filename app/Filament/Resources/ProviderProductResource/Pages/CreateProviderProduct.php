<?php

declare(strict_types=1);

namespace App\Filament\Resources\ProviderProductResource\Pages;

use App\Filament\Resources\ProviderProductResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProviderProduct extends CreateRecord
{
    protected static string $resource = ProviderProductResource::class;
}
