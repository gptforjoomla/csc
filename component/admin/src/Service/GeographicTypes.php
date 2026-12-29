<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') || die;

final class GeographicTypes
{
    // CSC's administrative structure policy defines the city and county types.
    private const CITY_TYPES = ['administrative region', 'city', 'locality', 'municipality', 'section', 'town', 'village'];
    private const COUNTY_TYPES = ['administrative district', 'borough', 'census area', 'county', 'parish'];
    private const POSTCODE_TYPES = ['full', 'outward', 'sector', 'district', 'area'];

    /**
     * Return the source types that can be assigned to a record.
     *
     * @param DatabaseInterface $db Database connection to the imported CSC catalogue.
     * @param string $kind Dataset the record belongs to.
     * @param int $countryId Source country ID for a state or province.
     * @param string $countryCode Source country code for a postcode.
     * @return list<string> Allowed values, excluding any record-specific legacy value.
     * @throws \RuntimeException If the source state types cannot be read.
     */
    public static function values(DatabaseInterface $db, string $kind, int $countryId = 0, string $countryCode = ''): array
    {
        return match ($kind) {
            'cities' => self::CITY_TYPES,
            'counties' => self::COUNTY_TYPES,
            // The upstream dump also contains Canadian forward sortation areas.
            'postcodes' => $countryCode === 'CA' ? [...self::POSTCODE_TYPES, 'fsa'] : self::POSTCODE_TYPES,
            'states' => $countryId > 0 ? self::stateTypes($db, $countryId) : [],
            default => [],
        };
    }

    /**
     * Read the categories used by the source for subdivisions in one country.
     *
     * @param DatabaseInterface $db Database connection to the imported CSC catalogue.
     * @param int $countryId Source country ID.
     * @return list<string> Distinct source types in alphabetical order.
     * @throws \RuntimeException If the query fails.
     */
    private static function stateTypes(DatabaseInterface $db, int $countryId): array
    {
        $type = $db->quoteName('type');
        $query = $db->getQuery(true)->select('DISTINCT ' . $type)
            ->from($db->quoteName(Datasets::table('states')))
            ->where($db->quoteName('country_id') . ' = :country')
            ->where($type . ' IS NOT NULL AND ' . $type . ' <> ' . $db->quote(''))
            ->order($type)
            ->bind(':country', $countryId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadColumn();
    }
}
