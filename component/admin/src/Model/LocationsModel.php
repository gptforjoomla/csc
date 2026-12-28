<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Model;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;

\defined('_JEXEC') || die;

final class LocationsModel extends ListModel
{
    protected function populateState($ordering = 'name', $direction = 'ASC'): void
    {
        $app = Factory::getApplication();
        $kind = $app->getInput()->getCmd('kind', 'countries');
        $kind = isset(Datasets::ALL[$kind]) ? $kind : 'countries';
        $this->context .= '.' . $kind;
        parent::populateState($ordering, $direction);
        $this->setState('dataset', $kind);
        $this->setState('filter.search', $this->getUserStateFromRequest($this->context . '.search', 'filter_search', '', 'string'));
    }

    protected function getListQuery()
    {
        $db = $this->getDatabase();
        $kind = $this->getState('dataset');
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'name', 'native', 'state']))
            ->select($db->quoteName($kind === 'countries' ? 'iso2' : 'country_code', 'code'))
            ->from($db->quoteName(Datasets::table($kind)))
            ->order($db->quoteName('name') . ', ' . $db->quoteName('id'));
        $search = trim((string) $this->getState('filter.search'));
        if ($search !== '') {
            $needle = '%' . $db->escape($search, true) . '%';
            $query->where('(' . $db->quoteName('name') . ' LIKE :name OR ' . $db->quoteName('native') . ' LIKE :native)')
                ->bind(':name', $needle)
                ->bind(':native', $needle);
        }

        return $query;
    }
}
