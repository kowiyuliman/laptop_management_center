<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RestoreDatabaseSnapshot extends Command
{
    protected $signature = 'lmc:restore-snapshot
        {--path= : Path to snapshot .json.gz or .json file}
        {--force : Overwrite existing rows without interactive confirmation}';

    protected $description = 'Restores an engine-agnostic LMC database snapshot into PostgreSQL / MySQL and syncs sequences.';

    /**
     * Strict FK dependency order for inserting tables.
     *
     * @var array<int, string>
     */
    protected array $tableOrder = [
        'users',
        'device_groups',
        'devices',
        'device_group_members',
        'wallpapers',
        'power_profiles',
        'software_packages',
        'deployments',
        'deployment_items',
        'deployment_attempts',
        'device_config_states',
        'audit_logs',
        'integration_sync_runs',
    ];

    /**
     * Columns that must be normalized to strict boolean for PostgreSQL.
     *
     * @var array<string, array<int, string>>
     */
    protected array $booleanColumns = [
        'users' => ['is_active'],
        'wallpapers' => ['is_active'],
        'power_profiles' => ['is_active'],
        'software_packages' => ['is_active'],
    ];

    /**
     * Foreign key definitions: [column => [parent_table, is_nullable]].
     *
     * @var array<string, array<string, array{0: string, 1: bool}>>
     */
    protected array $foreignKeys = [
        'device_group_members' => [
            'device_id' => ['devices', false],
            'device_group_id' => ['device_groups', false],
        ],
        'wallpapers' => [
            'created_by' => ['users', true],
        ],
        'power_profiles' => [
            'created_by' => ['users', true],
        ],
        'software_packages' => [
            'created_by' => ['users', true],
        ],
        'deployments' => [
            'wallpaper_id' => ['wallpapers', true],
            'power_profile_id' => ['power_profiles', true],
            'created_by' => ['users', true],
            'approved_by' => ['users', true],
        ],
        'deployment_items' => [
            'deployment_id' => ['deployments', false],
            'device_id' => ['devices', false],
        ],
        'deployment_attempts' => [
            'deployment_item_id' => ['deployment_items', false],
        ],
        'device_config_states' => [
            'device_id' => ['devices', false],
        ],
        'audit_logs' => [
            'user_id' => ['users', true],
        ],
    ];

    public function handle(): int
    {
        $snapshotPath = $this->option('path') ?: database_path('snapshots/lmc_migration_snapshot.json.gz');

        if (!file_exists($snapshotPath)) {
            $this->warn("Snapshot file not found at: {$snapshotPath}");
            return self::FAILURE;
        }

        $raw = str_ends_with($snapshotPath, '.gz')
            ? gzdecode((string)file_get_contents($snapshotPath))
            : file_get_contents($snapshotPath);

        if (!$raw) {
            $this->error('Failed to read or decompress snapshot payload.');
            return self::FAILURE;
        }

        $payload = json_decode($raw, true);
        if (!is_array($payload) || empty($payload['tables']) || !is_array($payload['tables'])) {
            $this->error('Invalid snapshot JSON structure.');
            return self::FAILURE;
        }

        $driver = DB::connection()->getDriverName();
        $this->info("Restoring LMC snapshot into [{$driver}] database...");

        DB::beginTransaction();
        try {
            Schema::disableForeignKeyConstraints();

            // Clear target tables in reverse FK order first to avoid duplicate primary keys (e.g. seeded software_packages)
            foreach (array_reverse($this->tableOrder) as $table) {
                if (isset($payload['tables'][$table]) && Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }

            $totalInserted = 0;
            $insertedIds = [];

            foreach ($this->tableOrder as $table) {
                $insertedIds[$table] = [];
                if (empty($payload['tables'][$table]) || !Schema::hasTable($table)) {
                    continue;
                }

                $rows = $payload['tables'][$table];
                $boolCols = $this->booleanColumns[$table] ?? [];
                $fkRules = $this->foreignKeys[$table] ?? [];
                $validColumns = array_flip(Schema::getColumnListing($table));

                $normalizedRows = [];
                foreach ($rows as $row) {
                    $cleanRow = array_intersect_key($row, $validColumns);

                    // Sanitize any orphaned FK references before strict PostgreSQL insert
                    $skipOrphan = false;
                    foreach ($fkRules as $fkCol => [$parentTable, $isNullable]) {
                        if (array_key_exists($fkCol, $cleanRow) && $cleanRow[$fkCol] !== null) {
                            $refId = $cleanRow[$fkCol];
                            if (!isset($insertedIds[$parentTable][$refId])) {
                                if ($isNullable) {
                                    $cleanRow[$fkCol] = null;
                                } else {
                                    $skipOrphan = true;
                                    break;
                                }
                            }
                        }
                    }
                    if ($skipOrphan) {
                        continue;
                    }

                    foreach ($boolCols as $bCol) {
                        if (array_key_exists($bCol, $cleanRow) && $cleanRow[$bCol] !== null) {
                            $cleanRow[$bCol] = (bool)$cleanRow[$bCol];
                        }
                    }

                    if (isset($cleanRow['id'])) {
                        $insertedIds[$table][$cleanRow['id']] = true;
                    }
                    $normalizedRows[] = $cleanRow;
                }

                // Chunk inserts to stay well within PostgreSQL 65,535 parameter limit
                foreach (array_chunk($normalizedRows, 250) as $chunk) {
                    DB::table($table)->insert($chunk);
                }

                $count = count($normalizedRows);
                $totalInserted += $count;
                $this->line("  - {$table}: {$count} rows restored");

                if ($driver === 'pgsql' && isset($validColumns['id'])) {
                    DB::statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE((SELECT MAX(id) FROM \"{$table}\"), 1), (SELECT COUNT(*) > 0 FROM \"{$table}\"))");
                }
            }

            Schema::enableForeignKeyConstraints();
            DB::commit();

            $this->info("Snapshot restore completed successfully ({$totalInserted} total rows).");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            Schema::enableForeignKeyConstraints();
            $this->error('Snapshot restore failed: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
