<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Model;

use Gptforjoomla\Component\Csc\Administrator\Service\Overrides;
use Gptforjoomla\Component\Csc\Administrator\Service\Publication;
use Joomla\Database\ParameterType;

\defined('_JEXEC') || die;

final class CountyModel extends CatalogueItemModel
{
    protected const KIND = 'counties';

    /** List both the primary state and states linked through the county membership table. */
    public function getMemberStates(object $county): array
    {
        $db = $this->getDatabase();
        $id = (int) $county->id;
        $direct = (int) $county->state_id;
        $query = $db->getQuery(true)->select('s.id')->from('#__csc_states s')
            ->where('(s.id = :direct OR EXISTS (SELECT 1 FROM #__csc_county_states link'
                . ' WHERE link.county_id = :county AND link.state_id = s.id))')
            ->bind(':direct', $direct, ParameterType::INTEGER)->bind(':county', $id, ParameterType::INTEGER)
            ->order('name ASC, s.id ASC');
        $query->select(Overrides::column($db, $query, 'states', 's', 'name') . ' AS name')
            ->select('CASE WHEN ' . Publication::condition('states', 's') . ' THEN 1 ELSE 0 END AS effective_state');

        return $db->setQuery($query)->loadObjectList();
    }
}
