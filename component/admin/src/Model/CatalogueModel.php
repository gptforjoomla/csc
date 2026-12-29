<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Model;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Gptforjoomla\Component\Csc\Administrator\Service\Overrides;
use Gptforjoomla\Component\Csc\Administrator\Service\Publication;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') || die;

abstract class CatalogueModel extends ListModel
{
    protected const KIND = '';

    private const GEOGRAPHIC_FILTERS = [
        'region_id' => ['countries', 'subregions'],
        'subregion_id' => ['countries'],
        'country_id' => ['states', 'counties', 'cities', 'postcodes'],
        'state_id' => ['counties', 'cities', 'postcodes'],
    ];

    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        $config['filter_fields'] = ['a.name', 'a.id', 'a.native', 'a.state', 'published', 'country_id', 'state_id', 'city'];
        if (in_array(static::KIND, Datasets::FEATURED, true)) {
            $config['filter_fields'][] = 'a.featured';
            $config['filter_fields'][] = 'featured';
        }
        if (in_array(static::KIND, ['countries', 'subregions'], true)) {
            $config['filter_fields'][] = 'region_id';
        }
        if (static::KIND === 'countries') {
            $config['filter_fields'][] = 'subregion_id';
        }
        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.name', $direction = 'ASC'): void
    {
        parent::populateState($ordering, $direction);

        if (!$this->context) {
            return;
        }

        $app = Factory::getApplication();
        $key = $this->context . '.filter';
        $saved = (array) $app->getUserState($key, []);
        $filters = $saved;

        foreach (self::GEOGRAPHIC_FILTERS as $field => $kinds) {
            if (!in_array(static::KIND, $kinds, true)) {
                continue;
            }

            $value = $this->state->get('filter.' . $field);
            $ids = Datasets::filterIds($value);
            if ($field === 'state_id' && $ids !== []) {
                $ids = $this->filterChildIds('states', 'country_id', $ids, $filters['country_id'] ?? []);
            } elseif ($field === 'subregion_id' && $ids !== [] && !empty($filters['region_id'])) {
                $ids = $this->filterChildIds('subregions', 'region_id', $ids, $filters['region_id']);
            }

            $this->setState('filter.' . $field, $ids);
            if ($value !== null || $ids !== []) {
                $filters[$field] = $ids;
            }
        }

        // Bind Search Tools to the normalized selections after removing unavailable child options.
        if ($filters !== $saved) {
            $app->setUserState($key, $filters);
        }
    }

    /**
     * Retain selected child options that belong to one of the selected parent records.
     *
     * @param string $kind The child dataset.
     * @param string $parentField The column holding the parent ID.
     * @param list<int> $ids Selected child IDs.
     * @param list<int> $parents Selected parent IDs.
     * @return list<int> Child IDs still available in the filter.
     */
    private function filterChildIds(string $kind, string $parentField, array $ids, array $parents): array
    {
        if ($parents === []) {
            return [];
        }

        $db = $this->getDatabase();
        $query = $db->getQuery(true)->select($db->quoteName('id'))
            ->from($db->quoteName(Datasets::table($kind)))
            ->whereIn($db->quoteName('id'), $ids, ParameterType::INTEGER)
            ->whereIn($db->quoteName($parentField), $parents, ParameterType::INTEGER);

        return Datasets::filterIds($db->setQuery($query)->loadColumn());
    }

    protected function getStoreId($id = ''): string
    {
        foreach (['search', 'published', 'featured', 'region_id', 'subregion_id', 'country_id', 'state_id', 'city'] as $name) {
            $value = $this->getState('filter.' . $name);
            $id .= ':' . (isset(self::GEOGRAPHIC_FILTERS[$name]) ? implode(',', Datasets::filterIds($value)) : $value);
        }

        return parent::getStoreId($id);
    }

    protected function getListQuery()
    {
        $db = $this->getDatabase();
        $kind = static::KIND;
        $query = $db->getQuery(true)->select($db->quoteName('a.id'))->from($db->quoteName(Datasets::table($kind), 'a'));
        $name = $kind === 'postcodes' ? 'a.code' : Overrides::column($db, $query, $kind, 'a', 'name');
        $native = match ($kind) {
            'regions', 'subregions' => 'NULL',
            'postcodes' => Overrides::column($db, $query, $kind, 'a', 'locality_name'),
            default => Overrides::column($db, $query, $kind, 'a', 'native'),
        };
        $local = Overrides::column($db, $query, $kind, 'a', 'state');
        $effective = 'CASE WHEN ' . Publication::condition($kind, 'a') . ' THEN 1 ELSE 0 END';
        $query->select($name . ' AS name')->select($native . ' AS native')
            ->select($local . ' AS state')->select($effective . ' AS effective_state');

        if ($kind === 'countries') {
            $capital = Overrides::column($db, $query, $kind, 'a', 'capital');
            $query->select($db->quoteName(['a.iso2', 'a.iso3']))->select($capital . ' AS capital');
        } elseif ($kind === 'subregions') {
            $query->leftJoin('#__csc_regions r ON r.id = a.region_id');
            $query->select(Overrides::column($db, $query, 'regions', 'r', 'name') . ' AS region_name');
        } elseif (!in_array($kind, ['regions', 'cities'], true)) {
            $this->selectParentNames($query);
            if ($kind === 'states') {
                $query->select($db->quoteName('a.iso3166_2'));
            }
        }

        if ($kind === 'postcodes') {
            $query->leftJoin('#__csc_cities ci ON ci.id = a.city_id');
            $cityName = Overrides::column($db, $query, 'cities', 'ci', 'name');
            $query->select($cityName . ' AS city_name');
            $city = trim((string) $this->getState('filter.city'));
            if ($city !== '') {
                if (preg_match('/^id:\s*(\d+)$/iD', $city, $cityId)) {
                    $value = (int) $cityId[1];
                    $query->where('a.city_id = :city_id')->bind(':city_id', $value, ParameterType::INTEGER);
                } else {
                    $value = '%' . $db->escape($city, true) . '%';
                    $cityNative = Overrides::column($db, $query, 'cities', 'ci', 'native');
                    $query->where('((' . $cityName . ') LIKE :city_name OR (' . $cityNative . ') LIKE :city_native)')
                        ->bind(':city_name', $value)->bind(':city_native', $value);
                }
            }
        }

        $search = trim((string) $this->getState('filter.search'));
        if (preg_match('/^id:\s*(\d+)$/iD', $search, $matches)) {
            $id = (int) $matches[1];
            $query->where('a.id = :id')->bind(':id', $id, ParameterType::INTEGER);
        } elseif ($search !== '') {
            $needle = $db->escape($search, true) . '%';
            if ($kind === 'postcodes') {
                $query->where('a.code LIKE :code')->bind(':code', $needle);
            } else {
                $needle = '%' . $needle;
                $test = ['(' . $name . ') LIKE :name'];
                $query->bind(':name', $needle);
                if ($native !== 'NULL') {
                    $test[] = '(' . $native . ') LIKE :native';
                    $query->bind(':native', $needle);
                }
                if ($kind === 'countries') {
                    $test[] = 'a.iso2 LIKE :iso2';
                    $test[] = 'a.iso3 LIKE :iso3';
                    $query->bind(':iso2', $needle)->bind(':iso3', $needle);
                }
                $query->where('(' . implode(' OR ', $test) . ')');
            }
        }

        $published = $this->getState('filter.published');
        if (in_array((string) $published, ['0', '1'], true)) {
            $published = (int) $published;
            $query->where('(' . $effective . ') = :published')->bind(':published', $published, ParameterType::INTEGER);
        }
        foreach (self::GEOGRAPHIC_FILTERS as $field => $kinds) {
            if (!in_array($kind, $kinds, true)) {
                continue;
            }

            $ids = Datasets::filterIds($this->getState('filter.' . $field));
            if ($ids === []) {
                continue;
            }

            if ($kind === 'counties' && $field === 'state_id') {
                // A county can belong to a selected state directly or through its state memberships.
                $directStates = implode(', ', $query->bindArray($ids, ParameterType::INTEGER));
                $memberStates = implode(', ', $query->bindArray($ids, ParameterType::INTEGER));
                $query->where('(a.state_id IN (' . $directStates . ') OR EXISTS (SELECT 1 FROM #__csc_county_states link'
                    . ' WHERE link.county_id = a.id AND link.state_id IN (' . $memberStates . ')))');
            } else {
                $query->whereIn($db->quoteName('a.' . $field), $ids, ParameterType::INTEGER);
            }
        }

        $order = (string) $this->getState('list.ordering', 'a.name');
        $direction = strtoupper((string) $this->getState('list.direction')) === 'DESC' ? 'DESC' : 'ASC';
        // The narrow Cities page query does not select the display aliases used by other lists.
        $stateOrder = $kind === 'cities' ? $effective : 'effective_state';
        $sort = ['a.name' => $name, 'a.native' => $native, 'a.state' => $stateOrder, 'a.id' => 'a.id'];
        if (in_array($kind, Datasets::FEATURED, true)) {
            $featured = Overrides::column($db, $query, $kind, 'a', 'featured');
            $query->select($featured . ' AS featured');
            $sort['a.featured'] = $kind === 'cities' ? $featured : 'featured';

            $featuredFilter = $this->getState('filter.featured');
            if (in_array((string) $featuredFilter, ['0', '1'], true)) {
                $featuredFilter = (int) $featuredFilter;
                $query->where($featured . ' = :featured')->bind(':featured', $featuredFilter, ParameterType::INTEGER);
            }
        }
        $query->order(($sort[$order] ?? $name) . ' ' . $direction)->order('a.id ASC');

        return $query;
    }

    /**
     * Load the effective parent names for display without using them to filter the list.
     *
     * @param QueryInterface $query The catalogue query with its source table aliased as a.
     * @return void
     */
    protected function selectParentNames(QueryInterface $query): void
    {
        $db = $this->getDatabase();
        $query->leftJoin('#__csc_countries c ON c.id = a.country_id');
        $query->select(Overrides::column($db, $query, 'countries', 'c', 'name') . ' AS country_name');

        if (static::KIND !== 'states') {
            $query->leftJoin('#__csc_states s ON s.id = a.state_id');
            $query->select(Overrides::column($db, $query, 'states', 's', 'name') . ' AS state_name');
        }
    }
}
