<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Field;

use Gptforjoomla\Component\Csc\Administrator\Service\LocationField;
use Gptforjoomla\Component\Csc\Administrator\Service\Locations;
use Gptforjoomla\Component\Csc\Administrator\Service\LocationValue;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

\defined('_JEXEC') || die;

final class CsclocationField extends FormField
{
    protected $type = 'Csclocation';

    /** Normalize previously tagged city names when Joomla saves a city-only field. */
    public function filter($value, $group = null, ?Registry $input = null): mixed
    {
        $value = parent::filter($value, $group, $input);
        if (!is_string($value) || !str_starts_with($value, LocationValue::CITY_TEXT_PREFIX)) {
            return $value;
        }

        // Joomla can filter an entire form without passing a field group to filter().
        $groups = $this->element->xpath('ancestor::fields[@name]/@name') ?: [];
        $chain = LocationField::chain($this->element, $this->form, implode('.', array_map('strval', $groups)));
        if ($chain === null || $chain[array_key_last($chain)]['pickers'] !== ['city']) {
            return $value;
        }

        $name = LocationValue::readManualCity($value, true);

        return $name === null ? $value : LocationValue::encodeCityName($name);
    }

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
        $parentId = (int) $this->element['parent_field'];
        $group = (string) $this->group;
        $chain = LocationField::chain($this->element, $this->form, $group);
        $pickers = $chain === null
            ? LocationValue::pickers((string) $this->element['pickers'], LocationValue::LEVELS)
            : $chain[array_key_last($chain)]['pickers'];
        $parents = $parentId && $chain !== null ? LocationField::parents($chain, $this->form, $group, $service) : [];
        $parentHasState = $parentId && $chain !== null
            && in_array('state', array_merge(...array_column(array_slice($chain, 0, -1), 'pickers')), true);
        $visible = array_fill_keys($pickers, true);
        $format = (string) $this->element['country_format'];
        $format = in_array($format, Locations::COUNTRY_FORMATS, true) ? $format : 'iso2';
        $scalar = count($pickers) === 1;
        $display = (string) $this->element['name_display'] ?: 'native';
        $language = $lang->getTag();
        $featuredCountries = (string) $this->element['featured_countries_first'] === '1';
        $featuredStates = (string) $this->element['featured_states_first'] === '1';
        $featuredCities = (string) $this->element['featured_cities_first'] === '1';
        $raw = is_scalar($this->value) ? (string) $this->value : '';
        $manualCity = isset($visible['city']) ? LocationValue::readManualCity($raw, $pickers === ['city']) : null;
        $allowManualCity = isset($visible['city']) && (string) $this->element['allow_manual_city'] === '1';
        $localStorage = $parentId || ($scalar && $pickers !== ['country']) || $manualCity !== null;
        $own = $localStorage ? LocationField::selection($raw, $this->element, $pickers, $service) : null;
        $values = ($parents ?? []) + ($own ?? []);
        $location = $localStorage ? null : $service->readValue($raw, $scalar ? $format : '');
        $selected = ($localStorage ? $values : ($location ?? [])) + ['country' => '', 'state' => 0, 'city' => 0];
        $saved = $localStorage
            ? LocationField::labels($values, $service, false, $display, $language)
            : ($location ? $service->resolve(...[...$location, 'published' => false, 'display' => $display, 'language' => $language]) : null);
        $choices = array_fill_keys($pickers, []);
        if ($manualCity !== null) {
            $selected['city'] = LocationValue::CITY_TEXT_PREFIX . $manualCity;
            $choices['city'][$selected['city']] = ['text' => $manualCity];
        }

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
        $regionValue = $localStorage ? $values : LocationValue::readRegion($raw);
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
            $scope = $selected['state'] && (isset($visible['state']) || $parentHasState) ? $selected['state'] : 0;
            foreach ($service->searchCities($selected['country'], $scope, !isset($visible['state']) && !$parentHasState, '', $featuredCities, $display, $language) as $row) {
                $choices['city'][$row['value']] = $row;
            }
        }

        if ($saved !== null) {
            if (isset($visible['country']) && $selected['country'] !== '' && !isset($choices['country'][$selected['country']])) {
                $codes = $service->countryIdentifiers($selected['country'], 'iso2', false);
                $choices['country'][$selected['country']] = [
                    'text' => $saved['country'], 'store' => (string) ($codes[$format] ?? ''),
                    'region' => (int) ($codes['region_id'] ?? 0), 'subregion' => (int) ($codes['subregion_id'] ?? 0),
                ];
            }
            if (isset($visible['state']) && $selected['state'] && isset($saved['state'])) {
                $choices['state'][$selected['state']] ??= ['text' => $saved['state']];
            }
            if (isset($visible['city']) && $selected['city'] && isset($saved['city'])) {
                $choices['city'][$selected['city']] ??= ['text' => $saved['city'], 'state' => $selected['state']];
            }
        }

        $id = $this->escape($this->id);
        $locked = $this->disabled || $this->readonly || $chain === null;
        $initial = ($parents ?? []) + array_intersect_key($selected, $visible);
        $endpoint = Uri::root() . 'index.php?' . http_build_query([
            'option' => 'com_csc', 'task' => 'locations.options', 'format' => 'json',
            'featured_states_first' => (int) $featuredStates, 'featured_cities_first' => (int) $featuredCities,
            'display' => $display, 'csc_language' => $language,
        ]);
        $html = '<div class="d-grid gap-2"' . ($locked ? '' : ' data-csc-location') . ' data-endpoint="' . $this->escape($endpoint)
            . '" data-country-format="' . $format . '" data-scalar="' . (int) $scalar . '"'
            . ' data-csc-field-id="' . (int) $this->element['csc_field_id'] . '" data-parent-id="' . $parentId . '"'
            . ' data-parent-state="' . (int) $parentHasState . '"'
            . ' data-allow-manual-city="' . (int) $allowManualCity . '"'
            . ' data-city-text-prefix="' . LocationValue::CITY_TEXT_PREFIX . '"'
            . ' data-city-text-length="' . LocationValue::CITY_TEXT_MAX_LENGTH . '"'
            . ' data-city-use-text="' . $this->escape($lang->_('COM_CSC_CITY_USE_TEXT')) . '"'
            . ' data-parent-unavailable="' . $this->escape($lang->_('COM_CSC_LOCATION_PARENT_REQUIRED')) . '"'
            . ' data-csc-inherited="' . $this->escape(json_encode((object) ($parents ?? []), JSON_THROW_ON_ERROR)) . '"'
            . ' data-csc-selection="' . $this->escape(json_encode((object) $initial, JSON_THROW_ON_ERROR)) . '"'
            . ' data-load-error="' . $this->escape($lang->_('COM_CSC_LOAD_ERROR')) . '"'
            . ' data-search-placeholder="' . $this->escape($lang->_('COM_CSC_OPTION_SEARCH')) . '"'
            . ' data-no-results="' . $this->escape($lang->_('COM_CSC_OPTION_NO_RESULTS')) . '">';
        $html .= '<input data-csc-value type="hidden" name="' . $this->escape($this->name) . '" value="'
            . $this->escape($raw) . '"' . ($this->disabled ? ' disabled' : '') . '>';
        foreach ($pickers as $index => $level) {
            $required = $this->required && ($parentId ? $index === 0 : ($level === 'country' || $level === 'region'));
            $enabled = match ($level) {
                'region', 'country' => true,
                'city' => $selected['country'] !== '',
                default => $choices[$level] !== [],
            };
            $html .= $this->select(
                $index === 0 ? $id : $id . '-' . $level,
                $level,
                $choices[$level],
                $selected[$level],
                $locked || !$enabled || ($parentId && $parents === null),
                $required,
                $lang
            );
        }
        $missing = $localStorage
            ? $raw !== '' && ($own === null || $saved === null)
            : ($location !== null && $saved === null) || ($regionValue !== null && $savedRegion === null)
                || ($raw !== '' && $location === null && $regionValue === null);
        $warning = match (true) {
            $chain === null => $lang->_('COM_CSC_LOCATION_PARENT_INVALID'),
            $parentId && $parents === null => $lang->_('COM_CSC_LOCATION_PARENT_REQUIRED'),
            $missing => $lang->_('COM_CSC_LOCATION_UNAVAILABLE'),
            default => '',
        };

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
