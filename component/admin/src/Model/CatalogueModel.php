<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Model;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Gptforjoomla\Component\Csc\Administrator\Service\Overrides;
use Gptforjoomla\Component\Csc\Administrator\Service\Publication;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') || die;

abstract class CatalogueModel extends ListModel
{
    protected const KIND = '';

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
    }

    protected function getStoreId($id = ''): string
    {
        foreach (['search', 'published', 'featured', 'region_id', 'subregion_id', 'country_id', 'state_id', 'city'] as $name) {
            $id .= ':' . $this->getState('filter.' . $name);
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
        $regionId = (int) $this->getState('filter.region_id');
        if ($regionId > 0 && in_array($kind, ['countries', 'subregions'], true)) {
            $query->where('a.region_id = :region_id')->bind(':region_id', $regionId, ParameterType::INTEGER);
        }

        $subregionId = (int) $this->getState('filter.subregion_id');
        if ($subregionId > 0 && $kind === 'countries') {
            $query->where('a.subregion_id = :subregion_id')->bind(':subregion_id', $subregionId, ParameterType::INTEGER);
        }

        $country = (int) $this->getState('filter.country_id');
        if ($country > 0 && in_array($kind, ['states', 'counties', 'cities', 'postcodes'], true)) {
            $query->where('a.country_id = :country')->bind(':country', $country, ParameterType::INTEGER);
        }

        $region = (int) $this->getState('filter.state_id');
        if ($region > 0 && in_array($kind, ['counties', 'cities', 'postcodes'], true)) {
            if ($kind === 'counties') {
                $query->where('(a.state_id = :region OR EXISTS (SELECT 1 FROM #__csc_county_states link'
                    . ' WHERE link.county_id = a.id AND link.state_id = :membership))')
                    ->bind(':membership', $region, ParameterType::INTEGER);
            } else {
                $query->where('a.state_id = :region');
            }
            $query->bind(':region', $region, ParameterType::INTEGER);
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
