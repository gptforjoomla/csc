<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Field;

use Gptforjoomla\Component\Csc\Administrator\Service\GeographicTypes;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

final class CsctypeField extends ListField
{
    protected $type = 'Csctype';

    /**
     * Load the options for this dataset and include the record's current value if necessary.
     *
     * @return array Select options with localized labels where available.
     */
    protected function getOptions(): array
    {
        $options = parent::getOptions();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $kind = (string) $this->element['dataset'];
        $values = GeographicTypes::values(
            $db,
            $kind,
            (int) $this->form->getValue('country_id'),
            (string) $this->form->getValue('country_code')
        );

        $prefix = $kind === 'postcodes' ? 'COM_CSC_POSTCODE_TYPE_OPTION_' : 'COM_CSC_TYPE_OPTION_';
        foreach ($values as $value) {
            $key = $prefix . strtoupper(str_replace(' ', '_', $value));
            $label = Text::_($key);
            $label = htmlspecialchars($label === $key ? $value : $label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $options[] = HTMLHelper::_('select.option', $value, $label);
        }

        $current = (string) $this->value;
        if ($current !== '' && !in_array($current, $values, true)) {
            $label = Text::sprintf('COM_CSC_TYPE_SAVED_VALUE', $current);
            $options[] = HTMLHelper::_('select.option', $current, htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        }

        return $options;
    }
}
