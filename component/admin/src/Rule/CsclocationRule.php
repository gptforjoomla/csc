<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Rule;

use Gptforjoomla\Component\Csc\Administrator\Service\LocationValue;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\Registry\Registry;

\defined('_JEXEC') || die;

final class CsclocationRule extends FormRule
{
    /** Ensure the submitted identifiers describe an available location in the selected hierarchy. */
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null): bool
    {
        $required = in_array((string) $element['required'], ['1', 'true', 'required'], true);
        if ($value === null || $value === '') {
            return !$required;
        }

        $service = Factory::getApplication()->bootComponent('com_csc')->getLocations();
        $pickers = LocationValue::pickers((string) $element['pickers']);
        $countryVisible = in_array('country', $pickers, true);
        $scalar = $pickers === ['country'] && (string) $element['storage_shape'] === 'scalar';
        $format = (string) $element['country_format'] ?: 'iso2';
        $region = LocationValue::readRegion($value);
        $location = $countryVisible ? $service->readValue($value, $scalar ? $format : '') : null;

        if ($region !== null && $service->resolveRegion(...array_values($region)) === null) {
            return false;
        }
        if ($location === null) {
            // An optional hierarchy can retain a region before a country has been chosen.
            $parts = is_string($value) ? json_decode($value, true, 4) : null;
            return $region !== null && in_array('region', $pickers, true)
                && (!$required || !$countryVisible) && !isset($parts['country']);
        }
        if ($service->resolve(...$location) === null) {
            return false;
        }
        if ($region !== null) {
            $country = $service->countryIdentifiers($location['country']);
            if ((int) ($country['region_id'] ?? 0) !== $region['region']
                || ($region['subregion'] > 0 && (int) ($country['subregion_id'] ?? 0) !== $region['subregion'])) {
                return false;
            }
        }

        return true;
    }
}
