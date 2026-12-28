<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') || die;

final class StatefilterField extends ListField
{
    protected $type = 'Statefilter';

    protected function getOptions(): array
    {
        $options = parent::getOptions();
        $country = (int) $this->form->getValue('country_id', 'filter');
        if ($country < 1) {
            return $options;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('id', 'value'))
            ->select($db->quoteName('name', 'text'))
            ->from($db->quoteName('#__csc_states'))
            ->where('country_id = :country')
            ->bind(':country', $country, ParameterType::INTEGER)
            ->order($db->quoteName('name') . ', ' . $db->quoteName('id'));

        return array_merge($options, $db->setQuery($query)->loadObjectList());
    }
}
