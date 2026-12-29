<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

final class WorldImporter
{
    private const REFERENCES = [
        'subregions' => ['region_id' => 'regions'],
        'countries' => ['region_id' => 'regions', 'subregion_id' => 'subregions'],
        'states' => ['country_id' => 'countries', 'parent_id' => 'states'],
        'counties' => ['country_id' => 'countries', 'parent_id' => 'counties', 'state_id' => 'states'],
        'county_states' => ['county_id' => 'counties', 'state_id' => 'states'],
        'cities' => ['county_id' => 'counties', 'state_id' => 'states', 'country_id' => 'countries', 'parent_id' => 'cities'],
        'postcodes' => ['city_id' => 'cities', 'country_id' => 'countries', 'state_id' => 'states'],
    ];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * Replace the reference snapshot in one InnoDB transaction and preserve local overrides.
     *
     * @param string $path Local plain or gzipped MySQL export.
     * @param callable(string, int): void $progress Reports phases and staged rows outside the transaction.
     * @param callable(int): void $applied Records success using the same database transaction.
     * @throws \Throwable If the export cannot be read, validated, or applied.
     */
    public function import(string $path, callable $progress, callable $applied): void
    {
        $db = $this->db;
        $lockName = "SHA2(CONCAT(DATABASE(), ':csc:', " . $db->quote($db->getPrefix()) . '), 256)';
        if ((int) $db->setQuery('SELECT GET_LOCK(' . $lockName . ', 10)')->loadResult() !== 1) {
            throw new \RuntimeException('Another CSC import is in progress.');
        }

        $staged = [];
        $session = [];
        try {
            $session = $db->setQuery('SELECT @@SESSION.foreign_key_checks AS checks, @@SESSION.time_zone AS zone,'
                . ' @@SESSION.sql_mode AS mode, @@SESSION.max_allowed_packet AS packet')->loadAssoc();
            $this->assertReplaceableTables();
            $this->execute("SET SESSION time_zone = '+00:00'");
            // Strict mode rejects out-of-range values and oversized text instead of coercing them.
            $modes = array_unique([...explode(',', $session['mode']), 'STRICT_ALL_TABLES', 'NO_AUTO_VALUE_ON_ZERO']);
            $this->execute('SET SESSION sql_mode = ' . $db->quote(implode(',', array_filter($modes))));
            foreach (array_keys(Datasets::FIELDS) as $kind) {
                $table = $db->quoteName(Datasets::table($kind));
                $stage = $db->quoteName('csc_world_' . $kind);
                $this->execute('CREATE TEMPORARY TABLE ' . $stage . ' LIKE ' . $table);
                $staged[] = $kind;
                // Staging needs primary and unique keys for validation. Keep other indexes only on the live tables.
                $indexes = $db->setQuery('SHOW INDEX FROM ' . $table . ' WHERE Non_unique = 1')->loadAssocList('Key_name');
                if ($indexes !== []) {
                    $drops = array_map(fn (string $name): string => 'DROP INDEX ' . $db->quoteName($name), array_keys($indexes));
                    $this->execute('ALTER TABLE ' . $stage . ' ' . implode(', ', $drops));
                }
            }
            $rows = $this->load($path, min(1048576, (int) $session['packet'] - 4096), $progress);
            $progress('validating', $rows);
            $this->validate();

            $progress('applying', $rows);
            // The complete snapshot was checked in staging, including forward references.
            $this->execute('SET SESSION foreign_key_checks = 0');
            $db->transactionStart();
            try {
                foreach (array_reverse($staged) as $kind) {
                    $this->execute('DELETE FROM ' . $db->quoteName(Datasets::table($kind)));
                }
                foreach (Datasets::FIELDS as $kind => $fields) {
                    $columns = implode(', ', $db->quoteName(array_keys($fields)));
                    $this->execute('INSERT INTO ' . $db->quoteName(Datasets::table($kind)) . ' (' . $columns
                        . ') SELECT ' . $columns . ' FROM ' . $db->quoteName('csc_world_' . $kind));
                }
                $applied($rows);
                $db->transactionCommit();
            } catch (\Throwable $error) {
                $db->transactionRollback();
                throw $error;
            }
        } finally {
            try {
                if ($session) {
                    $this->execute('SET SESSION foreign_key_checks = ' . (int) $session['checks']
                        . ', SESSION time_zone = ' . $db->quote($session['zone'])
                        . ', SESSION sql_mode = ' . $db->quote($session['mode']));
                }
                foreach ($staged as $kind) {
                    $this->execute('DROP TEMPORARY TABLE IF EXISTS ' . $db->quoteName('csc_world_' . $kind));
                }
            } finally {
                $db->setQuery('SELECT RELEASE_LOCK(' . $lockName . ')')->loadResult();
            }
        }
    }

    /**
     * Check transaction support and protect database-level references owned by other extensions.
     *
     * @throws \RuntimeException If the reference tables cannot be replaced atomically.
     */
    private function assertReplaceableTables(): void
    {
        $db = $this->db;
        $tables = array_map(fn (string $kind): string => $db->quote($db->replacePrefix(Datasets::table($kind))), array_keys(Datasets::FIELDS));
        $names = implode(', ', $tables);
        $guarded = $names . ', ' . $db->quote($db->replacePrefix(ImportQueue::TABLE));
        $engineCount = (int) $db->setQuery('SELECT COUNT(*) FROM information_schema.TABLES'
            . ' WHERE TABLE_SCHEMA = DATABASE() AND ENGINE = ' . $db->quote('InnoDB')
            . ' AND TABLE_NAME IN (' . $guarded . ')')->loadResult();
        if ($engineCount !== count($tables) + 1) {
            throw new \RuntimeException('CSC reference and queue tables must use InnoDB for an atomic import.');
        }
        $external = $db->setQuery('SELECT TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE'
            . ' WHERE REFERENCED_TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IN (' . $names . ')'
            . ' AND (TABLE_SCHEMA <> DATABASE() OR TABLE_NAME NOT IN (' . $names . ')) LIMIT 1')->loadResult();
        if ($external !== null) {
            throw new \RuntimeException('An external database foreign key references the CSC catalogue: ' . $external);
        }
    }

    /**
     * Stream validated rows into database-sized batches, keeping memory bounded.
     *
     * @param string $path Local export.
     * @param int $batchBytes Maximum size of accumulated tuples before flushing.
     * @param callable(string, int): void $progress Reports staged rows periodically.
     * @return int Number of source rows.
     * @throws \Throwable If the file is incomplete or a batch cannot be inserted.
     */
    private function load(string $path, int $batchBytes, callable $progress): int
    {
        $db = $this->db;
        $counts = array_fill_keys(array_keys(Datasets::FIELDS), 0);
        $rows = [];
        $size = 0;
        $prefix = '';
        $targets = [];
        $total = 0;
        $lastUpdate = microtime(true);
        $progress('staging', 0);
        $reader = new WorldDumpReader();

        foreach ($reader->read($path) as [$kind, $columns, $tuple]) {
            if (++$counts[$kind] > 2000000) {
                throw new \InvalidArgumentException('The world SQL dump exceeds the supported row count.');
            }
            $signature = $kind . ':' . implode(',', $columns);
            $target = $targets[$signature] ??= 'INSERT INTO ' . $db->quoteName('csc_world_' . $kind)
                . ' (' . implode(', ', $db->quoteName($columns)) . ') VALUES ';
            $bytes = strlen($tuple) + 1;
            if ($rows && ($target !== $prefix || $size + $bytes > $batchBytes)) {
                $this->execute($prefix . implode(',', $rows));
                $rows = [];
                $size = 0;
            }
            $prefix = $target;
            $rows[] = $tuple;
            $size += $bytes;
            if (++$total % 4096 === 0 && microtime(true) - $lastUpdate >= 1.0) {
                $progress('staging', $total - count($rows));
                $lastUpdate = microtime(true);
            }
        }

        if ($rows) {
            $this->execute($prefix . implode(',', $rows));
        }

        // A release can have zero rows in the county-to-state association table.
        foreach ($counts as $kind => $count) {
            if ($count === 0 && $kind !== 'county_states') {
                throw new \InvalidArgumentException('The world SQL dump is missing ' . $kind . ' data.');
            }
        }

        return $total;
    }

    private function validate(): void
    {
        $db = $this->db;
        foreach (self::REFERENCES as $kind => $fields) {
            foreach ($fields as $field => $parent) {
                $child = $db->quoteName('csc_world_' . $kind, 'a');
                $reference = $db->quoteName('csc_world_' . $parent, 'b');
                $column = $db->quoteName('a.' . $field);
                $missing = $db->setQuery('SELECT 1 FROM ' . $child . ' LEFT JOIN ' . $reference
                    . ' ON b.id = ' . $column . ' WHERE ' . $column . ' IS NOT NULL AND b.id IS NULL LIMIT 1')->loadResult();
                if ($missing !== null) {
                    throw new \InvalidArgumentException('The world SQL dump has an invalid ' . $kind . '.' . $field . ' reference.');
                }
            }
        }
    }

    private function execute(string $sql): void
    {
        $this->db->setQuery($sql)->execute();
    }
}
