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

    /** @return array<string,string> Country labels keyed by ISO 3166-1 alpha-2 code. */
    public function getCountries(): array
    {
        return $this->db->setQuery($this->optionsQuery('countries', 'iso2'))->loadAssocList('option_id', 'label');
    }

    /** @return array<int,string> Published state labels for the given country code. */
    public function getStates(string $countryCode): array
    {
        $countryCode = strtoupper($countryCode);
        $query = $this->optionsQuery('states', 'id')
            ->where('a.country_code = :country')
            ->bind(':country', $countryCode);
        return $this->db->setQuery($query)->loadAssocList('option_id', 'label');
    }

    /** @return array<int,string> Published city labels for the given state ID. */
    public function getCities(int $stateId): array
    {
        if ($stateId < 1) {
            return [];
        }

        $query = $this->optionsQuery('cities', 'id')
            ->where('a.state_id = :state')
            ->bind(':state', $stateId, ParameterType::INTEGER);
        return $this->db->setQuery($query)->loadAssocList('option_id', 'label');
    }

    /** @return array<int,string> Published cities without a state in the given country. */
    public function getCitiesForCountry(string $countryCode): array
    {
        $countryCode = strtoupper($countryCode);
        $query = $this->optionsQuery('cities', 'id')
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
    public function resolve(string $country, int $state = 0, int $city = 0, bool $published = true): ?array
    {
        $country = strtoupper($country);
        if (!preg_match('/^[A-Z]{2}$/D', $country) || $state < 0 || $city < 0) {
            return null;
        }

        $query = $this->db->getQuery(true)->from('#__csc_countries c')
            ->where('c.iso2 = :country')->bind(':country', $country);
        $query->select($this->label($query, 'countries', 'c') . ' AS country');
        if ($published) {
            $query->where(Publication::condition('countries', 'c'));
        }

        if ($state) {
            $query->innerJoin('#__csc_states s ON s.country_id = c.id AND s.id = :region')
                ->bind(':region', $state, ParameterType::INTEGER);
            $query->select($this->label($query, 'states', 's') . ' AS state');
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
            $query->select($this->label($query, 'cities', 'a') . ' AS city');
            if ($published) {
                $query->where(Publication::condition('cities', 'a'));
            }
        } else {
            $query->select("'' AS city");
        }

        return $this->db->setQuery($query)->loadAssoc() ?: null;
    }

    private function optionsQuery(string $kind, string $key)
    {
        $db = $this->db;
        $query = $db->getQuery(true)->from($db->quoteName(Datasets::table($kind), 'a'));
        $query->select($db->quoteName('a.' . $key, 'option_id'))
            ->select($this->label($query, $kind, 'a') . ' AS label')
            ->where(Publication::condition($kind, 'a'))
            ->order($db->quoteName('label') . ', ' . $db->quoteName('option_id'));

        return $query;
    }

    private function label($query, string $kind, string $alias): string
    {
        $native = Overrides::column($this->db, $query, $kind, $alias, 'native');
        $name = Overrides::column($this->db, $query, $kind, $alias, 'name');

        return "COALESCE(NULLIF(" . $native . ", ''), " . $name . ')';
    }
}
