<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Field;

use Gptforjoomla\Component\Csc\Administrator\Service\LocationValue;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') || die;

final class CsclocationField extends FormField
{
    protected $type = 'Csclocation';

    /** Render a country, state and city chooser with one form value. */
    protected function getInput(): string
    {
        $app = Factory::getApplication();
        $app->getLanguage()->load('com_csc', JPATH_ADMINISTRATOR);
        $assets = $app->getDocument()->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_csc');
        $assets->useScript('com_csc.location');

        $service = $app->bootComponent('com_csc')->getLocations();
        $value = LocationValue::decode($this->value) ?? ['country' => '', 'state' => 0, 'city' => 0];
        $featuredCountries = (string) $this->element['featured_countries_first'] === '1';
        $featuredStates = (string) $this->element['featured_states_first'] === '1';
        $featuredCities = (string) $this->element['featured_cities_first'] === '1';
        $countries = $service->getCountries($featuredCountries);
        $states = $value['country'] !== '' ? $service->getStates($value['country'], $featuredStates) : [];
        $cities = $value['state'] ? $service->getCities($value['state'], $featuredCities)
            : ($value['country'] !== '' ? $service->getCitiesForCountry($value['country'], $featuredCities) : []);
        $saved = $service->resolve($value['country'], $value['state'], $value['city'], false);
        if ($saved !== null) {
            $countries[$value['country']] ??= $saved['country'];
            if ($value['state']) {
                $states[$value['state']] ??= $saved['state'];
            }
            if ($value['city']) {
                $cities[$value['city']] ??= $saved['city'];
            }
        }

        $id = $this->escape($this->id);
        $locked = $this->disabled || $this->readonly;
        $endpoint = Uri::root() . 'index.php?option=com_csc&task=locations.options&format=json'
            . '&featured_states_first=' . (int) $featuredStates . '&featured_cities_first=' . (int) $featuredCities;
        $html = '<div class="d-grid gap-2" data-csc-location data-endpoint="' . $this->escape($endpoint)
            . '" data-load-error="' . $this->escape(Text::_('COM_CSC_LOAD_ERROR')) . '">';
        $html .= '<input data-csc-value type="hidden" name="' . $this->escape($this->name) . '" value="'
            . $this->escape($saved === null ? '' : json_encode($value, JSON_THROW_ON_ERROR)) . '"'
            . ($locked ? ' disabled' : '') . '>';
        $html .= $this->select($id, 'country', 'COM_CSC_COUNTRY', $countries, $value['country'], $locked, $this->required);
        $html .= $this->select($id . '-state', 'state', 'COM_CSC_STATE', $states, $value['state'], $locked || $states === []);
        $html .= $this->select($id . '-city', 'city', 'COM_CSC_CITY', $cities, $value['city'], $locked || $cities === []);

        return $html . '<div data-csc-status class="small text-danger" role="status"></div></div>';
    }

    private function select(string $id, string $level, string $label, array $choices, int|string $selected, bool $disabled, bool $required = false): string
    {
        $html = '<div><label class="form-label" for="' . $id . '">' . $this->escape(Text::_($label)) . '</label>';
        $html .= '<select class="form-select" id="' . $id . '" data-csc-' . $level
            . ($disabled ? ' disabled' : '') . ($required ? ' required' : '') . '>';
        $html .= '<option value="">' . $this->escape(Text::_('JSELECT')) . '</option>';
        foreach ($choices as $key => $name) {
            $html .= '<option value="' . $this->escape((string) $key) . '"'
                . ((string) $key === (string) $selected ? ' selected' : '') . '>' . $this->escape($name) . '</option>';
        }

        return $html . '</select></div>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
