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
 * Csc component helper.
 *
 * @since  1.6
 */
class CscHelper
{
	/**
	 * Configure the Linkbar.
	 *
	 * @param   string  $vName  The name of the active view.
	 *
	 * @return  void
	 *
	 * @since   1.6
	 */
	public static function addSubmenu($vName = '')
	{
		JHtmlSidebar::addEntry(
			JText::_('COM_CSC_TITLE_COUNTRIES'),
			'index.php?option=com_csc&view=countries',
			$vName == 'countries'
		);

		JHtmlSidebar::addEntry(
			JText::_('COM_CSC_TITLE_STATES'),
			'index.php?option=com_csc&view=states',
			$vName == 'states'
		);

		JHtmlSidebar::addEntry(
			JText::_('COM_CSC_TITLE_CITIES'),
			'index.php?option=com_csc&view=cities',
			$vName == 'cities'
		);
	}
	
	/**
	 * Gets a list of the actions that can be performed.
	 *
	 * @return    JObject
	 *
	 * @since    1.6
	 */
	public static function getActions()
	{
		$user   = JFactory::getUser();
		$result = new JObject;

		$assetName = 'com_csc';

		$actions = array(
			'core.admin', 'core.options', 'core.manage', 'core.create', 'core.edit', 'core.edit.state', 'core.delete'
		);

		foreach ($actions as $action)
		{
			$result->set($action, $user->authorise($action, $assetName));
		}

		return $result;
	}
}

