<?php

declare(strict_types=1);

use Gptforjoomla\Component\Csc\Administrator\Service\LocationField;
use Gptforjoomla\Component\Csc\Administrator\Service\LocationValue;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;

\defined('_JEXEC') || die;

if (!ComponentHelper::isEnabled('com_csc')) {
    return;
}

$app = Factory::getApplication();
$service = $app->bootComponent('com_csc')->getLocations();
$parentId = (int) $field->fieldparams->get('parent_field', 0);
$pickers = LocationValue::pickers($field->fieldparams->get('pickers'), $parentId ? LocationValue::LEVELS : []);
$scalar = $pickers === ['country'];
$format = (string) $field->fieldparams->get('country_format', 'iso2');
$display = (string) $field->fieldparams->get('name_display', 'native');
$language = $app->getLanguage()->getTag();
$labels = [];
$manualCity = in_array('city', $pickers, true) ? LocationValue::readManualCity($field->value, $pickers === ['city']) : null;
if ($parentId || $pickers === ['region'] || $manualCity !== null) {
    $config = new SimpleXMLElement('<field/>');
    $config['parent_field'] = (string) $parentId;
    $config['country_format'] = $format;
    $own = LocationField::selection($field->value, $config, $pickers, $service);
    if ($own !== null) {
        $labels = LocationField::labels(LocationField::displayScope($own, $service), $service, false, $display, $language) ?? [];
        // A city-only field can be displayed independently of its parent country.
        if ($manualCity !== null) {
            $labels['city'] = $manualCity;
        }
    }
} elseif (in_array('region', $pickers, true)) {
    $region = LocationValue::readRegion($field->value);
    if ($region !== null) {
        $labels = $service->resolveRegion(...[...$region, 'published' => false, 'display' => $display, 'language' => $language]) ?? [];
    }
}
if (!$parentId && $manualCity === null && in_array('country', $pickers, true)) {
    $location = $service->readValue($field->value, $scalar ? $format : '');
    if ($location !== null) {
        $labels += $service->resolve(...[...$location, 'published' => false, 'display' => $display, 'language' => $language]) ?? [];
    }
}
$parts = array_intersect_key($labels, array_fill_keys($pickers, true));
echo htmlspecialchars(implode(' / ', array_filter($parts)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
