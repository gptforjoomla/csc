<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') || die;

final class Locations
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** Read a reference record with its local values applied, including a composite county-state key. */
    public function getRecord(string $dataset, int|array $id): ?object
    {
        return Datasets::detail($this->db, $dataset, $id);
    }

    /** Check whether the entity and its required geographic parents are available. */
    public function isPublished(string $dataset, int $id): bool
    {
        if ($id < 1 || !isset(Datasets::ITEM[$dataset])) {
            return false;
        }

        $db = $this->db;
        $query = $db->getQuery(true)->select('1')->from($db->quoteName(Datasets::table($dataset), 'a'))
            ->where('a.id = :id')->bind(':id', $id, ParameterType::INTEGER)
            ->where(Publication::condition($dataset, 'a'));

        return (bool) $db->setQuery($query)->loadResult();
    }

    /**
     * Country labels keyed by ISO 3166-1 alpha-2 code.
     *
     * @param bool $featuredFirst Whether to place featured options before alphabetical results.
     * @return array<string,string> Labels keyed by their identifiers.
     */
    public function getCountries(bool $featuredFirst = false, string $display = 'native', string $language = ''): array
    {
        return $this->db->setQuery($this->optionsQuery('countries', 'iso2', $featuredFirst, $display, $language))->loadAssocList('option_id', 'label');
    }

    /**
     * Published state labels for the given country code.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     * @param bool $featuredFirst Whether to place featured options before alphabetical results.
     * @return array<int,string> Labels keyed by their identifiers.
     */
    public function getStates(string $countryCode, bool $featuredFirst = false, string $display = 'native', string $language = ''): array
    {
        $countryCode = strtoupper($countryCode);
        $query = $this->optionsQuery('states', 'id', $featuredFirst, $display, $language)
            ->where('a.country_code = :country')
            ->bind(':country', $countryCode);
        return $this->db->setQuery($query)->loadAssocList('option_id', 'label');
    }

    /**
     * Published city labels for the given state ID.
     *
     * @param int $stateId Upstream state identifier.
     * @param bool $featuredFirst Whether to place featured options before alphabetical results.
     * @return array<int,string> Labels keyed by their identifiers.
     */
    public function getCities(int $stateId, bool $featuredFirst = false, string $display = 'native', string $language = ''): array
    {
        if ($stateId < 1) {
            return [];
        }

        $query = $this->optionsQuery('cities', 'id', $featuredFirst, $display, $language)
            ->where('a.state_id = :state')
            ->bind(':state', $stateId, ParameterType::INTEGER);
        return $this->db->setQuery($query)->loadAssocList('option_id', 'label');
    }

    /**
     * Published cities without a state in the given country.
     *
     * @param string $countryCode ISO 3166-1 alpha-2 country code.
     * @param bool $featuredFirst Whether to place featured options before alphabetical results.
     * @return array<int,string> Labels keyed by their identifiers.
     */
    public function getCitiesForCountry(string $countryCode, bool $featuredFirst = false, string $display = 'native', string $language = ''): array
    {
        $countryCode = strtoupper($countryCode);
        $query = $this->optionsQuery('cities', 'id', $featuredFirst, $display, $language)
            ->where('a.state_id IS NULL')
            ->where('a.country_code = :country')
            ->bind(':country', $countryCode);
        return $this->db->setQuery($query)->loadAssocList('option_id', 'label');
    }

    /**
     * Resolve submitted or saved identifiers and check their relationships.
     *
     * @return array{country:string,state:string,city:string}|null
     */
    public function resolve(string $country, int $state = 0, int $city = 0, bool $published = true, string $display = 'native', string $language = ''): ?array
    {
        $country = strtoupper($country);
        if (!preg_match('/^[A-Z]{2}$/D', $country) || $state < 0 || $city < 0) {
            return null;
        }

        $query = $this->db->getQuery(true)->from('#__csc_countries c')
            ->where('c.iso2 = :country')->bind(':country', $country);
        $query->select($this->label($query, 'countries', 'c', $display, $language) . ' AS country');
        if ($published) {
            $query->where(Publication::condition('countries', 'c'));
        }

        if ($state) {
            $query->innerJoin('#__csc_states s ON s.country_id = c.id AND s.id = :region')
                ->bind(':region', $state, ParameterType::INTEGER);
            $query->select($this->label($query, 'states', 's', $display, $language) . ' AS state');
            if ($published) {
                $query->where(Publication::condition('states', 's'));
            }
        } else {
            $query->select("'' AS state");
        }

        if ($city) {
            $relation = $state ? 'a.state_id = s.id' : 'a.state_id IS NULL';
            $query->innerJoin('#__csc_cities a ON a.country_id = c.id AND ' . $relation . ' AND a.id = :city')
                ->bind(':city', $city, ParameterType::INTEGER);
            $query->select($this->label($query, 'cities', 'a', $display, $language) . ' AS city');
            if ($published) {
                $query->where(Publication::condition('cities', 'a'));
            }
        } else {
            $query->select("'' AS city");
        }

        return $this->db->setQuery($query)->loadAssoc() ?: null;
    }

    public const COUNTRY_FORMATS = ['iso2', 'iso3', 'numeric_code', 'id'];

    /**
     * Return a country's identifiers for integrations that use different storage formats.
     *
     * @param int|string $identifier Identifier in the given format.
     * @param string $format One of iso2, iso3, numeric_code, or id.
     * @param bool $published Whether the country must be available to site visitors.
     * @return array{id:int,iso2:string,iso3:?string,numeric_code:?string,region_id:?int,subregion_id:?int}|null
     */
    public function countryIdentifiers(int|string $identifier, string $format = 'iso2', bool $published = true): ?array
    {
        if (!in_array($format, self::COUNTRY_FORMATS, true)) {
            return null;
        }
        $input = strtoupper((string) $identifier);
        $pattern = match ($format) {
            'id' => '/^[1-9]\d{0,9}$/D',
            'iso2' => '/^[A-Z]{2}$/D',
            'iso3' => '/^[A-Z]{3}$/D',
            'numeric_code' => '/^\d{3}$/D',
        };
        if (!preg_match($pattern, $input)) {
            return null;
        }

        $db = $this->db;
        $query = $db->getQuery(true)->from($db->quoteName(Datasets::table('countries'), 'a'))
            ->select($db->quoteName(['a.id', 'a.iso2', 'a.iso3', 'a.numeric_code', 'a.region_id', 'a.subregion_id']))
            ->where($db->quoteName('a.' . $format) . ' = :identifier')
            ->bind(':identifier', $input);
        if ($published) {
            $query->where(Publication::condition('countries', 'a'));
        }

        $matches = $db->setQuery($query, 0, 2)->loadAssocList();
        if (count($matches) !== 1 || !$matches[0]['iso2']) {
            return null;
        }

        $country = $matches[0];
        $country['id'] = (int) $country['id'];
        $country['region_id'] = isset($country['region_id']) ? (int) $country['region_id'] : null;
        $country['subregion_id'] = isset($country['subregion_id']) ? (int) $country['subregion_id'] : null;

        return $country;
    }

    /**
     * Read a stored location and normalize its country to the two-letter code used by the lookup API.
     *
     * @param mixed $value Stored JSON, or a scalar country identifier in a country-only field.
     * @param string $scalarFormat Format of a scalar, or an empty string to read JSON only.
     * @return array{country:string,state:int,city:int}|null
     */
    public function readValue(mixed $value, string $scalarFormat = ''): ?array
    {
        $parts = LocationValue::unpack($value, $scalarFormat !== '');
        if ($parts === null) {
            return null;
        }

        $format = $parts['format'] ?: $scalarFormat;
        $identifier = $parts['country'];
        if ($format !== 'iso2') {
            $identifier = $this->countryIdentifiers($identifier, $format, false)['iso2'] ?? '';
        }
        if (!is_string($identifier) || !preg_match('/^[A-Z]{2}$/D', $identifier)) {
            return null;
        }

        return ['country' => $identifier, 'state' => $parts['state'], 'city' => $parts['city']];
    }

    /**
     * Return published country options with labels and identifiers for custom field storage.
     *
     * @param bool $featuredFirst Whether to rank featured countries first.
     * @return array<string,array<string,mixed>> Options keyed by ISO alpha-2 code.
     */
    public function getCountryOptions(bool $featuredFirst = false, string $display = 'native', string $language = ''): array
    {
        $db = $this->db;
        $query = $this->optionsQuery('countries', 'iso2', $featuredFirst, $display, $language)
            ->select($db->quoteName(['a.id', 'a.iso3', 'a.numeric_code', 'a.name', 'a.native', 'a.region_id', 'a.subregion_id']));

        return $db->setQuery($query)->loadAssocList('option_id');
    }

    /**
     * Search a bounded set of published cities within a country and optional state.
     *
     * @param string $country ISO alpha-2 country code.
     * @param int $state State ID, or zero when no state is selected.
     * @param bool $wholeCountry Whether cities with a state may appear in a country-wide search.
     * @param string $term Case-insensitive label fragment.
     * @param bool $featuredFirst Whether to rank featured cities first.
     * @return list<array{value:int,text:string,state:int}> At most 100 options.
     */
    public function searchCities(string $country, int $state, bool $wholeCountry, string $term, bool $featuredFirst, string $display = 'native', string $language = ''): array
    {
        $db = $this->db;
        $query = $this->optionsQuery('cities', 'id', $featuredFirst, $display, $language)
            ->select($db->quoteName('a.state_id'))
            ->where('a.country_code = :country')
            ->bind(':country', $country);
        if ($state > 0) {
            $query->where('a.state_id = :state')->bind(':state', $state, ParameterType::INTEGER);
        } elseif (!$wholeCountry) {
            $query->where('a.state_id IS NULL');
        }

        $term = mb_substr(trim($term), 0, 80);
        if ($term !== '') {
            $pattern = '%' . strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $query->having("(label LIKE :term ESCAPE '!' OR a.name LIKE :sourceName ESCAPE '!' OR a.native LIKE :nativeName ESCAPE '!')")
                ->select($db->quoteName(['a.name', 'a.native']))
                ->bind(':term', $pattern)
                ->bind(':sourceName', $pattern)
                ->bind(':nativeName', $pattern);
        }

        $rows = $db->setQuery($query, 0, 100)->loadAssocList();

        return array_map(static fn (array $row): array => [
            'value' => (int) $row['option_id'],
            'text' => $row['label'],
            'state' => (int) $row['state_id'],
        ], $rows);
    }

    private function optionsQuery(string $kind, string $key, bool $featuredFirst, string $display = 'native', string $language = '')
    {
        $db = $this->db;
        $query = $db->getQuery(true)->from($db->quoteName(Datasets::table($kind), 'a'));
        $query->select($db->quoteName('a.' . $key, 'option_id'))
            ->select($this->label($query, $kind, 'a', $display, $language) . ' AS label')
            ->where(Publication::condition($kind, 'a'));

        if ($featuredFirst) {
            $query->order(Overrides::column($db, $query, $kind, 'a', 'featured') . ' DESC');
        }

        $query->order($db->quoteName('label') . ', ' . $db->quoteName('option_id'));

        return $query;
    }

    public const LABEL_MODES = ['native', 'name', 'name_native', 'translation'];

    /** Return published region labels, keyed by source ID. */
    public function getRegions(string $display = 'name', string $language = ''): array
    {
        return $this->db->setQuery($this->optionsQuery('regions', 'id', false, $display, $language))->loadAssocList('option_id', 'label');
    }

    /** Return published subregions for one region, keyed by source ID. */
    public function getSubregions(int $region, string $display = 'name', string $language = ''): array
    {
        $query = $this->optionsQuery('subregions', 'id', false, $display, $language)
            ->where('a.region_id = :region')->bind(':region', $region, ParameterType::INTEGER);

        return $this->db->setQuery($query)->loadAssocList('option_id', 'label');
    }

    /**
     * Resolve a region and an optional subregion under the same visibility rules as the pickers.
     *
     * @return array{region:string,subregion:string}|null
     */
    public function resolveRegion(int $region, int $subregion = 0, bool $published = true, string $display = 'name', string $language = ''): ?array
    {
        if ($region < 1 || $subregion < 0) {
            return null;
        }
        $query = $this->db->getQuery(true)->from('#__csc_regions r')
            ->where('r.id = :region')->bind(':region', $region, ParameterType::INTEGER);
        $query->select($this->label($query, 'regions', 'r', $display, $language) . ' AS region');
        if ($published) {
            $query->where(Publication::condition('regions', 'r'));
        }
        if ($subregion > 0) {
            $query->innerJoin('#__csc_subregions s ON s.region_id = r.id AND s.id = :subregion')
                ->bind(':subregion', $subregion, ParameterType::INTEGER);
            $query->select($this->label($query, 'subregions', 's', $display, $language) . ' AS subregion');
            if ($published) {
                $query->where(Publication::condition('subregions', 's'));
            }
        } else {
            $query->select("'' AS subregion");
        }

        return $this->db->setQuery($query)->loadAssoc() ?: null;
    }

    private function label($query, string $kind, string $alias, string $display = 'native', string $language = ''): string
    {
        $db = $this->db;
        $name = Overrides::column($db, $query, $kind, $alias, 'name');
        if ($display === 'name') {
            return $name;
        }

        if ($display !== 'translation') {
            if (!isset(Datasets::FIELDS[$kind]['native'])) {
                return $name;
            }
            $native = Overrides::column($db, $query, $kind, $alias, 'native');
            if ($display === 'name_native') {
                return "CASE WHEN $native IS NULL OR $native = '' OR $native = $name THEN $name"
                    . " ELSE CONCAT($name, ' · ', $native) END";
            }

            return "COALESCE(NULLIF($native, ''), $name)";
        }

        // A missing translation falls back to the reference name, which can differ from the native script.
        if (!preg_match('/^[a-z]{2,8}(?:-[a-z0-9]{1,8}){0,3}$/iD', $language)) {
            return $name;
        }

        $local = Overrides::column($db, $query, $kind, $alias, 'translations');
        $json = "CASE WHEN JSON_VALID($local) THEN $local ELSE NULL END";
        $base = strtolower(explode('-', $language)[0]);
        $keys = array_unique([$language, strtolower($language), $base]);
        $variants = [];
        foreach ($keys as $key) {
            $entry = 'JSON_EXTRACT(' . $json . ', ' . $db->quote('$."' . $key . '"') . ')';
            $variants[] = "CASE WHEN JSON_TYPE($entry) = 'STRING' THEN NULLIF(JSON_UNQUOTE($entry), '') END";
        }

        return 'COALESCE(' . implode(', ', [...$variants, $name]) . ')';
    }
}
