<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

use Joomla\CMS\Form\Form;
use Joomla\Registry\Registry;

\defined('_JEXEC') || die;

final class LocationField
{
    /**
     * Read the CSC chain from fields Joomla actually included in the current form.
     *
     * @return list<array{node: \SimpleXMLElement, pickers: list<string>}>|null Root first, or null for an invalid dependency.
     */
    public static function chain(\SimpleXMLElement $field, ?Form $form, string $group): ?array
    {
        $chain = [$field];
        $seen = [(int) $field['csc_field_id'] => true];
        while ($parentId = (int) $field['parent_field']) {
            if (!$form || isset($seen[$parentId]) || count($chain) >= count(LocationValue::LEVELS)) {
                return null;
            }

            $matches = $form->getXml()->xpath('//field[@type="csclocation"][@csc_field_id="' . $parentId . '"]') ?: [];
            $field = isset($matches[0]) ? $form->getFieldXml((string) $matches[0]['name'], $group) : false;
            if (!$field || (int) $field['csc_field_id'] !== $parentId) {
                return null;
            }

            $seen[$parentId] = true;
            $chain[] = $field;
        }

        $result = [];
        $inherited = [];
        foreach (array_reverse($chain) as $node) {
            $pickers = LocationValue::pickers((string) $node['pickers'], $inherited);
            // Linking to a later level or to the same level makes the child's scope ambiguous.
            if ($inherited && array_search($pickers[0], LocationValue::LEVELS, true)
                <= array_search($inherited[array_key_last($inherited)], LocationValue::LEVELS, true)) {
                return null;
            }

            $result[] = ['node' => $node, 'pickers' => $pickers];
            array_push($inherited, ...$pickers);
        }

        return $result;
    }

    /** Read ancestors from submitted form data, or bound form data while rendering the field. */
    public static function parents(array $chain, Form $form, string $group, Locations $locations, ?Registry $input = null): ?array
    {
        $scope = [];
        foreach (array_slice($chain, 0, -1) as ['node' => $node, 'pickers' => $pickers]) {
            $name = (string) $node['name'];
            $disabled = in_array((string) $node['disabled'], ['true', '1'], true)
                || in_array((string) $node['readonly'], ['true', '1'], true);
            $raw = $input !== null && !$disabled
                ? $input->get(($group ? $group . '.' : '') . $name)
                : $form->getValue($name, $group);
            $selection = self::selection($raw, $node, $pickers, $locations);
            if (!$selection) {
                return null;
            }

            $scope += $selection;
            if (in_array('state', $pickers, true)) {
                $scope += ['state' => 0];
            }
            if (self::labels($scope, $locations, $input !== null) === null) {
                return null;
            }
        }

        return $scope;
    }

    /** Normalize one field's own values to source IDs and an ISO alpha-2 country code. */
    public static function selection(
        mixed $raw,
        \SimpleXMLElement $field,
        array $pickers,
        Locations $locations,
        bool $strictShape = false
    ): ?array
    {
        if ($raw === null || $raw === '') {
            return [];
        }
        if ((!is_string($raw) && !is_int($raw)) || strlen((string) $raw) > LocationValue::MAX_LOCATION_BYTES) {
            return null;
        }

        $json = str_starts_with(ltrim((string) $raw), '{');
        $scalar = count($pickers) === 1;
        $parts = $json ? json_decode((string) $raw, true, 4)
            : ($scalar ? [$pickers[0] => $raw] : null);
        if (!is_array($parts) || ($strictShape && ($json === $scalar || array_diff(array_keys($parts), $pickers)))) {
            return null;
        }

        // Country-wide city fields used to retain the selected city's state in the same JSON value.
        $levels = $pickers;
        if (!(int) $field['parent_field'] && in_array('city', $pickers, true)) {
            $levels[] = 'state';
        }
        $selection = [];
        foreach (array_intersect_key($parts, array_fill_keys($levels, true)) as $level => $value) {
            if ($level === 'country') {
                $configuredFormat = (string) $field['country_format'] ?: 'iso2';
                $format = $json
                    ? match (true) {
                        is_int($value) => 'id',
                        is_string($value) && strlen($value) === 3 => ctype_digit($value) ? 'numeric_code' : 'iso3',
                        default => 'iso2',
                    }
                    : $configuredFormat;
                if ((!is_string($value) && !is_int($value)) || ($strictShape && $format !== $configuredFormat)) {
                    return null;
                }
                $country = $locations->countryIdentifiers($value, $format, false);
                if ($country === null) {
                    return null;
                }
                $selection['country'] = $country['iso2'];
                continue;
            }

            if ($level === 'city' && (is_array($value) || (!$json && is_string($value) && !ctype_digit($value)))) {
                $name = $json ? LocationValue::manualCity($value) : LocationValue::readManualCity($value, true);
                if ($name === null) {
                    return null;
                }
                $selection['city'] = ['text' => $name];
                continue;
            }

            if ((!is_int($value) && ($json || !is_string($value))) || !preg_match('/^\d{1,10}$/D', (string) $value)) {
                return null;
            }
            $selection[$level] = (int) $value;
        }

        return array_filter($selection) ? $selection : null;
    }

    /**
     * Check both geographic branches and resolve localized labels in one consistent scope.
     *
     * Values outside the country or region supplied by a parent field are rejected.
     */
    public static function labels(array $selection, Locations $locations, bool $published, string $display = 'name', string $language = ''): ?array
    {
        $labels = [];
        $region = $selection['region'] ?? 0;
        $subregion = $selection['subregion'] ?? 0;
        if ($region || $subregion) {
            $labels = $locations->resolveRegion($region, $subregion, $published, $display, $language);
            if ($labels === null) {
                return null;
            }
        }

        $country = $selection['country'] ?? '';
        $city = $selection['city'] ?? 0;
        $manualCity = is_array($city) ? $city['text'] : null;
        $cityId = $manualCity === null ? $city : 0;
        $state = $selection['state'] ?? ($cityId ? (int) ($locations->getRecord('cities', $cityId)->state_id ?? 0) : 0);
        if ($country === '') {
            return $state || $city ? null : $labels;
        }
        if ($region) {
            $ids = $locations->countryIdentifiers($country, 'iso2', $published);
            if (($ids['region_id'] ?? 0) !== $region || ($subregion && ($ids['subregion_id'] ?? 0) !== $subregion)) {
                return null;
            }
        }

        $location = $locations->resolve($country, $state, $cityId, $published, $display, $language);
        if ($location === null) {
            return null;
        }
        if ($manualCity !== null) {
            $location['city'] = $manualCity;
        }

        return $labels + $location;
    }

    /** Recover the geography behind local IDs so a stored dependent field can be rendered on its own. */
    public static function displayScope(array $selection, Locations $locations): array
    {
        if (!isset($selection['region']) && !empty($selection['subregion'])) {
            $selection['region'] = (int) ($locations->getRecord('subregions', $selection['subregion'])->region_id ?? 0);
        }
        $city = $selection['city'] ?? 0;
        $state = $selection['state'] ?? 0;
        if (!isset($selection['country']) && ($state || (is_int($city) && $city > 0))) {
            $record = $state ? $locations->getRecord('states', $state) : $locations->getRecord('cities', $city);
            $selection['country'] = $record->country_code ?? '';
        }

        return $selection;
    }
}
