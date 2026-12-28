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
 * View class for a list of states.
 *
 * @since  1.6
 */
class CscViewStates extends JViewLegacy
{
	/**
	 * An array of items
	 *
	 * @var  array
	 */
	protected $items;

	/**
	 * The pagination object
	 *
	 * @var  JPagination
	 */
	protected $pagination;

	/**
	 * The model state
	 *
	 * @var  object
	 */
	protected $state;

	/**
	 * Form object for search filters
	 *
	 * @var  JForm
	 */
	public $filterForm;

	/**
	 * The active search filters
	 *
	 * @var  array
	 */
	public $activeFilters;

	/**
	 * The sidebar markup
	 *
	 * @var  string
	 */
	protected $sidebar;

	/**
	 * Display the view.
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  mixed  A string if successful, otherwise an Error object.
	 */
	public function display($tpl = null)
	{
		$this->items         = $this->get('Items');
		$this->pagination    = $this->get('Pagination');
		$this->state         = $this->get('State');
		$this->filterForm    = $this->get('FilterForm');
		$this->activeFilters = $this->get('ActiveFilters');

		// Check for errors.
		if (count($errors = $this->get('Errors')))
		{
			throw new Exception(implode("\n", $errors), 500);
		}

		CscHelper::addSubmenu('states');

		$this->addToolbar();
		$this->sidebar = JHtmlSidebar::render();

		return parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @return void
	 *
	 * @since    1.6
	 */
	protected function addToolbar()
	{
		$canDo = CscHelper::getActions();

		JToolBarHelper::title(JText::_('COM_CSC_TITLE_STATES'), 'list states');

		if ($canDo->get('core.create'))
		{
			JToolBarHelper::addNew('state.add');
		}

		if (isset($this->items[0]))
		{
			if ($canDo->get('core.edit'))
			{
				JToolBarHelper::editList('state.edit');
			}

			if ($canDo->get('core.edit.state'))
			{
				JToolBarHelper::publish('states.publish', 'JTOOLBAR_PUBLISH', true);
				JToolBarHelper::unpublish('states.unpublish', 'JTOOLBAR_UNPUBLISH', true);
				JToolbarHelper::checkin('states.checkin');
			}

			if ($this->state->get('filter.state') == -2 && $canDo->get('core.delete'))
			{
				JToolBarHelper::deleteList('JGLOBAL_CONFIRM_DELETE', 'states.delete', 'JTOOLBAR_EMPTY_TRASH');
			}
			elseif ($canDo->get('core.edit.state'))
			{
				JToolBarHelper::trash('states.trash');
			}
		}

		if ($canDo->get('core.admin') || $canDo->get('core.options'))
		{
			JToolBarHelper::preferences('com_csc');
		}

		JHtmlSidebar::setAction('index.php?option=com_csc&view=states');
	}

	/**
	 * Method to order fields 
	 *
	 * @return void 
	 */
	protected function getSortFields()
	{
		return array(
			'a.state'     => JText::_('JSTATUS'),
			'a.name'      => JText::_('COM_CSC_HEADING_NAME'),
			'a.native'    => JText::_('COM_CSC_HEADING_NATIVE'),
			'c.name'      => JText::_('COM_CSC_HEADING_COUNTRY_ID'),
			'a.fips_code' => JText::_('COM_CSC_HEADING_FIPS_CODE'),
			'a.iso2'      => JText::_('COM_CSC_HEADING_ISO2'),
			'a.id'        => JText::_('JGRID_HEADING_ID'),
		);
	}
}
