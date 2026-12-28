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
 * Component Controller
 *
 * @since  1.5
 */
class CscController extends JControllerLegacy
{
	/**
	 * The default view.
	 *
	 * @var    string
	 * @since  1.6
	 */
	protected $default_view = 'countries';

	/**
	 * Method to display a view.
	 *
	 * @param   boolean  $cachable   If true, the view output will be cached
	 * @param   array    $urlparams  An array of safe URL parameters and their variable types, for valid values see {@link JFilterInput::clean()}.
	 *
	 * @return  ContactController  This object to support chaining.
	 *
	 * @since   1.5
	 */
	public function display($cachable = false, $urlparams = array())
	{
		JLoader::register('CscHelper', JPATH_ADMINISTRATOR . '/components/com_csc/helpers/csc.php');

		$view   = $this->input->get('view', 'countries');
		$layout = $this->input->get('layout', 'default');
		$id     = $this->input->getInt('id');

		// Check for edit form.
		if ($view == 'country' && $layout == 'edit' && !$this->checkEditId('com_csc.edit.country', $id))
		{
			// Somehow the person just went to the form - we don't allow that.
			$this->setError(JText::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id));
			$this->setMessage($this->getError(), 'error');
			$this->setRedirect(JRoute::_('index.php?option=com_csc&view=countries', false));

			return false;
		}

		// Check for edit form.
		if ($view == 'state' && $layout == 'edit' && !$this->checkEditId('com_csc.edit.state', $id))
		{
			// Somehow the person just went to the form - we don't allow that.
			$this->setError(JText::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id));
			$this->setMessage($this->getError(), 'error');
			$this->setRedirect(JRoute::_('index.php?option=com_csc&view=states', false));

			return false;
		}

		// Check for edit form.
		if ($view == 'city' && $layout == 'edit' && !$this->checkEditId('com_csc.edit.city', $id))
		{
			// Somehow the person just went to the form - we don't allow that.
			$this->setError(JText::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id));
			$this->setMessage($this->getError(), 'error');
			$this->setRedirect(JRoute::_('index.php?option=com_csc&view=cities', false));

			return false;
		}

		return parent::display();
	}
}
