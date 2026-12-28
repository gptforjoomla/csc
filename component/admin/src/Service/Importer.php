<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

final class Importer
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * Merge one release without deleting catalogue rows or assigning new IDs to existing locations.
     *
     * @param array<string,string> $files Uploaded JSON, CSV, or Gzip-compressed release files.
     */
    public function import(array $files): void
    {
        $staged = [];
        $locked = false;
        $checks = null;
        $db = $this->db;
        $lockName = "SHA2(CONCAT(DATABASE(), ':csc:', " . $db->quote($db->getPrefix()) . '), 256)';
        try {
            foreach (array_intersect_key(Datasets::FIELDS, Datasets::ALL) as $kind => $fields) {
                $destination = $db->quoteName(Datasets::table($kind));
                $stage = $db->quoteName('csc_import_' . $kind);
                $list = implode(', ', $db->quoteName(array_keys($fields)));
                $this->execute('CREATE TEMPORARY TABLE ' . $stage . ' AS SELECT ' . $list . ' FROM ' . $destination . ' WHERE 1=0');
                $staged[] = $stage;
                $this->execute('ALTER TABLE ' . $stage . ' ADD PRIMARY KEY (id), ADD supplied BIGINT UNSIGNED NOT NULL,'
                    . ' MODIFY updated_at DATETIME NULL, MODIFY flag TINYINT NULL'
                    . ($kind === 'cities' ? ', MODIFY created_at DATETIME NULL, MODIFY latitude DECIMAL(10,8) NULL, MODIFY longitude DECIMAL(11,8) NULL, MODIFY country_code CHAR(2) NULL' : '')
                    . ($kind === 'states' ? ', MODIFY country_code CHAR(2) NULL' : ''));
                $this->load($kind, $stage, $files[$kind], $fields);
            }

            // Serialize validation and merging so concurrent imports cannot make conflicting changes.
            $locked = (int) $db->setQuery('SELECT GET_LOCK(' . $lockName . ', 10)')->loadResult() === 1;
            if (!$locked) {
                throw new \RuntimeException('Another CSC import is in progress.');
            }
            $this->assertSnapshot();

            // The three-file export may link to counties supplied later by a full world dump.
            // Country and state relationships were already verified against this snapshot.
            $checks = (int) $db->setQuery('SELECT @@SESSION.foreign_key_checks')->loadResult();
            $this->execute('SET SESSION foreign_key_checks = 0');
            $db->transactionStart();
            try {
                $this->mergeRegions();
                foreach (array_intersect_key(Datasets::FIELDS, Datasets::ALL) as $kind => $fields) {
                    $this->merge($kind, array_keys($fields));
                }
                $db->transactionCommit();
            } catch (\Throwable $error) {
                $db->transactionRollback();
                throw $error;
            }
        } finally {
            try {
                if ($checks !== null) {
                    $this->execute('SET SESSION foreign_key_checks = ' . $checks);
                }
                foreach (array_reverse($staged) as $stage) {
                    $this->execute('DROP TEMPORARY TABLE IF EXISTS ' . $stage);
                }
            } finally {
                if ($locked) {
                    $db->setQuery('SELECT RELEASE_LOCK(' . $lockName . ')')->loadResult();
                }
            }
        }
    }

    private function load(string $kind, string $table, string $path, array $fields): void
    {
        $db = $this->db;
        $columns = $fields;
        $required = match ($kind) {
            'countries' => ['id', 'name', 'iso2'],
            'states' => ['id', 'name', 'country_id'],
            'cities' => ['id', 'name', 'country_id', 'state_id'],
        };
        $derived = match ($kind) {
            'countries' => [],
            'states' => ['country_name'],
            'cities' => ['country_name', 'state_name'],
        };
        $count = 0;
        $values = [];
        $prefix = 'INSERT INTO ' . $table . ' (' . implode(', ', $db->quoteName([...array_keys($columns), 'supplied'])) . ') VALUES ';
        $reader = new SnapshotReader();

        foreach ($reader->read($path) as $row) {
            if (++$count > 500000 || array_diff($required, array_keys($row)) !== []) {
                throw new \InvalidArgumentException('Invalid or oversized ' . $kind . ' data file.');
            }

            $unknown = array_diff(array_keys($row), array_keys($columns), $derived);
            if ($unknown !== []) {
                throw new \InvalidArgumentException('Unsupported ' . $kind . ' fields: ' . implode(', ', $unknown) . '.');
            }

            $present = 0;
            $valuesForRow = [];
            foreach ($columns as $column => $type) {
                $value = SourceValue::normalize($row[$column] ?? null, $type, $kind, $count, $column);
                if (in_array($column, $required, true) && $column !== 'state_id' && $value === null) {
                    throw new \InvalidArgumentException(sprintf('%s record %d is missing %s.', $kind, $count, $column));
                }
                $valuesForRow[] = $value === null ? 'NULL' : $db->quote($value);
            }

            // The mask distinguishes an omitted source field from an explicit null in JSON or CSV.
            foreach (array_keys($fields) as $index => $column) {
                if (array_key_exists($column, $row)) {
                    $present |= 1 << $index;
                }
            }
            $valuesForRow[] = (string) $present;
            $values[] = '(' . implode(',', $valuesForRow) . ')';

            if (count($values) === 200) {
                $this->execute($prefix . implode(',', $values));
                $values = [];
            }
        }

        if ($count === 0) {
            throw new \InvalidArgumentException('Empty dataset: ' . $kind . '.');
        }
        if ($values !== []) {
            $this->execute($prefix . implode(',', $values));
        }
    }

    private function assertSnapshot(): void
    {
        $db = $this->db;
        $rules = [
            'duplicate country code' => 'SELECT MIN(id) FROM csc_import_countries GROUP BY iso2 HAVING COUNT(*) > 1 LIMIT 1',
            'country region' => 'SELECT id FROM csc_import_countries WHERE (region IS NOT NULL AND region_id IS NULL) OR (subregion IS NOT NULL AND subregion_id IS NULL) LIMIT 1',
            'conflicting region names' => 'SELECT MIN(id) FROM csc_import_countries WHERE region_id IS NOT NULL GROUP BY region_id HAVING COUNT(DISTINCT BINARY region) > 1 LIMIT 1',
            'conflicting subregions' => 'SELECT MIN(id) FROM csc_import_countries WHERE subregion_id IS NOT NULL GROUP BY subregion_id HAVING COUNT(DISTINCT BINARY subregion) > 1 OR COUNT(DISTINCT region_id) > 1 LIMIT 1',
            'state country' => 'SELECT s.id FROM csc_import_states s LEFT JOIN csc_import_countries c ON c.id = s.country_id'
                . ' WHERE c.id IS NULL OR (s.country_code IS NOT NULL AND s.country_code <> c.iso2) LIMIT 1',
            'city parents' => 'SELECT z.id FROM csc_import_cities z LEFT JOIN csc_import_countries c ON c.id = z.country_id'
                . ' LEFT JOIN csc_import_states s ON s.id = z.state_id AND s.country_id = z.country_id'
                . ' WHERE c.id IS NULL OR (z.country_code IS NOT NULL AND z.country_code <> c.iso2)'
                . ' OR (z.state_id IS NOT NULL AND (s.id IS NULL OR (z.state_code IS NOT NULL AND NOT (z.state_code <=> s.iso2)))) LIMIT 1',
            'reassigned country' => 'SELECT n.id FROM csc_import_countries n JOIN #__csc_countries o ON n.id = o.id OR n.iso2 = o.iso2'
                . ' WHERE n.id <> o.id OR n.iso2 <> o.iso2 LIMIT 1',
            'reassigned state' => 'SELECT n.id FROM csc_import_states n JOIN #__csc_states o ON n.id = o.id WHERE n.country_id <> o.country_id LIMIT 1',
            'reassigned city' => 'SELECT n.id FROM csc_import_cities n JOIN #__csc_cities o ON n.id = o.id'
                . ' WHERE n.country_id <> o.country_id OR NOT (n.state_id <=> o.state_id) LIMIT 1',
        ];

        foreach ($rules as $constraint => $query) {
            $id = $db->setQuery($query)->loadResult();
            if ($id !== null) {
                throw new \InvalidArgumentException(sprintf('Record %s conflicts with the %s relationship.', $id, $constraint));
            }
        }
    }

    private function mergeRegions(): void
    {
        $this->execute('INSERT INTO #__csc_regions (id, name) SELECT region_id, MAX(region) FROM csc_import_countries'
            . ' WHERE region_id IS NOT NULL AND region IS NOT NULL GROUP BY region_id ON DUPLICATE KEY UPDATE name = VALUES(name)');
        $this->execute('INSERT INTO #__csc_subregions (id, region_id, name) SELECT subregion_id, MAX(region_id), MAX(subregion)'
            . ' FROM csc_import_countries WHERE subregion_id IS NOT NULL AND subregion IS NOT NULL GROUP BY subregion_id'
            . ' ON DUPLICATE KEY UPDATE region_id = COALESCE(VALUES(region_id), region_id), name = VALUES(name)');
    }

    private function merge(string $kind, array $columns): void
    {
        $db = $this->db;
        $table = $db->quoteName(Datasets::table($kind));
        $stage = $db->quoteName('csc_import_' . $kind);
        $immutable = match ($kind) {
            'countries' => ['id', 'iso2'],
            'states' => ['id', 'country_id'],
            'cities' => ['id', 'country_id', 'state_id'],
        };
        $joins = match ($kind) {
            'states' => ' JOIN csc_import_countries c ON c.id = n.country_id',
            'cities' => ' JOIN csc_import_countries c ON c.id = n.country_id LEFT JOIN csc_import_states s ON s.id = n.state_id',
            default => '',
        };
        $assignments = [];
        $select = [];
        foreach ($columns as $index => $column) {
            $key = $db->quoteName($column);
            $expression = match (true) {
                $column === 'country_code' => 'COALESCE(n.country_code, c.iso2)',
                $column === 'state_code' => "IF(n.state_id IS NULL, NULL, COALESCE(n.state_code, s.iso2, ''))",
                $column === 'updated_at' => 'COALESCE(n.updated_at, CURRENT_TIMESTAMP)',
                $column === 'flag' => 'COALESCE(n.flag, 1)',
                $kind === 'cities' && $column === 'created_at' => "COALESCE(n.created_at, '2014-01-01 12:01:01')",
                default => 'n.' . $key,
            };

            $select[] = $expression;
            if (!in_array($column, $immutable, true)) {
                $assignments[] = 'o.' . $key . ' = IF(n.supplied & ' . (1 << $index) . ', ' . $expression . ', o.' . $key . ')';
            }
        }

        $this->execute('UPDATE ' . $table . ' o JOIN ' . $stage . ' n ON n.id = o.id' . $joins . ' SET ' . implode(', ', $assignments));
        $this->execute('INSERT INTO ' . $table . ' (' . implode(', ', $db->quoteName($columns)) . ') SELECT '
            . implode(', ', $select) . ' FROM ' . $stage . ' n' . $joins . ' LEFT JOIN ' . $table . ' o ON n.id = o.id WHERE o.id IS NULL');
    }

    private function execute(string $query): void
    {
        $this->db->setQuery($query)->execute();
    }
}
