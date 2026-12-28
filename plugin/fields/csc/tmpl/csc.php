<?php

declare(strict_types=1);

use Gptforjoomla\Component\Csc\Administrator\Service\LocationValue;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;

\defined('_JEXEC') || die;

if (!ComponentHelper::isEnabled('com_csc')) {
    return;
}

$location = LocationValue::decode($field->value);
if ($location !== null) {
    $labels = Factory::getApplication()->bootComponent('com_csc')->getLocations()->resolve(
        $location['country'], $location['state'], $location['city'], false
    );
    if ($labels !== null) {
        echo htmlspecialchars(implode(' / ', array_filter($labels)), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
