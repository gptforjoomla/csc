<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Field;

use Joomla\CMS\Form\Field\TimezoneField;
use Joomla\CMS\HTML\HTMLHelper;

\defined('_JEXEC') || die;

final class CsctimezoneField extends TimezoneField
{
    protected $type = 'Csctimezone';

    /**
     * Return Joomla's grouped time zones and keep the saved value available if it is a legacy identifier.
     *
     * @return array[] Groups of time zone options.
     */
    protected function getGroups(): array
    {
        $groups = parent::getGroups();
        $value = (string) $this->value;
        if ($value === '') {
            return $groups;
        }

        foreach ($groups as $options) {
            if (in_array($value, array_column($options, 'value'), true)) {
                return $groups;
            }
        }

        $groups[0][] = HTMLHelper::_('select.option', $value, htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));

        return $groups;
    }
}
