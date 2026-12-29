<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

final class Datasets
{
    /** The three independent uploads accepted by the JSON and CSV importer. */
    public const ALL = [
        'countries' => 'COM_CSC_COUNTRIES',
        'states' => 'COM_CSC_STATES',
        'cities' => 'COM_CSC_CITIES',
    ];

    public const LABELS = [
        'regions' => 'COM_CSC_REGIONS',
        'subregions' => 'COM_CSC_SUBREGIONS',
        'countries' => 'COM_CSC_COUNTRIES',
        'states' => 'COM_CSC_STATES',
        'counties' => 'COM_CSC_COUNTIES',
        'cities' => 'COM_CSC_CITIES',
        'postcodes' => 'COM_CSC_POSTCODES',
    ];

    public const ITEM = [
        'regions' => 'region',
        'subregions' => 'subregion',
        'countries' => 'country',
        'states' => 'state',
        'counties' => 'county',
        'cities' => 'city',
        'postcodes' => 'postcode',
    ];

    public const FEATURED = ['countries', 'states', 'cities'];

    // The dependency order also determines the order of writes during a full import.
    public const FIELDS = [
        'regions' => [
            'id' => 'id', 'name' => 'text:100', 'translations' => 'json', 'created_at' => 'date',
            'updated_at' => 'date', 'flag' => 'flag', 'wikiDataId' => 'text',
        ],
        'subregions' => [
            'id' => 'id', 'name' => 'text:100', 'translations' => 'json', 'region_id' => 'id',
            'created_at' => 'date', 'updated_at' => 'date', 'flag' => 'flag', 'wikiDataId' => 'text',
        ],
        'countries' => [
            'id' => 'id', 'name' => 'text:100', 'iso3' => 'iso3', 'numeric_code' => 'numeric_code', 'iso2' => 'iso2',
            'phonecode' => 'text', 'capital' => 'text', 'currency' => 'text', 'currency_name' => 'text',
            'currency_symbol' => 'text', 'tld' => 'text', 'native' => 'text', 'population' => 'bigint',
            'gdp' => 'bigint', 'region' => 'text', 'region_id' => 'id', 'subregion' => 'text',
            'subregion_id' => 'id', 'nationality' => 'text', 'area_sq_km' => 'decimal',
            'postal_code_format' => 'text', 'postal_code_regex' => 'text', 'timezones' => 'json',
            'translations' => 'json', 'latitude' => 'latitude', 'longitude' => 'longitude', 'emoji' => 'text:191',
            'emojiU' => 'text:191', 'created_at' => 'date', 'updated_at' => 'date', 'flag' => 'flag',
            'wikiDataId' => 'text',
        ],
        'states' => [
            'id' => 'id', 'name' => 'text', 'country_id' => 'id', 'country_code' => 'iso2', 'fips_code' => 'text',
            'iso2' => 'text', 'iso3166_2' => 'text:10', 'type' => 'text:191', 'type_local' => 'text:191',
            'level' => 'int', 'parent_id' => 'id', 'native' => 'text', 'latitude' => 'latitude',
            'longitude' => 'longitude', 'timezone' => 'text', 'translations' => 'json', 'created_at' => 'date',
            'updated_at' => 'date', 'flag' => 'flag', 'wikiDataId' => 'text', 'population' => 'text',
            'population_year' => 'smallint',
        ],
        'counties' => [
            'id' => 'id', 'name' => 'text', 'state_id' => 'id', 'state_code' => 'text', 'country_id' => 'id',
            'country_code' => 'iso2', 'type' => 'text:191', 'type_local' => 'text:191', 'level' => 'int',
            'parent_id' => 'id', 'latitude' => 'latitude', 'longitude' => 'longitude', 'native' => 'text',
            'population' => 'bigint', 'timezone' => 'text', 'translations' => 'json', 'created_at' => 'date',
            'updated_at' => 'date', 'flag' => 'flag', 'wikiDataId' => 'text', 'population_year' => 'smallint',
        ],
        'county_states' => [
            'county_id' => 'id', 'state_id' => 'id',
        ],
        'cities' => [
            'id' => 'id', 'name' => 'text', 'state_id' => 'id', 'county_id' => 'id', 'state_code' => 'text',
            'country_id' => 'id', 'country_code' => 'iso2', 'type' => 'text:191', 'type_local' => 'text:191',
            'level' => 'int', 'parent_id' => 'id', 'latitude' => 'latitude', 'longitude' => 'longitude',
            'native' => 'text', 'population' => 'bigint', 'population_year' => 'smallint', 'timezone' => 'text',
            'translations' => 'json', 'created_at' => 'date', 'updated_at' => 'date', 'flag' => 'flag',
            'wikiDataId' => 'text',
        ],
        'postcodes' => [
            'id' => 'id', 'code' => 'text:20', 'country_id' => 'id', 'country_code' => 'iso2', 'state_id' => 'id',
            'state_code' => 'text', 'city_id' => 'id', 'locality_name' => 'text', 'type' => 'text:32',
            'latitude' => 'latitude', 'longitude' => 'longitude', 'source' => 'text:64', 'wikiDataId' => 'text',
            'created_at' => 'date', 'updated_at' => 'date', 'flag' => 'flag',
        ],
    ];

    public const EDITABLE = [
        'countries' => [
            'name', 'native', 'capital', 'latitude', 'longitude', 'area_sq_km', 'population', 'gdp', 'phonecode',
            'currency', 'currency_name', 'currency_symbol', 'tld', 'nationality', 'postal_code_format',
            'postal_code_regex', 'emoji', 'emojiU', 'translations',
        ],
        'states' => [
            'name', 'native', 'type', 'type_local', 'latitude', 'longitude', 'population', 'population_year',
            'timezone', 'translations',
        ],
        'cities' => [
            'name', 'native', 'type', 'type_local', 'latitude', 'longitude', 'population', 'population_year',
            'timezone', 'translations',
        ],
        'regions' => [
            'name', 'translations',
        ],
        'subregions' => [
            'name', 'translations',
        ],
        'counties' => [
            'name', 'native', 'type', 'type_local', 'latitude', 'longitude', 'population', 'population_year',
            'timezone', 'translations',
        ],
        'postcodes' => [
            'locality_name', 'type', 'latitude', 'longitude',
        ],
        'county_states' => [],
    ];

    public static function table(string $kind): string
    {
        if (!isset(self::FIELDS[$kind])) {
            throw new \InvalidArgumentException('Invalid CSC dataset.');
        }

        return '#__csc_' . $kind;
    }

    /** @return list<string> Source primary-key columns in their canonical order. */
    public static function keys(string $kind): array
    {
        self::table($kind);

        return $kind === 'county_states' ? ['county_id', 'state_id'] : ['id'];
    }

    /** @return array<string,int> Validated values for a source primary key. */
    public static function identifier(string $kind, int|array $id): array
    {
        $keys = self::keys($kind);
        $values = is_int($id) ? ['id' => $id] : $id;
        $parts = [];
        foreach ($keys as $key) {
            $value = filter_var($values[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($value === false) {
                throw new \InvalidArgumentException('Invalid CSC record identifier.');
            }
            $parts[$key] = $value;
        }

        return $parts;
    }

    /**
     * Normalize saved single values and submitted multi-select values to unique positive IDs.
     *
     * @param mixed $value The stored or submitted filter value.
     * @return list<int> Selected identifiers in a stable order.
     */
    public static function filterIds(mixed $value): array
    {
        $ids = [];
        foreach ((array) $value as $item) {
            if (!is_int($item) && !is_string($item)) {
                continue;
            }

            $id = filter_var($item, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id !== false) {
                $ids[$id] = $id;
            }
        }

        ksort($ids, SORT_NUMERIC);

        return array_values($ids);
    }

    public static function detail(DatabaseInterface $db, string $kind, int|array $id): ?object
    {
        $key = self::identifier($kind, $id);
        $query = $db->getQuery(true)->select('a.*')->from($db->quoteName(self::table($kind), 'a'));
        foreach ($key as $column => $value) {
            $query->where($db->quoteName('a.' . $column) . ' = ' . $value);
        }

        if (in_array($kind, ['states', 'counties', 'cities', 'postcodes'], true)) {
            $query->leftJoin('#__csc_countries c ON c.id = a.country_id');
            $country = Overrides::column($db, $query, 'countries', 'c', 'name');
            $query->select($country . ' AS country_name');
        }
        if (in_array($kind, ['counties', 'cities', 'postcodes'], true)) {
            $query->leftJoin('#__csc_states s ON s.id = a.state_id');
            $state = Overrides::column($db, $query, 'states', 's', 'name');
            $query->select($state . ' AS state_name');
        }

        if ($kind === 'subregions') {
            $query->leftJoin('#__csc_regions r ON r.id = a.region_id');
            $query->select(Overrides::column($db, $query, 'regions', 'r', 'name') . ' AS region_name');
        }
        if ($kind === 'postcodes') {
            $query->leftJoin('#__csc_cities ci ON ci.id = a.city_id');
            $query->select(Overrides::column($db, $query, 'cities', 'ci', 'name') . ' AS city_name');
        }
        if (isset(self::ITEM[$kind])) {
            $query->select('CASE WHEN ' . Publication::condition($kind, 'a') . ' THEN 1 ELSE 0 END AS effective_state');
        }

        $item = $db->setQuery($query)->loadObject();
        if (!$item) {
            return null;
        }

        $values = (new Overrides($db))->values($kind, $id);
        foreach (array_intersect_key($values, array_fill_keys(self::EDITABLE[$kind], true)) as $field => $value) {
            $item->$field = $value;
        }
        if (isset(self::ITEM[$kind])) {
            $item->state = (int) ($values['state'] ?? 1);
        }

        if (in_array($kind, self::FEATURED, true)) {
            $item->featured = (int) ($values['featured'] ?? 0);
        }

        return $item;
    }
}
