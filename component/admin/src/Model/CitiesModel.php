<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Model;

\defined('_JEXEC') || die;

final class CitiesModel extends CatalogueModel
{
    protected const KIND = 'cities';

    /**
     * Resolve the requested page of IDs before loading the display values for those cities.
     *
     * @param \Joomla\Database\DatabaseQuery $query Catalogue query with its bound filters.
     * @param int $limitstart First row of the requested page.
     * @param int $limit Number of rows to display, or zero to return all rows.
     * @return object[] Cities with their effective values and publication state.
     */
    protected function _getList($query, $limitstart = 0, $limit = 0)
    {
        $display = clone $query;
        if ((int) $limit < 1) {
            $this->selectParentNames($display);

            return parent::_getList($display, $limitstart, $limit);
        }

        // The inner query retains filters and ordering, so pagination uses effective catalogue values.
        $page = clone $query;
        $page->clear('select')->select('a.id')->setLimit($limit, $limitstart);

        // The original bindings still apply inside the page query. Display expressions run only for its rows.
        $display->clear('where')->innerJoin('(' . $page . ') AS city_page ON city_page.id = a.id');
        $this->selectParentNames($display);

        return parent::_getList($display);
    }
}
