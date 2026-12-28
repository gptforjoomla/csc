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
 * City Table class
 *
 * @since  1.6
 */
class CscTableCity extends JTable
{
	/**
	 * Check if a field is unique
	 *
	 * @param   string  $field  Name of the field
	 *
	 * @return bool True if unique
	 */
	private function isUnique ($field)
	{
		$db = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query
			->select($db->quoteName($field))
			->from($db->quoteName($this->_tbl))
			->where($db->quoteName('state_id') . ' = ' . $db->quote($this->state_id))
			->where($db->quoteName($field) . ' = ' . $db->quote($this->$field))
			->where($db->quoteName('id') . ' <> ' . (int) $this->{$this->_tbl_key});

		$db->setQuery($query);
		$db->execute();

		return ($db->getNumRows() == 0) ? true : false;
	}

	/**
	 * Constructor
	 *
	 * @param   JDatabaseDriver  &$db  A database connector object
	 */
	public function __construct(&$db)
	{
		parent::__construct('#__csc_cities', 'id', $db);
		$this->setColumnAlias('published', 'state');
	}

	/**
	 * Stores a city.
	 *
	 * @param   boolean  $updateNulls  True to update fields even if they are null.
	 *
	 * @return  boolean  True on success, false on failure.
	 *
	 * @since   1.6
	 */
	public function store($updateNulls = false)
	{
		$date   = JFactory::getDate()->toSql();
		$userId = JFactory::getUser()->id;

		if ($this->id)
		{
			// Existing item
			$this->updated_at = $date;
			$this->updated_by = $userId;
		}
		else
		{
			$this->created_at = $date;
			$this->created_by = $userId;
		}

		return parent::store($updateNulls);
	}

	/**
	 * Overloaded check function
	 *
	 * @return bool
	 */
	public function check()
	{
		// Check if city for state is unique
		if (!$this->isUnique('name'))
		{
			throw new Exception('Your <b>name</b> item "<b>' . $this->name . '</b>" already exists for this state');
		}

		return true;
	}
}
