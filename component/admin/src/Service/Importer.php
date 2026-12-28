<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

/**
 * Merge a versioned upstream CSV snapshot without replacing the Joomla tables.
 */
final class Importer
{
    private const COLUMNS = [
        'countries' => ['id', 'name', 'native', 'iso2', 'iso3'],
        'states' => ['id', 'name', 'native', 'country_id', 'country_code', 'iso2'],
        'cities' => ['id', 'name', 'native', 'country_id', 'country_code', 'state_id', 'state_code', 'latitude', 'longitude'],
    ];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** @param array<string,string> Uploaded CSC CSV or CSV.GZ file paths. */
    public function import(array $files): void
    {
        $staged = [];
        $locked = false;
        $lockName = "SHA2(CONCAT(DATABASE(), ':csc:', " . $this->db->quote($this->db->getPrefix()) . '), 256)';
        try {
            foreach (self::COLUMNS as $kind => $columns) {
                $destination = $this->db->quoteName(Datasets::table($kind));
                $stage = $this->db->quoteName('csc_import_' . $kind);
                $list = implode(', ', $this->db->quoteName($columns));
                $this->execute('CREATE TEMPORARY TABLE ' . $stage . ' AS SELECT ' . $list . ' FROM ' . $destination . ' WHERE 1=0');
                $staged[] = $stage;
                $this->execute('ALTER TABLE ' . $stage . ' ADD PRIMARY KEY (id)');
                $this->load($kind, $stage, $files[$kind], $columns);
            }

            // Serialize validation and merging so concurrent imports cannot reassign the same IDs.
            $locked = (int) $this->db->setQuery('SELECT GET_LOCK(' . $lockName . ', 10)')->loadResult() === 1;
            if (!$locked) {
                throw new \RuntimeException('Another CSC import is in progress.');
            }
            $this->assertSnapshot();
            $this->db->transactionStart();
            try {
                foreach (self::COLUMNS as $kind => $columns) {
                    $this->merge($kind, $columns);
                }
                $this->db->transactionCommit();
            } catch (\Throwable $exception) {
                $this->db->transactionRollback();
                throw $exception;
            }
        } finally {
            try {
                foreach (array_reverse($staged) as $stage) {
                    $this->execute('DROP TEMPORARY TABLE IF EXISTS ' . $stage);
                }
            } finally {
                if ($locked) {
                    $this->db->setQuery('SELECT RELEASE_LOCK(' . $lockName . ')')->loadResult();
                }
            }
        }
    }

    private function load(string $kind, string $table, string $path, array $columns): void
    {
        $magic = file_get_contents($path, false, null, 0, 2);
        $handle = fopen($magic === "\x1f\x8b" ? 'compress.zlib://' . $path : $path, 'rb');
        if (!$handle) {
            throw new \InvalidArgumentException('Cannot open ' . $kind . ' CSV.');
        }

        try {
            $head = fgetcsv($handle, 1048576, ',', '"', '');
            if (!is_array($head)) {
                throw new \InvalidArgumentException('Missing CSV header for ' . $kind . '.');
            }
            $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $head[0]);
            $headers = array_flip($head);
            $required = array_diff($columns, ['native', 'latitude', 'longitude', 'state_code']);
            if ($kind === 'states') {
                $required = array_diff($required, ['iso2']);
            }

            if (array_diff($required, array_keys($headers)) !== []) {
                throw new \InvalidArgumentException('Missing required CSV columns for ' . $kind . '.');
            }

            $count = 0;
            $values = [];
            $prefix = 'INSERT INTO ' . $table . ' (' . implode(', ', $this->db->quoteName($columns)) . ') VALUES ';
            while (($row = fgetcsv($handle, 1048576, ',', '"', '')) !== false) {
                if ($row === [null]) {
                    continue;
                }

                if (++$count > 500000 || count($row) !== count($head)) {
                    throw new \InvalidArgumentException('Invalid CSV row in ' . $kind . '.');
                }

                $result = [];
                foreach ($columns as $column) {
                    $value = trim((string) ($row[$headers[$column] ?? -1] ?? ''));
                    $result[] = $this->db->quote($this->validate($kind, $column, $value, $count));
                }
                $values[] = '(' . implode(',', $result) . ')';
                if (count($values) === 300) {
                    $this->execute($prefix . implode(',', $values));
                    $values = [];
                }
            }

            if ($count === 0) {
                throw new \InvalidArgumentException('Empty CSV for ' . $kind . '.');
            }
            if ($values !== []) {
                $this->execute($prefix . implode(',', $values));
            }
        } finally {
            fclose($handle);
        }
    }

    private function validate(string $kind, string $column, string $value, int $line): string
    {
        $valid = match ($column) {
            'id', 'country_id' => ctype_digit($value) && (int) $value > 0 && (int) $value <= 16777215,
            'state_id' => $value === '' || (ctype_digit($value) && (int) $value <= 16777215),
            'country_code' => (bool) preg_match('/^[A-Z]{2}$/D', $value),
            'iso2' => $kind !== 'countries' || (bool) preg_match('/^[A-Z]{2}$/D', $value),
            'iso3' => (bool) preg_match('/^[A-Z]{3}$/D', $value),
            'latitude' => $value === '' || (is_numeric($value) && abs((float) $value) <= 90),
            'longitude' => $value === '' || (is_numeric($value) && abs((float) $value) <= 180),
            'name' => $value !== '' && mb_strlen($value) <= ($kind === 'countries' ? 100 : 255),
            default => mb_strlen($value) <= 255,
        };

        if (!$valid) {
            throw new \InvalidArgumentException(sprintf('%s row %d has an invalid %s value.', $kind, $line + 1, $column));
        }

        if (in_array($column, ['latitude', 'longitude'], true)) {
            return $value === '' ? '0' : number_format((float) $value, 8, '.', '');
        }
        if ($column === 'state_id' && $value === '') {
            return '0';
        }

        return $value;
    }

    private function assertSnapshot(): void
    {
        $db = $this->db;
        $rules = [
            'SELECT 1 FROM csc_import_countries GROUP BY iso2 HAVING COUNT(*) > 1 LIMIT 1',
            'SELECT 1 FROM csc_import_states s LEFT JOIN csc_import_countries c ON c.id=s.country_id AND c.iso2=s.country_code WHERE c.id IS NULL LIMIT 1',
            'SELECT 1 FROM csc_import_cities t LEFT JOIN csc_import_countries c ON c.id=t.country_id AND c.iso2=t.country_code LEFT JOIN csc_import_states s ON s.id=t.state_id AND s.country_id=t.country_id WHERE c.id IS NULL OR (t.state_id<>0 AND s.id IS NULL) LIMIT 1',
            'SELECT 1 FROM csc_import_countries n JOIN ' . $db->quoteName(Datasets::table('countries')) . ' o ON (n.id=o.id OR n.iso2=o.iso2) WHERE n.id<>o.id OR n.iso2<>o.iso2 LIMIT 1',
            'SELECT 1 FROM csc_import_states n JOIN ' . $db->quoteName(Datasets::table('states')) . ' o ON n.id=o.id WHERE n.country_id<>o.country_id OR n.country_code<>o.country_code LIMIT 1',
            'SELECT 1 FROM csc_import_cities n JOIN ' . $db->quoteName(Datasets::table('cities')) . ' o ON n.id=o.id WHERE n.country_id<>o.country_id OR n.state_id<>o.state_id LIMIT 1',
        ];

        foreach ($rules as $query) {
            if ($db->setQuery($query)->loadResult()) {
                throw new \InvalidArgumentException('Check the country and state relationships and resolve any reassigned identifiers before importing.');
            }
        }
    }

    private function merge(string $kind, array $columns): void
    {
        $db = $this->db;
        $table = $db->quoteName(Datasets::table($kind));
        $stage = $db->quoteName('csc_import_' . $kind);

        $data = array_diff($columns, ['id', 'iso2', 'iso3', 'country_id', 'country_code', 'state_id']);
        if ($kind === 'states') {
            $data[] = 'iso2';
        }
        $assignments = array_map(fn (string $column): string => 'o.' . $db->quoteName($column) . '=n.' . $db->quoteName($column), $data);
        $this->execute('UPDATE ' . $table . ' o JOIN ' . $stage . ' n ON n.id=o.id SET ' . implode(',', $assignments));

        $dest = $db->quoteName($columns);
        $select = $db->quoteName($columns);
        foreach (array_keys($select) as $index) {
            $select[$index] = 'n.' . $select[$index];
        }
        foreach (['checked_out_time', 'created_at', 'updated_at'] as $date) {
            $dest[] = $db->quoteName($date);
            $select[] = 'CURRENT_TIMESTAMP';
        }

        // Versions 3.0.0 and 6.0.0 use different types for the city editor column.
        if ($kind === 'cities') {
            $legacyType = $db->getTableColumns($db->replacePrefix(Datasets::table($kind)))['updated_by'] ?? '';
            if (str_starts_with($legacyType, 'datetime')) {
                $dest[] = $db->quoteName('updated_by');
                $select[] = 'CURRENT_TIMESTAMP';
            }
        }

        $this->execute('INSERT INTO ' . $table . ' (' . implode(',', $dest) . ') SELECT '
            . implode(',', $select) . ' FROM ' . $stage . ' n LEFT JOIN ' . $table . ' o ON n.id=o.id WHERE o.id IS NULL');
    }

    private function execute(string $query): void
    {
        $this->db->setQuery($query)->execute();
    }
}
