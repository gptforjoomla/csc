<?php

declare(strict_types=1);

namespace Gptforjoomla\Plugin\Fields\Csc\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') || die;

final class CscparentField extends ListField
{
    protected $type = 'Cscparent';

    /** Offer other published CSC fields in the current Joomla field context. */
    protected function getOptions(): array
    {
        $options = parent::getOptions();
        $context = (string) $this->form->getValue('context');
        $id = (int) $this->form->getValue('id');
        if ($context === '' && $id > 0) {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->getQuery(true)->select($db->quoteName('context'))->from($db->quoteName('#__fields'))
                ->where($db->quoteName('id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER);
            $context = (string) $db->setQuery($query)->loadResult();
        }
        if ($context === '') {
            $context = Factory::getApplication()->getInput()->getCmd('context');
        }
        if ($context === '') {
            return $options;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)->select($db->quoteName(['id', 'title']))->from($db->quoteName('#__fields'))
            ->where($db->quoteName('context') . ' = :context')->bind(':context', $context)
            ->where($db->quoteName('id') . ' <> :id')->bind(':id', $id, ParameterType::INTEGER)
            ->where($db->quoteName('type') . ' = ' . $db->quote('csc'))
            ->where($db->quoteName('state') . ' = 1')
            ->order($db->quoteName(['title', 'id']));

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $options[] = HTMLHelper::_('select.option', $row->id, $row->title . ' (#' . $row->id . ')');
        }

        return $options;
    }
}
