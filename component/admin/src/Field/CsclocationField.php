<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Field;

use Gptforjoomla\Component\Csc\Administrator\Service\Locations;
use Gptforjoomla\Component\Csc\Administrator\Service\LocationValue;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') || die;

final class CsclocationField extends FormField
{
    protected $type = 'Csclocation';

    /** Render the configured searchable pickers and one portable Joomla field value. */
    protected function getInput(): string
    {
        $app = Factory::getApplication();
        $lang = $app->getLanguage();
        $lang->load('com_csc', JPATH_ADMINISTRATOR . '/components/com_csc');
        $assets = $app->getDocument()->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_csc');
        $assets->usePreset('choicesjs')->useScript('com_csc.location');

        $service = $app->bootComponent('com_csc')->getLocations();
        $pickers = LocationValue::pickers((string) $this->element['pickers']);
        $visible = array_fill_keys($pickers, true);
        $format = (string) $this->element['country_format'];
        $format = in_array($format, Locations::COUNTRY_FORMATS, true) ? $format : 'iso2';
        $scalar = $pickers === ['country'] && (string) $this->element['storage_shape'] === 'scalar';
        $display = (string) $this->element['name_display'] ?: 'native';
        $language = $lang->getTag();
        $featuredCountries = (string) $this->element['featured_countries_first'] === '1';
        $featuredStates = (string) $this->element['featured_states_first'] === '1';
        $featuredCities = (string) $this->element['featured_cities_first'] === '1';
        $raw = is_scalar($this->value) ? (string) $this->value : '';
        $location = $service->readValue($raw, $scalar ? $format : '');
        $selected = $location ?? ['country' => '', 'state' => 0, 'city' => 0];
        $saved = $location ? $service->resolve(...[...$location, 'published' => false, 'display' => $display, 'language' => $language]) : null;
        $choices = array_fill_keys($pickers, []);

        if (isset($visible['country'])) {
            foreach ($service->getCountryOptions($featuredCountries, $display, $language) as $code => $row) {
                $stored = $format === 'iso2' ? $code : $row[$format];
                if ($stored !== null && $stored !== '') {
                    $choices['country'][$code] = [
                        'text' => $row['label'], 'store' => (string) $stored, 'name' => $row['name'], 'native' => $row['native'],
                        'region' => (int) $row['region_id'], 'subregion' => (int) $row['subregion_id'],
                    ];
                }
            }
        }

        $country = $choices['country'][$selected['country']] ?? [];
        $regionValue = LocationValue::readRegion($raw);
        $selected['region'] = $regionValue['region'] ?? ($country['region'] ?? 0);
        $selected['subregion'] = $regionValue['subregion'] ?? ($country['subregion'] ?? 0);
        $savedRegion = $selected['region']
            ? $service->resolveRegion($selected['region'], $selected['subregion'], false, $display, $language) : null;

        if (isset($visible['region'])) {
            $choices['region'] = self::labels($service->getRegions($display, $language));
            if ($savedRegion !== null) {
                $choices['region'][$selected['region']] ??= ['text' => $savedRegion['region']];
            }
        }
        if (isset($visible['subregion']) && $selected['region']) {
            $choices['subregion'] = self::labels($service->getSubregions($selected['region'], $display, $language));
            if ($savedRegion !== null && $selected['subregion']) {
                $choices['subregion'][$selected['subregion']] ??= ['text' => $savedRegion['subregion']];
            }
        }
        if (isset($visible['state']) && $selected['country'] !== '') {
            $choices['state'] = self::labels($service->getStates($selected['country'], $featuredStates, $display, $language));
        }
        if (isset($visible['city']) && $selected['country'] !== '') {
            $scope = isset($visible['state']) ? $selected['state'] : 0;
            foreach ($service->searchCities($selected['country'], $scope, !isset($visible['state']), '', $featuredCities, $display, $language) as $row) {
                $choices['city'][$row['value']] = $row;
            }
        }

        if ($saved !== null && isset($visible['country'])) {
            if (!isset($choices['country'][$selected['country']])) {
                $codes = $service->countryIdentifiers($selected['country'], 'iso2', false);
                $choices['country'][$selected['country']] = [
                    'text' => $saved['country'], 'store' => (string) ($codes[$format] ?? ''),
                    'region' => (int) ($codes['region_id'] ?? 0), 'subregion' => (int) ($codes['subregion_id'] ?? 0),
                ];
            }
            if (isset($visible['state']) && $selected['state']) {
                $choices['state'][$selected['state']] ??= ['text' => $saved['state']];
            }
            if (isset($visible['city']) && $selected['city']) {
                $choices['city'][$selected['city']] ??= ['text' => $saved['city'], 'state' => $selected['state']];
            }
        }

        $id = $this->escape($this->id);
        $locked = $this->disabled || $this->readonly;
        $endpoint = Uri::root() . 'index.php?' . http_build_query([
            'option' => 'com_csc', 'task' => 'locations.options', 'format' => 'json',
            'featured_states_first' => (int) $featuredStates, 'featured_cities_first' => (int) $featuredCities,
            'display' => $display, 'language' => $language,
        ]);
        $html = '<div class="d-grid gap-2"' . ($locked ? '' : ' data-csc-location') . ' data-endpoint="' . $this->escape($endpoint)
            . '" data-country-format="' . $format . '" data-scalar="' . (int) $scalar . '"'
            . ' data-load-error="' . $this->escape($lang->_('COM_CSC_LOAD_ERROR')) . '"'
            . ' data-search-placeholder="' . $this->escape($lang->_('COM_CSC_OPTION_SEARCH')) . '"'
            . ' data-no-results="' . $this->escape($lang->_('COM_CSC_OPTION_NO_RESULTS')) . '">';
        $html .= '<input data-csc-value type="hidden" name="' . $this->escape($this->name) . '" value="'
            . $this->escape($raw) . '"' . ($this->disabled ? ' disabled' : '') . '>';
        foreach ($pickers as $index => $level) {
            $required = $this->required && ($level === 'country' || $level === 'region');
            $enabled = match ($level) {
                'region', 'country' => true,
                'city' => $selected['country'] !== '',
                default => $choices[$level] !== [],
            };
            $html .= $this->select($index === 0 ? $id : $id . '-' . $level, $level, $choices[$level], $selected[$level], $locked || !$enabled, $required, $lang);
        }
        $missing = ($location !== null && $saved === null) || ($regionValue !== null && $savedRegion === null)
            || ($raw !== '' && $location === null && $regionValue === null);
        $warning = $missing ? $lang->_('COM_CSC_LOCATION_UNAVAILABLE') : '';

        return $html . '<div data-csc-status class="small text-danger" role="status">' . $this->escape($warning) . '</div></div>';
    }

    private static function labels(array $labels): array
    {
        return array_map(static fn (string $label): array => ['text' => $label], $labels);
    }

    private function select(string $id, string $level, array $choices, int|string $selected, bool $disabled, bool $required, Language $lang): string
    {
        $suffix = strtoupper($level);
        $html = '<div><label class="form-label" id="' . $id . '-label" for="' . $id . '">'
            . $this->escape($lang->_('COM_CSC_' . $suffix)) . '</label>';
        $html .= '<select class="form-select" id="' . $id . '" data-csc-' . $level
            . ($disabled ? ' disabled' : '') . ($required ? ' required' : '') . '>';
        $html .= '<option value="">' . $this->escape($lang->_('COM_CSC_SELECT_' . $suffix)) . '</option>';
        foreach ($choices as $key => $choice) {
            $html .= '<option value="' . $this->escape((string) $key) . '"'
                . ((string) $key === (string) $selected ? ' selected' : '');
            foreach (['store', 'state', 'region', 'subregion'] as $attribute) {
                if (isset($choice[$attribute])) {
                    $html .= ' data-' . $attribute . '="' . $this->escape((string) $choice[$attribute]) . '"';
                }
            }
            if (isset($choice['name'])) {
                $html .= ' data-custom-properties="' . $this->escape(json_encode([
                    'name' => $choice['name'],
                    'native' => $choice['native'] ?? '',
                ], JSON_THROW_ON_ERROR)) . '"';
            }
            $html .= '>' . $this->escape($choice['text']) . '</option>';
        }

        return $html . '</select></div>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
