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
        'states' => ['country_id' => 'countries'],
        'counties' => ['country_id' => 'countries', 'parent_id' => 'counties', 'state_id' => 'states'],
        'county_states' => ['county_id' => 'counties', 'state_id' => 'states'],
        'cities' => ['county_id' => 'counties', 'state_id' => 'states', 'country_id' => 'countries'],
        'postcodes' => ['city_id' => 'cities', 'country_id' => 'countries', 'state_id' => 'states'],
    ];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** Import all eight source tables, retaining existing IDs and independently stored local overrides. */
    public function import(string $path): void
    {
        $db = $this->db;
        $lockName = "SHA2(CONCAT(DATABASE(), ':csc:', " . $db->quote($db->getPrefix()) . '), 256)';
        $locked = (int) $db->setQuery('SELECT GET_LOCK(' . $lockName . ', 10)')->loadResult() === 1;
        if (!$locked) {
            throw new \RuntimeException('Another CSC import is in progress.');
        }

        $staged = [];
        $checks = (int) $db->setQuery('SELECT @@SESSION.foreign_key_checks')->loadResult();
        $zone = (string) $db->setQuery('SELECT @@SESSION.time_zone')->loadResult();
        try {
            $this->execute("SET SESSION time_zone = '+00:00'");
            foreach (array_keys(Datasets::FIELDS) as $kind) {
                $this->execute('CREATE TEMPORARY TABLE ' . $db->quoteName('csc_world_' . $kind)
                    . ' LIKE ' . $db->quoteName(Datasets::table($kind)));
                $staged[] = $kind;
            }
            $this->load($path);
            $this->validate();

            // Counties can reference another county whose row arrives later in the same snapshot.
            // Every foreign-key target was checked in staging, including those self-references.
            $this->execute('SET SESSION foreign_key_checks = 0');
            $db->transactionStart();
            try {
                foreach (Datasets::FIELDS as $kind => $fields) {
                    $columns = $db->quoteName(array_keys($fields));
                    $update = array_diff(array_keys($fields), Datasets::keys($kind));
                    if ($kind === 'county_states') {
                        $this->execute('DELETE FROM #__csc_county_states WHERE county_id IN (SELECT id FROM csc_world_counties)');
                        $update = ['state_id'];
                    }
                    $updates = array_map(fn (string $field): string => $db->quoteName($field) . ' = VALUES(' . $db->quoteName($field) . ')', $update);
                    $this->execute('INSERT INTO ' . $db->quoteName(Datasets::table($kind)) . ' (' . implode(', ', $columns)
                        . ') SELECT ' . implode(', ', $columns) . ' FROM ' . $db->quoteName('csc_world_' . $kind)
                        . ' ON DUPLICATE KEY UPDATE ' . implode(', ', $updates));
                }
                $db->transactionCommit();
            } catch (\Throwable $error) {
                $db->transactionRollback();
                throw $error;
            }
        } finally {
            try {
                $this->execute('SET SESSION foreign_key_checks = ' . $checks);
                $this->execute('SET SESSION time_zone = ' . $db->quote($zone));
                foreach ($staged as $kind) {
                    $this->execute('DROP TEMPORARY TABLE IF EXISTS ' . $db->quoteName('csc_world_' . $kind));
                }
            } finally {
                $db->setQuery('SELECT RELEASE_LOCK(' . $lockName . ')')->loadResult();
            }
        }
    }

    private function load(string $path): void
    {
        $db = $this->db;
        $counts = array_fill_keys(array_keys(Datasets::FIELDS), 0);
        $rows = [];
        $size = 0;
        $prefix = '';
        $seen = [];
        $reader = new WorldDumpReader();

        foreach ($reader->read($path) as [$kind, $columns, $tuple]) {
            if (++$counts[$kind] > 2000000) {
                throw new \InvalidArgumentException('The world SQL dump exceeds the supported row count.');
            }
            $signature = $kind . ':' . implode(',', $columns);
            $target = $seen[$signature] ??= 'INSERT INTO ' . $db->quoteName('csc_world_' . $kind)
                . ' (' . implode(', ', $db->quoteName($columns)) . ') VALUES ';
            if ($rows && ($target !== $prefix || $size + strlen($tuple) > 524288)) {
                $this->execute($prefix . implode(',', $rows));
                $rows = [];
                $size = 0;
            }
            $prefix = $target;
            $rows[] = $tuple;
            $size += strlen($tuple);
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
                if ($missing) {
                    throw new \InvalidArgumentException('The world SQL dump has an invalid ' . $kind . '.' . $field . ' reference.');
                }
            }
        }

        $conflict = $db->setQuery('SELECT n.id FROM csc_world_countries n JOIN #__csc_countries o'
            . ' ON n.id = o.id OR (n.iso2 IS NOT NULL AND n.iso2 = o.iso2)'
            . ' WHERE n.id <> o.id OR NOT (n.iso2 <=> o.iso2) LIMIT 1')->loadResult();
        if ($conflict !== null) {
            throw new \InvalidArgumentException('The imported country code conflicts with existing ID ' . $conflict . '.');
        }
    }

    private function execute(string $sql): void
    {
        $this->db->setQuery($sql)->execute();
    }
}
