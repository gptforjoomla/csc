<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

use Joomla\Database\DatabaseDriver;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

final class SchemaMigration
{
    private const REGIONS = [1 => 'Africa', 'Americas', 'Asia', 'Europe', 'Oceania', 'Polar'];
    private const SUBREGIONS = [
        1 => [1, 'Northern Africa'], [1, 'Middle Africa'], [1, 'Western Africa'], [1, 'Eastern Africa'],
        [1, 'Southern Africa'], [2, 'Northern America'], [2, 'Caribbean'], [2, 'South America'], [2, 'Central America'],
        [3, 'Central Asia'], [3, 'Western Asia'], [3, 'Eastern Asia'], [3, 'South-Eastern Asia'], [3, 'Southern Asia'],
        [4, 'Eastern Europe'], [4, 'Southern Europe'], [4, 'Western Europe'], [4, 'Northern Europe'],
        [5, 'Australia and New Zealand'], [5, 'Melanesia'], [5, 'Micronesia'], [5, 'Polynesia'],
    ];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** Replace a legacy catalogue by copying its records to the complete source schema by ID. */
    public function migrate(): void
    {
        $db = $this->db;
        $states = $db->getTableColumns($db->replacePrefix('#__csc_states'));
        if (isset($states['population_year']) && !isset($states['state'])) {
            return;
        }

        $tables = $db->getTableList();
        $available = [];
        $names = [];
        foreach (array_keys(Datasets::FIELDS) as $kind) {
            $name = Datasets::table($kind);
            if (in_array($db->replacePrefix($name . '_previous'), $tables, true)) {
                throw new \RuntimeException('A previous CSC migration backup still exists: ' . $name . '_previous');
            }
            $available[$kind] = in_array($db->replacePrefix($name), $tables, true);
            $names[$db->quoteName($name)] = $db->quoteName($name . '_upgrade');
        }

        foreach (Datasets::LEGACY_CATALOGUES as $kind) {
            if (!$available[$kind]) {
                throw new \RuntimeException('Expected an existing CSC table for ' . $kind . '.');
            }
        }

        $schema = file_get_contents(JPATH_ADMINISTRATOR . '/components/com_csc/sql/install.mysql.utf8.sql');
        if ($schema === false) {
            throw new \RuntimeException('Could not read the CSC installation schema.');
        }
        foreach (DatabaseDriver::splitSql(strtr($schema, $names)) as $statement) {
            if (trim($statement) !== '') {
                $this->execute($statement);
            }
        }

        $checks = (int) $db->setQuery('SELECT @@SESSION.foreign_key_checks')->loadResult();
        $this->execute('SET SESSION foreign_key_checks = 0');
        $db->transactionStart();
        try {
            foreach (array_reverse(array_keys(Datasets::FIELDS)) as $kind) {
                $this->execute('DELETE FROM ' . $db->quoteName(Datasets::table($kind) . '_upgrade'));
            }
            foreach (array_keys(Datasets::FIELDS) as $kind) {
                if ($available[$kind]) {
                    $this->copy($kind);
                }
                if ($kind === 'subregions') {
                    // Older catalogues store regions by name. Fill the missing reference IDs before copying countries.
                    $this->seedLegacyRegions();
                }
            }

            $db->transactionCommit();
        } catch (\Throwable $error) {
            $db->transactionRollback();
            throw $error;
        } finally {
            $this->execute('SET SESSION foreign_key_checks = ' . $checks);
        }

        $rename = [];
        foreach ($available as $kind => $exists) {
            $name = Datasets::table($kind);
            if ($exists) {
                $rename[] = $db->quoteName($name) . ' TO ' . $db->quoteName($name . '_previous');
            }
            $rename[] = $db->quoteName($name . '_upgrade') . ' TO ' . $db->quoteName($name);
        }
        $this->execute('RENAME TABLE ' . implode(', ', $rename));
        foreach (array_reverse($available, true) as $kind => $exists) {
            if ($exists) {
                $this->execute('DROP TABLE ' . $db->quoteName(Datasets::table($kind) . '_previous'));
            }
        }
    }

    private function seedLegacyRegions(): void
    {
        $db = $this->db;
        $regions = [];
        foreach (self::REGIONS as $id => $name) {
            $regions[] = '(' . $id . ', ' . $db->quote($name) . ')';
        }
        $subregions = [];
        foreach (self::SUBREGIONS as $id => [$region, $name]) {
            $subregions[] = '(' . $id . ', ' . $region . ', ' . $db->quote($name) . ')';
        }
        $this->execute('INSERT IGNORE INTO #__csc_regions_upgrade (id, name) VALUES ' . implode(', ', $regions));
        $this->execute('INSERT IGNORE INTO #__csc_subregions_upgrade (id, region_id, name) VALUES ' . implode(', ', $subregions));
    }

    private function copy(string $kind): void
    {
        $db = $this->db;
        $table = Datasets::table($kind);
        $old = $db->getTableColumns($db->replacePrefix($table));
        $target = $db->quoteName($table . '_upgrade');
        $from = $db->quoteName($table, 'a');
        $select = [];

        foreach (array_intersect_key(Datasets::FIELDS[$kind], $old) as $column => $type) {
            $field = $db->quoteName('a.' . $column);
            $select[$column] = match ($column) {
                'created_at' => "CASE WHEN CAST($field AS CHAR) LIKE '0000-%' THEN NULL ELSE $field END",
                'updated_at' => "CASE WHEN $field IS NULL OR CAST($field AS CHAR) LIKE '0000-%' THEN CURRENT_TIMESTAMP ELSE $field END",
                'flag' => "COALESCE($field, 1)",
                default => $field,
            };
        }

        if ($kind === 'cities' || $kind === 'counties') {
            if (isset($select['created_at'])) {
                $select['created_at'] = "COALESCE(" . $select['created_at'] . ", '2014-01-01 12:01:01')";
            }
        }
        if ($kind === 'postcodes' && isset($select['created_at'])) {
            $select['created_at'] = "COALESCE(" . $select['created_at'] . ", '2014-01-01 12:01:01')";
        }
        if ($kind === 'countries') {
            $subregion = isset($old['subregion_id']) ? 'a.subregion_id' : 'NULL';
            $region = isset($old['region_id']) ? 'a.region_id' : 'NULL';
            $subregionJoin = isset($old['subregion']) ? ' OR (a.subregion_id IS NULL AND s.name = a.subregion)' : '';
            $regionJoin = isset($old['region']) ? ' OR (a.region_id IS NULL AND r.name = a.region)' : '';
            if (!isset($old['subregion_id'])) {
                $subregionJoin = isset($old['subregion']) ? ' OR s.name = a.subregion' : '';
            }
            if (!isset($old['region_id'])) {
                $regionJoin = isset($old['region']) ? ' OR r.name = a.region' : '';
            }
            $from .= ' LEFT JOIN #__csc_subregions_upgrade s ON (s.id = ' . $subregion . $subregionJoin . ')'
                . ' LEFT JOIN #__csc_regions_upgrade r ON (r.id = COALESCE(' . $region . ', s.region_id)' . $regionJoin . ')';
            $select['region_id'] = 'COALESCE(' . $region . ', s.region_id, r.id)';
            $select['subregion_id'] = 'COALESCE(' . $subregion . ', s.id)';
            $select['region'] = isset($old['region']) ? 'a.region' : 'r.name';
            $select['subregion'] = isset($old['subregion']) ? 'a.subregion' : 's.name';
        } elseif ($kind === 'states' || $kind === 'cities') {
            if ($kind === 'cities') {
                $from .= ' LEFT JOIN #__csc_states_upgrade s ON s.id = a.state_id';
                $select['state_id'] = 'NULLIF(a.state_id, 0)';
                $select['country_id'] = 'COALESCE(a.country_id, s.country_id)';
                $code = isset($old['state_code']) ? 'NULLIF(a.state_code, \'\'), ' : '';
                $select['state_code'] = "IF(NULLIF(a.state_id, 0) IS NULL, NULL, COALESCE(" . $code . "s.iso2, ''))";
            }
            $from .= ' LEFT JOIN #__csc_countries_upgrade c ON c.id = ' . $select['country_id'];
            $select['country_code'] = isset($old['country_code']) ? "COALESCE(NULLIF(a.country_code, ''), c.iso2)" : 'c.iso2';
        }

        $this->execute('INSERT INTO ' . $target . ' (' . implode(', ', $db->quoteName(array_keys($select)))
            . ') SELECT ' . implode(', ', $select) . ' FROM ' . $from);
        $oldCount = $db->setQuery('SELECT COUNT(*) FROM ' . $db->quoteName($table))->loadResult();
        $newCount = $db->setQuery('SELECT COUNT(*) FROM ' . $target)->loadResult();
        if ((int) $oldCount !== (int) $newCount) {
            throw new \RuntimeException('The CSC migration did not preserve the record count for ' . $kind . '.');
        }

        if (isset($old['state']) && isset(Datasets::ITEM[$kind])) {
            $this->execute('INSERT IGNORE INTO #__csc_overrides (dataset, record_key, field, value, modified_by, modified_at)'
                . ' SELECT ' . $db->quote($kind) . ", CAST(id AS CHAR), 'state', '0', 0, UTC_TIMESTAMP()"
                . ' FROM ' . $db->quoteName($table) . ' WHERE state <> 1');
        }
    }

    private function execute(string $sql): void
    {
        $this->db->setQuery($sql)->execute();
    }
}
