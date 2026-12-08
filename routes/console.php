<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('kuwait-star:inspect {--category=}', function () {
    try {
        $client = app(\App\Domain\Providers\KuwaitStar\EezeePayClient::class);
        $provider = app(\App\Domain\Providers\KuwaitStar\KuwaitStarProvider::class);
        $balance = $provider->getBalance();
        $this->info('Wallet: '.$balance->available->amount.' '.$balance->currency);
        $category = $this->option('category');
        if ($category !== null && filter_var($category, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            $this->error('Invalid category ID.');
            return 1;
        }
        $rows = $category === null ? $client->categories() : $client->products((int) $category);
        $this->table(
            $category === null ? ['ID', 'Name', 'Products'] : ['Product ID', 'SKU', 'Name', 'Unit price (USD)'],
            array_map(fn ($row) => $category === null
                ? [$row['id'] ?? '', $row['path_en'] ?? '', $row['product_count'] ?? '']
                : [$row['id'] ?? '', $row['sku'] ?? '', $row['name_en'] ?? '', $row['unit_price'] ?? ''], $rows)
        );
        return 0;
    } catch (\Throwable) {
        $this->error('Kuwait Star inspection failed; verify configuration, credentials and whitelisted egress IP.');
        return 1;
    }
})->purpose('Read-only Kuwait Star wallet and catalog inspection');
