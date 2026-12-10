<?php

namespace App\Jobs;

use App\Models\Material;
use App\Models\Tenant;
use App\Services\Api\Material\MaterialService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Stancl\Tenancy\Tenancy;
use Throwable;

class ImportKitchenMaterials implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public int $uniqueFor = 3600;

    public array $backoff = [30, 120];

    public function __construct(public string $tenantId)
    {
        $this->onConnection('database');
    }

    public function uniqueId(): string
    {
        return $this->tenantId;
    }

    public function handle(MaterialService $materials): void
    {
        $tenancy = app(Tenancy::class);
        $previousTenant = $tenancy->tenant;

        if ($previousTenant && (string) $previousTenant->getTenantKey() === $this->tenantId) {
            $this->importMaterials($materials);

            return;
        }

        $tenant = Tenant::on(config('tenancy.database.central_connection'))->findOrFail($this->tenantId);
        $tenancy->initialize($tenant);

        try {
            $this->importMaterials($materials);
        } finally {
            if ($previousTenant) {
                $tenancy->initialize($previousTenant);
            } else {
                $tenancy->end();
            }
        }
    }

    private function importMaterials(MaterialService $materials): void
    {
        $items = $materials->masterList();

        if ($items === []) {
            throw new RuntimeException('The kitchen materials master list is empty.');
        }

        $database = DB::connection('tenant');
        $now = now();
        $importedCount = 0;
        $skippedCount = 0;

        $database->transaction(function () use (
            $database,
            $items,
            $now,
            &$importedCount,
            &$skippedCount,
        ): void {
            $knownMaterials = [];

            foreach ($database->table('materials')->get(['item_name', 'unit_type']) as $material) {
                $knownMaterials[$this->materialKey((string) $material->item_name, (string) $material->unit_type)] = true;
            }

            $rows = [];

            foreach ($items as $index => $item) {
                if (
                    ! is_array($item)
                    || ! is_string($item['item_name'] ?? null)
                    || trim($item['item_name']) === ''
                    || ! is_string($item['unit_type'] ?? null)
                ) {
                    throw new RuntimeException('The kitchen materials master list contains an invalid entry at index '.$index.'.');
                }

                $itemName = trim($item['item_name']);
                $unitType = $item['unit_type'] === 'litre' ? 'litere' : $item['unit_type'];

                if (! in_array($unitType, Material::UNIT_TYPES, true)) {
                    throw new RuntimeException('The kitchen materials master list contains an unsupported unit type at index '.$index.'.');
                }

                $key = $this->materialKey($itemName, $unitType);

                if (isset($knownMaterials[$key])) {
                    $skippedCount++;

                    continue;
                }

                $knownMaterials[$key] = true;
                $rows[] = [
                    'item_name' => $itemName,
                    'unit_type' => $unitType,
                    'initial_stock' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($rows) === 500) {
                    $database->table('materials')->insert($rows);
                    $importedCount += count($rows);
                    $rows = [];
                }
            }

            if ($rows !== []) {
                $database->table('materials')->insert($rows);
                $importedCount += count($rows);
            }
        });

        Log::info('Kitchen materials master list imported.', [
            'tenant_id' => $this->tenantId,
            'imported_count' => $importedCount,
            'skipped_count' => $skippedCount,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Kitchen materials master list import failed after retries.', [
            'tenant_id' => $this->tenantId,
            'exception_class' => $exception ? $exception::class : null,
        ]);
    }

    private function materialKey(string $itemName, string $unitType): string
    {
        return hash('sha256', strtolower(trim($itemName))."\0".strtolower(trim($unitType)));
    }
}
