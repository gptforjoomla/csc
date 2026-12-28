<?php
/**
 * @version    CVS: 3.0.0
 * @package    Com_Csc
 * @author     miniJOOMLA <info@minijoomla.com>
 * @copyright  2021 miniJOOMLA
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
 
defined('_JEXEC') or die;

/**
 * Methods supporting a list of countries records.
 *
 * @since  1.6
 */
class CscModelCountries extends JModelList
{
	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see     JControllerLegacy
	 * @since   1.6
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'id', 'a.id',
				'created_at', 'a.created_at',
				'updated_at', 'a.updated_at',
				'state', 'a.state',
				'created_by', 'a.created_by',
				'updated_by', 'a.updated_by',
				'name', 'a.name',
				'native', 'a.native',
				'count_states',
				'iso3', 'a.iso3',
				'iso2', 'a.iso2',
				'currency', 'a.currency',
				'phonecode', 'a.phonecode',
				'region', 'a.region',
				'subregion', 'a.subregion',
				'capital', 'a.capital',
				'latitude', 'a.latitude',
				'longitude', 'a.longitude',
				'emoji', 'a.emoji',
				'emojiU', 'a.emojiU',
				'wikiDataId', 'a.wikiDataId',
				'timezones', 'a.timezones',
			);
		}

		parent::__construct($config);
	}

	/**
	 * Method to auto-populate the model state.
	 *
	 * Note. Calling getState in this method will result in recursion.
	 *
	 * @param   string  $ordering   An optional ordering field.
	 * @param   string  $direction  An optional direction (asc|desc).
	 *
	 * @return  void
	 *
	 * @since   1.6
	 */
	protected function populateState($ordering = 'a.name', $direction = 'asc')
	{
        // List state information.
        parent::populateState($ordering, $direction);

        $context = $this->getUserStateFromRequest($this->context.'.filter.search', 'filter_search');
        $this->setState('filter.search', $context);

        JLoader::register('FieldsHelper', JPATH_ADMINISTRATOR . '/components/com_fields/helpers/fields.php');
        // Split context into component and optional section
        $parts = FieldsHelper::extract($context);

        if ($parts)
        {
            $this->setState('filter.component', $parts[0]);
            $this->setState('filter.section', $parts[1]);
        }
	}

	/**
	 * Method to get a store id based on model configuration state.
	 *
	 * This is necessary because the model is used by the component and
	 * different modules that might need different sets of data or different
	 * ordering requirements.
	 *
	 * @param   string  $id  A prefix for the store id.
	 *
	 * @return   string A store id.
	 *
	 * @since    1.6
	 */
	protected function getStoreId($id = '')
	{
		// Compile the store id.
		$id .= ':' . $this->getState('filter.search');
		$id .= ':' . $this->getState('filter.state');

		return parent::getStoreId($id);
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return   JDatabaseQuery
	 *
	 * @since    1.6
	 */
	protected function getListQuery()
	{
		// Create a new query object.
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		// Select the required fields from the table.
		$query->select(
			$this->getState(
				'list.select', 'DISTINCT a.id, a.name, a.native, a.iso3, a.iso2, a.region, a.subregion, a.currency, a.capital, a.emoji, a.phonecode, a.state, a.checked_out, a.checked_out_time'
			)
		);
		$query->from('`#__csc_countries` AS a');

		// Join over the users for the checked out user
		$query->select("uc.name AS editor");
		$query->join("LEFT", "#__users AS uc ON uc.id = a.checked_out");

		// Join over the states for count states
		$query->select('COUNT(s.id) AS count_states');
		$query->join('LEFT', '#__csc_states AS s ON s.country_id = a.id');
		$query->group('a.id, a.name, a.native, a.iso3, a.iso2, a.region, a.subregion, a.currency, a.capital, a.emoji, a.phonecode, a.state, a.checked_out, a.checked_out_time, uc.name');

		// Filter by published state
		$published = $this->getState('filter.state');

		if (is_numeric($published))
		{
			$query->where('a.state = ' . (int) $published);
		}
		elseif (empty($published))
		{
			$query->where('(a.state IN (0, 1))');
		}

		// Filter by search in title
		$search = $this->getState('filter.search');

		if (!empty($search))
		{
			if (stripos($search, 'id:') === 0)
			{
				$query->where('a.id = ' . (int) substr($search, 3));
			}
			elseif (stripos($search, 'iso2:') === 0)
			{
				$query->where('a.iso2 = ' . $db->Quote(substr($search, 5)));
			}
			elseif (stripos($search, 'iso3:') === 0)
			{
				$query->where('a.iso3 = ' . $db->Quote(substr($search, 5)));
			}
			else
			{
				$search = $db->Quote('%' . $db->escape($search, true) . '%');
				$query->where('( a.name LIKE ' . $search . '  OR  a.native LIKE ' . $search . ' )');
			}
		}

		// Filtering region
		$filter_region = $this->state->get("filter.region");

		if ($filter_region !== null && (is_numeric($filter_region) || !empty($filter_region)))
		{
			if ($filter_region == '-') $filter_region = '';
			$query->where("a.region = '".$db->escape($filter_region)."'");
		}

		// Filtering subregion
		$filter_subregion = $this->state->get("filter.subregion");

		if ($filter_subregion !== null && (is_numeric($filter_subregion) || !empty($filter_subregion)))
		{
			if ($filter_subregion == '-') $filter_subregion = '';
			$query->where("a.subregion = '".$db->escape($filter_subregion)."'");
		}

		// Add the list ordering clause.
		$orderCol  = $this->state->get('list.ordering', 'name');
		$orderDirn = $this->state->get('list.direction', 'ASC');

		if ($orderCol && $orderDirn)
		{
			$query->order($db->escape($orderCol . ' ' . $orderDirn));
		}

		return $query;
	}

	/**
	 * Get an array of data items
	 *
	 * @return mixed Array of data items on success, false on failure.
	 */
	public function getItems()
	{
		$items = parent::getItems();

		foreach ($items as $oneItem)
		{
			if ($oneItem->region) $oneItem->region = JText::_('COM_CSC_COUNTRIES_REGION_OPTION_' . strtoupper($oneItem->region));
			if ($oneItem->subregion) $oneItem->subregion = JText::_('COM_CSC_COUNTRIES_SUBREGION_OPTION_' . strtoupper(str_replace(' ', '_', $oneItem->subregion)));
		}

		return $items;
	}
}
