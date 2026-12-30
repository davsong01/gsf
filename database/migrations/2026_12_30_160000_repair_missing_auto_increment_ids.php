<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $columns = DB::select(<<<'SQL'
            SELECT TABLE_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY, EXTRA
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND COLUMN_NAME = 'id'
              AND LOCATE('auto_increment', EXTRA) = 0
            ORDER BY TABLE_NAME
        SQL);

        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $originalSqlMode = $connection->selectOne('SELECT @@SESSION.sql_mode AS sql_mode')->sql_mode;
        $relaxedSqlMode = implode(',', array_diff(
            explode(',', $originalSqlMode ?? ''),
            ['STRICT_TRANS_TABLES', 'STRICT_ALL_TABLES', 'NO_ZERO_DATE', 'NO_ZERO_IN_DATE']
        ));

        try {
            $connection->statement('SET SESSION sql_mode = ' . $pdo->quote($relaxedSqlMode));

            foreach ($columns as $column) {
                $table = str_replace('`', '``', $column->TABLE_NAME);
                $stats = DB::selectOne("SELECT COUNT(id) AS non_null, COUNT(DISTINCT id) AS distinct_ids, MAX(id) AS max_id FROM `{$table}`");

                if ($stats->non_null != $stats->distinct_ids) {
                    throw new \RuntimeException("Cannot repair {$column->TABLE_NAME}.id because its non-null values are duplicated.");
                }

                $nullCount = DB::table($column->TABLE_NAME)->whereNull('id')->count();
                $nextId = (int) $stats->max_id + 1;

                for ($i = 0; $i < $nullCount; $i++) {
                    $updated = $connection->update("UPDATE `{$table}` SET `id` = ? WHERE `id` IS NULL LIMIT 1", [$nextId++]);
                    if ($updated !== 1) {
                        throw new \RuntimeException("Could not assign an ID to a row in {$column->TABLE_NAME}.");
                    }
                }

                $type = $column->COLUMN_TYPE;
                $primaryKey = $column->COLUMN_KEY === 'PRI' ? '' : ', ADD PRIMARY KEY (`id`)';

                $connection->statement("ALTER TABLE `{$table}` MODIFY `id` {$type} NOT NULL AUTO_INCREMENT{$primaryKey}");
            }
        } finally {
            $connection->statement('SET SESSION sql_mode = ' . $pdo->quote($originalSqlMode ?? ''));
        }
    }

    public function down(): void
    {
        // Keep repaired primary keys and auto-increment behavior in place.
    }
};
