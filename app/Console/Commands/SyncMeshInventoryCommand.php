<?php

namespace App\Console\Commands;

use App\Services\InventoryService;
use Illuminate\Console\Command;

class SyncMeshInventoryCommand extends Command
{
    protected $signature = 'mesh:sync';
    protected $description = 'Synchronizes devices and device groups from MeshCentral into LMC';

    public function handle(InventoryService $inventoryService): int
    {
        $this->info('Starting inventory sync from MeshCentral...');

        $run = $inventoryService->syncInventory();

        if ($run->status === 'succeeded') {
            $this->info("Inventory sync completed successfully. {$run->records_processed} records processed.");
            return Command::SUCCESS;
        }

        $this->error("Inventory sync failed: {$run->error_summary}");
        return Command::FAILURE;
    }
}

