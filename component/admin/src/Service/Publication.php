<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

\defined('_JEXEC') || die;

final class Publication
{
    /** SQL predicate for the record's local state and its geographic parents. */
    public static function condition(string $kind, string $alias): string
    {
        if (!isset(Datasets::ITEM[$kind]) || !preg_match('/^[a-z][a-z0-9_]*$/D', $alias)) {
            throw new \InvalidArgumentException('Invalid CSC publication lookup.');
        }

        $condition = self::local($kind, $alias);
        $parents = match ($kind) {
            'regions' => '',
            'subregions' => self::parent('regions', $alias . '.region_id'),
            'countries' => self::parent('regions', $alias . '.region_id', true)
                . self::parent('subregions', $alias . '.subregion_id', true),
            'states' => self::parent('countries', $alias . '.country_id'),
            'counties' => self::parent('countries', $alias . '.country_id') . self::countyParents($alias),
            'cities' => self::parent('countries', $alias . '.country_id')
                . self::parent('states', $alias . '.state_id', true)
                . self::parent('counties', $alias . '.county_id', true),
            'postcodes' => self::parent('countries', $alias . '.country_id')
                . self::parent('states', $alias . '.state_id', true)
                . self::parent('cities', $alias . '.city_id', true),
        };

        return '(' . $condition . $parents . ')';
    }

    private static function local(string $kind, string $alias): string
    {
        return "NOT EXISTS (SELECT 1 FROM #__csc_overrides p"
            . " WHERE p.dataset = '" . $kind . "' AND p.field = 'state' AND p.value = '0'"
            . ' AND p.record_key = CAST(' . $alias . '.id AS CHAR CHARACTER SET ascii))';
    }

    private static function parent(string $kind, string $key, bool $optional = false): string
    {
        $alias = 'pub_' . $kind;
        $record = 'SELECT 1 FROM ' . Datasets::table($kind) . ' ' . $alias . ' WHERE ' . $alias . '.id = ' . $key;

        // An optional reference to an unloaded legacy table only restricts visibility if the parent exists.
        return $optional
            ? ' AND NOT EXISTS (' . $record . ' AND NOT ' . self::condition($kind, $alias) . ')'
            : ' AND EXISTS (' . $record . ' AND ' . self::condition($kind, $alias) . ')';
    }

    private static function countyParents(string $alias): string
    {
        // A multi-state county stays available through any published member state.
        $members = ' FROM #__csc_county_states link WHERE link.county_id = ' . $alias . '.id';
        $states = 'SELECT 1 FROM #__csc_county_states link INNER JOIN #__csc_states member_state ON member_state.id = link.state_id'
            . ' WHERE link.county_id = ' . $alias . '.id AND ' . self::condition('states', 'member_state');

        // Start from directly disabled counties and walk descendants, without changing their local values.
        $ancestors = " AND NOT EXISTS (WITH RECURSIVE blocked_counties (id) AS ("
            . 'SELECT c.id FROM #__csc_overrides p INNER JOIN #__csc_counties c'
            . ' ON p.record_key = CAST(c.id AS CHAR CHARACTER SET ascii)'
            . " WHERE p.dataset = 'counties' AND p.field = 'state' AND p.value = '0'"
            . ' UNION DISTINCT SELECT child.id FROM #__csc_counties child INNER JOIN blocked_counties b ON b.id = child.parent_id'
            . ') SELECT 1 FROM blocked_counties WHERE id = ' . $alias . '.id)';

        return self::parent('states', $alias . '.state_id', true)
            . ' AND (' . $alias . '.state_id IS NOT NULL OR NOT EXISTS (SELECT 1' . $members . ') OR EXISTS (' . $states . '))'
            . $ancestors;
    }
}
