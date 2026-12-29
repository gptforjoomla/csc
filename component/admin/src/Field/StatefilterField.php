<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Field;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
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
        $countries = Datasets::filterIds($this->form->getValue('country_id', 'filter'));
        if ($countries === []) {
            return $options;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select($db->quoteName('id', 'value'))
            ->select($db->quoteName('name', 'text'))
            ->from($db->quoteName('#__csc_states'))
            ->whereIn($db->quoteName('country_id'), $countries, ParameterType::INTEGER)
            ->order($db->quoteName('name') . ', ' . $db->quoteName('id'));

        return array_merge($options, $db->setQuery($query)->loadObjectList());
    }
}
