<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') || die;

/**
 * Read the CSC catalogue without assuming which extension owns the calling form.
 */
final class Locations
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** @return array<string,string> Country labels keyed by ISO 3166-1 alpha-2 code. */
    public function getCountries(): array
    {
        return $this->options('countries', 'iso2');
    }

    /** @return array<int,string> Published state labels for the given country code. */
    public function getStates(string $countryCode): array
    {
        return $this->options('states', 'id', 'country_code', strtoupper($countryCode));
    }

    /** @return array<int,string> Published city labels for the given state ID. */
    public function getCities(int $stateId): array
    {
        return $stateId > 0 ? $this->options('cities', 'id', 'state_id', $stateId) : [];
    }

    /**
     * Read published cities assigned directly to a country by the dataset.
     *
     * @return array<int,string>
     */
    public function getCitiesForCountry(string $countryCode): array
    {
        return $this->options('cities', 'id', 'country_code', strtoupper($countryCode), 'state_id = 0');
    }

    /**
     * Resolve the submitted or saved identifiers and check their relationships.
     *
     * @return array{country:string,state:string,city:string}|null
     */
    public function resolve(string $country, int $state = 0, int $city = 0, bool $published = true): ?array
    {
        $country = strtoupper($country);
        if (!preg_match('/^[A-Z]{2}$/D', $country) || $state < 0 || $city < 0) {
            return null;
        }

        $db = $this->db;
        $query = $db->getQuery(true)
            ->select("COALESCE(NULLIF(country.native, ''), country.name) AS country")
            ->select($state ? "COALESCE(NULLIF(region.native, ''), region.name) AS state" : "'' AS state")
            ->select($city ? "COALESCE(NULLIF(city.native, ''), city.name) AS city" : "'' AS city")
            ->from($db->quoteName('#__csc_countries', 'country'))
            ->where('country.iso2 = :country')
            ->bind(':country', $country);
        if ($published) {
            $query->where('country.state = 1');
        }
        if ($state) {
            $match = 'region.country_code = country.iso2 AND region.id = :region';
            $query->innerJoin($db->quoteName('#__csc_states', 'region') . ' ON ' . $match)
                ->bind(':region', $state, ParameterType::INTEGER);
            if ($published) {
                $query->where('region.state = 1');
            }
        }
        if ($city) {
            $parent = $state ? 'region.id' : '0';
            $match = 'city.country_code = country.iso2 AND city.state_id = ' . $parent . ' AND city.id = :city';
            $query->innerJoin($db->quoteName('#__csc_cities', 'city') . ' ON ' . $match)
                ->bind(':city', $city, ParameterType::INTEGER);
            if ($published) {
                $query->where('city.state = 1');
            }
        }

        return $db->setQuery($query)->loadAssoc() ?: null;
    }

    private function options(string $table, string $key, ?string $parent = null, int|string|null $value = null, ?string $condition = null): array
    {
        $db = $this->db;
        $query = $db->getQuery(true)
            ->select($db->quoteName($key, 'option_id'))
            ->select("COALESCE(NULLIF(" . $db->quoteName('native') . ", ''), " . $db->quoteName('name') . ') AS label')
            ->from($db->quoteName('#__csc_' . $table))
            ->where($db->quoteName('state') . ' = 1')
            ->order($db->quoteName('label') . ', ' . $db->quoteName('option_id'));

        if ($parent !== null) {
            $query->where($db->quoteName($parent) . ' = :parent')
                ->bind(':parent', $value, is_int($value) ? ParameterType::INTEGER : ParameterType::STRING);
        }
        if ($condition !== null) {
            $query->where($condition);
        }

        return $db->setQuery($query)->loadAssocList('option_id', 'label');
    }
}
