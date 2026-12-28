<?php
/**
 * @version    CVS: 3.0.0
 * @package    Com_Csc
 * @author     miniJOOMLA <info@minijoomla.com>
 * @copyright  2021 miniJOOMLA
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

JHtml::addIncludePath(JPATH_COMPONENT . '/helpers/html');

JHtml::_('bootstrap.tooltip');
JHtml::_('behavior.multiselect');
JHtml::_('formbehavior.chosen', 'select');

$user      = JFactory::getUser();
$userId    = $user->get('id');
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>

<form action="<?php echo JRoute::_('index.php?option=com_csc&view=countries'); ?>" method="post" name="adminForm" id="adminForm">
	<?php if (!empty($this->sidebar)): ?>
	<div id="j-sidebar-container" class="span2">
		<?php echo $this->sidebar; ?>
	</div>
	<div id="j-main-container" class="span10">
	<?php else : ?>
	<div id="j-main-container">
	<?php endif; ?>
		<?php echo JLayoutHelper::render('joomla.searchtools.default', array('view' => $this)); ?>
		<div class="clearfix"></div>
		<?php if (empty($this->items)) : ?>
		<div class="alert alert-no-items">
			<?php echo JText::_('JGLOBAL_NO_MATCHING_RESULTS'); ?>
		</div>
		<?php else : ?>
		<table class="table table-striped" id="countryList">
			<thead>
				<tr>
					<th width="1%" class="center">
						<?php echo JHtml::_('grid.checkall'); ?>
					</th>
					<th width="1%" class="nowrap center">
						<?php echo JHtml::_('searchtools.sort', 'JSTATUS', 'a.state', $listDirn, $listOrder); ?>
					</th>
					<th class='nowrap'>
						<?php echo JHtml::_('searchtools.sort',  'COM_CSC_HEADING_NAME', 'a.name', $listDirn, $listOrder); ?>
					</th>
					<th class='nowrap'>
						<?php echo JHtml::_('searchtools.sort',  'COM_CSC_HEADING_NATIVE', 'a.native', $listDirn, $listOrder); ?>
					</th>
					<th class='hidden-phone'>
						<?php echo JHtml::_('searchtools.sort',  'COM_CSC_HEADING_COUNT_STATES', 'count_states', $listDirn, $listOrder); ?>
					</th>
					<th class='hidden-phone'>
						<?php echo JHtml::_('searchtools.sort',  'COM_CSC_HEADING_ISO3', 'a.iso3', $listDirn, $listOrder); ?>
					</th>
					<th class='hidden-phone'>
						<?php echo JHtml::_('searchtools.sort',  'COM_CSC_HEADING_ISO2', 'a.iso2', $listDirn, $listOrder); ?>
					</th>
					<th class='hidden-phone'>
						<?php echo JHtml::_('searchtools.sort',  'COM_CSC_HEADING_CURRENCY', 'a.currency', $listDirn, $listOrder); ?>
					</th>
					<th class='hidden-phone'>
						<?php echo JHtml::_('searchtools.sort',  'COM_CSC_HEADING_PHONECODE', 'a.phonecode', $listDirn, $listOrder); ?>
					</th>
					<th class='hidden-phone'>
						<?php echo JHtml::_('searchtools.sort',  'COM_CSC_HEADING_REGION', 'a.region', $listDirn, $listOrder); ?>
					</th>
					<th class='hidden-phone'>
						<?php echo JHtml::_('searchtools.sort',  'COM_CSC_HEADING_SUBREGION', 'a.subregion', $listDirn, $listOrder); ?>
					</th>
					<th class='hidden-phone'>
						<?php echo JHtml::_('searchtools.sort',  'COM_CSC_HEADING_CAPITAL', 'a.capital', $listDirn, $listOrder); ?>
					</th>
					<th class='hidden-phone'>
						<?php echo JText::_('COM_CSC_HEADING_EMOJI'); ?>
					</th>
					<th class='hidden-phone'>
						<?php echo JHtml::_('searchtools.sort',  'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?>
					</th>	
				</tr>
			</thead>
			<tfoot>
				<tr>
					<td colspan="14">
						<?php echo $this->pagination->getListFooter(); ?>
					</td>
				</tr>
			</tfoot>
			<tbody>
				<?php foreach ($this->items as $i => $item) :
					$canCreate  = $user->authorise('core.create', 'com_csc');
					$canEdit    = $user->authorise('core.edit', 'com_csc');
					$canCheckin = $user->authorise('core.manage', 'com_csc');
					$canChange  = $user->authorise('core.edit.state', 'com_csc');
				?>
				<tr class="row<?php echo $i % 2; ?>">
					<td class="center">
						<?php echo JHtml::_('grid.id', $i, $item->id); ?>
					</td>
					<td class="center">
						<?php echo JHtml::_('jgrid.published', $item->state, $i, 'countries.', $canChange, 'cb'); ?>
					</td>
					<td class="has-context">
						<div class="pull-left break-word">
						<?php if ($item->checked_out) : ?>
							<?php echo JHtml::_('jgrid.checkedout', $i, $item->editor, $item->checked_out_time, 'countries.', $canCheckin); ?>
						<?php endif; ?>
						<?php if ($canEdit) : ?>
							<a href="<?php echo JRoute::_('index.php?option=com_csc&task=country.edit&id='.(int) $item->id); ?>"><?php echo $this->escape($item->name); ?></a>
						<?php else : ?>
							<?php echo $this->escape($item->name); ?>
						<?php endif; ?>
						</div>
					</td>
					<td>
						<?php echo $item->native; ?>
					</td>
					<td>
						<a href="<?php echo JRoute::_('index.php?option=com_csc&view=states&filter_country_id=' . (int) $item->id); ?>"><?php echo $item->count_states; ?></a>
					</td>
					<td class="hidden-phone">
						<?php echo $item->iso3; ?>
					</td>
					<td class="hidden-phone">
						<?php echo $item->iso2; ?>
					</td>
					<td class="hidden-phone">
						<?php echo $item->currency; ?>
					</td>
					<td class="hidden-phone">
						<?php echo $item->phonecode; ?>
					</td>
					<td class="hidden-phone">
						<?php echo $item->region; ?>
					</td>
					<td class="hidden-phone">
						<?php echo $item->subregion; ?>
					</td>
					<td class="hidden-phone">
						<?php echo $item->capital; ?>
					</td>
					<td class="hidden-phone">
						<?php echo $item->emoji; ?>
					</td>
					<td class="hidden-phone">
						<?php echo $item->id; ?>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php endif; ?>
		<input type="hidden" name="task" value=""/>
		<input type="hidden" name="boxchecked" value="0"/>
		<?php echo JHtml::_('form.token'); ?>
	</div>
</form>
