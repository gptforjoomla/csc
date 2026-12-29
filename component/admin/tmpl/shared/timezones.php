<?php

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') || die;

$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$zoneText = static fn ($value): string => is_scalar($value) && (string) $value !== '' ? $escape($value) : '&ndash;';
$zones = $displayData['zones'];
?>
<div id="<?php echo $escape($displayData['id']); ?>" class="table-responsive">
    <?php if ($zones) : ?>
        <table class="table table-sm align-middle mb-0">
            <caption class="visually-hidden"><?php echo Text::_('COM_CSC_TIMEZONES'); ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?php echo Text::_('COM_CSC_TIMEZONE_IDENTIFIER'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CSC_TIMEZONE_SOURCE_OFFSET'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CSC_TIMEZONE_ABBREVIATION'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CSC_TIMEZONE_SOURCE_NAME'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($zones as $zone) : ?>
                    <tr>
                        <th scope="row"><bdi dir="ltr"><?php echo $zoneText($zone['zoneName']); ?></bdi></th>
                        <td><bdi dir="ltr"><?php echo $zoneText($zone['gmtOffsetName'] ?? null); ?></bdi></td>
                        <td><bdi dir="ltr"><?php echo $zoneText($zone['abbreviation'] ?? null); ?></bdi></td>
                        <td><?php echo $zoneText($zone['tzName'] ?? null); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php elseif ($zones === null && $displayData['value'] !== '') : ?>
        <pre class="mb-0 text-wrap" dir="ltr"><?php echo $escape($displayData['value']); ?></pre>
    <?php else : ?>
        <span class="text-body-secondary">&ndash;</span>
    <?php endif; ?>
</div>
