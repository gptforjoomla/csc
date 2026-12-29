<?php

declare(strict_types=1);

use Gptforjoomla\Component\Csc\Administrator\Service\LocationValue;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;

\defined('_JEXEC') || die;

if (!ComponentHelper::isEnabled('com_csc')) {
    return;
}

$app = Factory::getApplication();
$service = $app->bootComponent('com_csc')->getLocations();
$pickers = LocationValue::pickers($field->fieldparams->get('pickers'));
$scalar = $pickers === ['country'] && $field->fieldparams->get('storage_shape') === 'scalar';
$format = (string) $field->fieldparams->get('country_format', 'iso2');
$display = (string) $field->fieldparams->get('name_display', 'native');
$language = $app->getLanguage()->getTag();
$labels = [];
if (in_array('region', $pickers, true)) {
    $region = LocationValue::readRegion($field->value);
    if ($region !== null) {
        $labels = $service->resolveRegion(...[...$region, 'published' => false, 'display' => $display, 'language' => $language]) ?? [];
    }
}
if (in_array('country', $pickers, true)) {
    $location = $service->readValue($field->value, $scalar ? $format : '');
    if ($location !== null) {
        $labels += $service->resolve(...[...$location, 'published' => false, 'display' => $display, 'language' => $language]) ?? [];
    }
}
$parts = array_intersect_key($labels, array_fill_keys($pickers, true));
echo htmlspecialchars(implode(' / ', array_filter($parts)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
