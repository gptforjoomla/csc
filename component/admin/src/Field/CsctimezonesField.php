<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Field;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Layout\LayoutHelper;

\defined('_JEXEC') || die;

final class CsctimezonesField extends FormField
{
    protected $type = 'Csctimezones';

    /**
     * Render a country's time zones using the values recorded in the source.
     *
     * @return string The read-only time zone display.
     */
    protected function getInput(): string
    {
        $value = trim((string) $this->value);
        $zones = json_decode($value, true);
        if (!is_array($zones) || array_filter($zones, static fn ($zone): bool => !is_string($zone['zoneName'] ?? null))) {
            $zones = null;
        }

        return LayoutHelper::render(
            'timezones',
            ['id' => $this->id, 'value' => $value, 'zones' => $zones],
            JPATH_ADMINISTRATOR . '/components/com_csc/tmpl/shared'
        );
    }
}
