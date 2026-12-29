<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Field;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Gptforjoomla\Component\Csc\Administrator\Service\Overrides;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

final class RegionfilterField extends ListField
{
    protected $type = 'Regionfilter';

    /**
     * Load region or subregion identifiers using their effective names.
     *
     * @return array Available options, including the default choice from the form.
     */
    protected function getOptions(): array
    {
        $options = parent::getOptions();
        $kind = (string) $this->element['dataset'];
        if (!in_array($kind, ['regions', 'subregions'], true)) {
            return $options;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)->select($db->quoteName('a.id', 'value'))
            ->from($db->quoteName(Datasets::table($kind), 'a'));
        $name = Overrides::column($db, $query, $kind, 'a', 'name');
        $query->select($name . ' AS ' . $db->quoteName('text'))
            ->order($db->quoteName('text') . ', a.id');

        return array_merge($options, $db->setQuery($query)->loadObjectList());
    }
}
