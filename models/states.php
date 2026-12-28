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
 * Methods supporting a list of states records.
 *
 * @since  1.6
 */
class CscModelStates extends JModelList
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
				'id', 'a.`id`',
				'country_code', 'a.`country_code`',
				'created_at', 'a.`created_at`',
				'updated_at', 'a.`updated_at`',
				'flag', 'a.`flag`',
				'state', 'a.`state`',
				'created_by', 'a.`created_by`',
				'updated_by', 'a.`updated_by`',
				'name', 'a.`name`',
				'native', 'a.`native`',
				'country_id', 'a.`country_id`',
				'country', 'c.`name`',
				'fips_code', 'a.`fips_code`',
				'iso2', 'a.`iso2`',
				'latitude', 'a.`latitude`',
				'longitude', 'a.`longitude`',
				'wikiDataId', 'a.`wikiDataId`',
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

		$this->setState('filter.country_id', $this->getUserStateFromRequest($this->context . '.filter.country_id', 'filter_country_id', null, 'int'));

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
				'list.select', 'DISTINCT a.id, a.name, a.native, a.country_id, a.fips_code, a.iso2, a.state, a.checked_out, a.checked_out_time'
			)
		);
		$query->from('`#__csc_states` AS a');

		// Join over the users for the checked out user
		$query->select("uc.name AS editor");
		$query->join("LEFT", "#__users AS uc ON uc.id = a.checked_out");

		// Join over the foreign key 'country_id'
		$query->select('c.name AS country');
		$query->join('LEFT', '#__csc_countries AS c ON c.id = a.country_id');

		// Join over the cities for count cities
		$query->select('COUNT(ci.id) AS count_cities');
		$query->join('LEFT', '#__csc_cities AS ci ON ci.state_id = a.id');
		$query->group('a.id, a.name, a.native, a.country_id, a.fips_code, a.iso2, a.state, a.checked_out, a.checked_out_time, uc.name, c.name');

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
			else
			{
				$search = $db->Quote('%' . $db->escape($search, true) . '%');
				$query->where('( a.name LIKE ' . $search . '  OR  a.native LIKE ' . $search . ' )');
			}
		}

		// Filtering country_id
		$filter_country_id = $this->state->get("filter.country_id");

		if ($filter_country_id !== null && !empty($filter_country_id))
		{
			$query->where("a.country_id = '".$db->escape($filter_country_id)."'");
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
}
