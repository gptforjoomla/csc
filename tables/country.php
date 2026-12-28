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
 * Country Table class
 *
 * @since  1.6
 */
class CscTableCountry extends JTable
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
		parent::__construct('#__csc_countries', 'id', $db);
		$this->setColumnAlias('published', 'state');
	}

	/**
	 * Stores a country.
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
	 * Overloaded bind function to pre-process the params.
	 *
	 * @param   array  $array   Named array
	 * @param   mixed  $ignore  Optional array or list of parameters to ignore
	 *
	 * @return  null|string  null is operation was satisfactory, otherwise returns an error
	 *
	 * @see     JTable:bind
	 * @since   1.5
     * @throws Exception
	 */
	public function bind($array, $ignore = '')
	{
		// Support for multiple field: region
		if (isset($array['region']))
		{
			if (is_array($array['region']))
			{
				$array['region'] = implode(',',$array['region']);
			}
			elseif (strpos($array['region'], ',') != false)
			{
				$array['region'] = explode(',',$array['region']);
			}
			elseif (strlen($array['region']) == 0)
			{
				$array['region'] = '';
			}
		}
		else
		{
			$array['region'] = '';
		}

		// Support for multiple field: subregion
		if (isset($array['subregion']))
		{
			if (is_array($array['subregion']))
			{
				$array['subregion'] = implode(',',$array['subregion']);
			}
			elseif (strpos($array['subregion'], ',') != false)
			{
				$array['subregion'] = explode(',',$array['subregion']);
			}
			elseif (strlen($array['subregion']) == 0)
			{
				$array['subregion'] = '';
			}
		}
		else
		{
			$array['subregion'] = '';
		}

		return parent::bind($array, $ignore);
	}

	/**
	 * Overloaded check function
	 *
	 * @return bool
	 */
	public function check()
	{
		// Check if name is unique
		if (!$this->isUnique('name'))
		{
			throw new Exception('Your <b>name</b> item "<b>' . $this->name . '</b>" already exists');
		}

		// Check if iso3 is unique
		if (!$this->isUnique('iso3'))
		{
			throw new Exception('Your <b>iso3</b> item "<b>' . $this->iso3 . '</b>" already exists');
		}

		// Check if iso2 is unique
		if (!$this->isUnique('iso2'))
		{
			throw new Exception('Your <b>iso2</b> item "<b>' . $this->iso2 . '</b>" already exists');
		}

		// Support for subform field timezones
		if (is_array($this->timezones))
		{
			$this->timezones = json_encode($this->timezones, JSON_UNESCAPED_UNICODE);
		}

		return true;
	}
}
