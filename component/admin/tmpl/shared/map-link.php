<?php

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') || die;

$latitude = $displayData['latitude'] ?? null;
$longitude = $displayData['longitude'] ?? null;
$track = $displayData['track'] ?? false;
$hasCoordinates = is_numeric($latitude) && abs((float) $latitude) <= 90
    && is_numeric($longitude) && abs((float) $longitude) <= 180;

if (!$hasCoordinates && !$track) {
    return;
}

$mapUrl = 'https://www.openstreetmap.org/?mlat={lat}&mlon={lon}#map=12/{lat}/{lon}';
$href = $hasCoordinates ? strtr($mapUrl, [
    '{lat}' => number_format((float) $latitude, 8, '.', ''),
    '{lon}' => number_format((float) $longitude, 8, '.', ''),
]) : '';
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<a class="btn btn-sm btn-outline-secondary mb-2" target="_blank" rel="noopener noreferrer"
    <?php if ($track) : ?>data-csc-map-url="<?php echo $escape($mapUrl); ?>"<?php endif; ?>
    <?php if ($hasCoordinates) : ?>href="<?php echo $escape($href); ?>"<?php else : ?>hidden<?php endif; ?>>
    <span class="icon-map-marker-alt" aria-hidden="true"></span>
    <?php echo Text::_('COM_CSC_VIEW_ON_MAP'); ?>
</a>
