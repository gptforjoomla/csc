<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Model;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') || die;

final class DashboardModel extends BaseDatabaseModel
{
    /**
     * Get exact counts of the reference records and local changes in one database round trip.
     *
     * @return array<string, int|string> Counts keyed by administrator view.
     */
    public function getCounts(): array
    {
        $db = $this->getDatabase();
        $tables = ['overrides' => '#__csc_overrides'];
        foreach (array_keys(Datasets::LABELS) as $kind) {
            $tables[$kind] = Datasets::table($kind);
        }

        $query = $db->getQuery(true);
        foreach ($tables as $kind => $table) {
            $count = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName($table));
            $query->select('(' . $count . ') AS ' . $db->quoteName($kind));
        }

        return $db->setQuery($query)->loadAssoc() ?? [];
    }
}
