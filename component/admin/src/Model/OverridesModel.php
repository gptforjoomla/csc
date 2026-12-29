<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Model;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Gptforjoomla\Component\Csc\Administrator\Service\Overrides;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;

\defined('_JEXEC') || die;

final class OverridesModel extends ListModel
{
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        $config['filter_fields'] = ['o.modified_at', 'o.dataset', 'o.record_key', 'o.field'];
        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'o.modified_at', $direction = 'DESC'): void
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = ''): string
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.dataset') . ':' . $this->getState('filter.search'));
    }

    protected function getListQuery()
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)->select($db->quoteName([
            'o.dataset', 'o.record_key', 'o.field', 'o.value', 'o.modified_by', 'o.modified_at',
        ]))->select($db->quoteName('u.name', 'editor'))
            ->from($db->quoteName('#__csc_overrides', 'o'))
            ->leftJoin($db->quoteName('#__users', 'u') . ' ON u.id = o.modified_by');

        $dataset = (string) $this->getState('filter.dataset');
        if (isset(Datasets::ITEM[$dataset])) {
            $query->where('o.dataset = :dataset')->bind(':dataset', $dataset);
        }

        $search = trim((string) $this->getState('filter.search'));
        if (preg_match('/^id:\s*(\d+)$/iD', $search, $matches)) {
            $recordKey = (string) (int) $matches[1];
            $query->where('o.record_key = :record_key')->bind(':record_key', $recordKey);
        } elseif ($search !== '') {
            $needle = '%' . $db->escape($search, true) . '%';
            $query->where('(o.record_key LIKE :record_key OR o.field LIKE :field OR o.value LIKE :value OR u.name LIKE :editor)')
                ->bind(':record_key', $needle)->bind(':field', $needle)->bind(':value', $needle)->bind(':editor', $needle);
        }

        $order = (string) $this->getState('list.ordering', 'o.modified_at');
        $direction = strtoupper((string) $this->getState('list.direction')) === 'ASC' ? 'ASC' : 'DESC';
        return $query->order($db->quoteName(in_array($order, $this->filter_fields, true) ? $order : 'o.modified_at') . ' ' . $direction)
            ->order('o.dataset ASC, o.record_key ASC, o.field ASC');
    }

    /** Fetch reference values using one query per source table on the current results page. */
    public function getItems()
    {
        $items = parent::getItems();
        if (!$items) {
            return $items;
        }

        $groups = [];
        foreach ($items as $item) {
            $item->source_exists = false;
            $item->reference = null;
            $item->record_name = '';
            if (isset(Datasets::ITEM[$item->dataset]) && ctype_digit((string) $item->record_key)
                && Overrides::supports($item->dataset, $item->field)) {
                $groups[$item->dataset][] = $item;
            }
        }

        $db = $this->getDatabase();
        foreach ($groups as $kind => $group) {
            $names = $kind === 'postcodes' ? 'code' : 'name';
            $ids = [];
            $columns = [$names => true];
            foreach ($group as $item) {
                $ids[(int) $item->record_key] = true;
                if (!isset(Overrides::FLAG_DEFAULTS[$item->field])) {
                    $columns[$item->field] = true;
                }
            }

            $query = $db->getQuery(true)->select($db->quoteName(['id', ...array_keys($columns)]))
                ->from($db->quoteName(Datasets::table($kind)))
                ->whereIn($db->quoteName('id'), array_keys($ids));
            $source = $db->setQuery($query)->loadAssocList('id');
            foreach ($group as $item) {
                $record = $source[(int) $item->record_key] ?? null;
                if ($record !== null) {
                    $item->source_exists = true;
                    $item->record_name = $record[$names] ?? '';
                    $item->reference = isset(Overrides::FLAG_DEFAULTS[$item->field])
                        ? (string) Overrides::FLAG_DEFAULTS[$item->field]
                        : $record[$item->field];
                }
            }
        }

        return $items;
    }
}
