<?php

namespace App\Console\Commands;

use App\Services\PurchasePriceHistoryService;
use Illuminate\Console\Command;

class RebuildPriceHistory extends Command
{
    protected $signature = 'price-history:rebuild';

    protected $description = 'Rebuild product purchase price history from existing purchases (idempotent)';

    public function handle(PurchasePriceHistoryService $service): int
    {
        $count = $service->rebuildAll();

        $this->info("Histórico de precios reconstruido para {$count} partidas.");

        return self::SUCCESS;
    }
}
