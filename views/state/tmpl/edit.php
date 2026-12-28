<?php
/**
 * @version    CVS: 3.0.0
 * @package    Com_Csc
 * @author     miniJOOMLA <info@minijoomla.com>
 * @copyright  2021 miniJOOMLA
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

// Include the component HTML helpers.
JHtml::addIncludePath(JPATH_COMPONENT . '/helpers/html');

JHtml::_('behavior.formvalidator');
JHtml::_('behavior.keepalive');
JHtml::_('formbehavior.chosen', 'select');

JFactory::getDocument()->addScriptDeclaration('
	Joomla.submitbutton = function(task)
	{
		if (task == "state.cancel" || document.formvalidator.isValid(document.getElementById("state-form")))
		{
			Joomla.submitform(task, document.getElementById("state-form"));
		}
	};
');
?>

<form action="<?php echo JRoute::_('index.php?option=com_csc&layout=edit&id=' . (int) $this->item->id); ?>"	method="post" name="adminForm" id="state-form" class="form-validate form-horizontal">

	<div class="row-fluid form-horizontal-desktop float-cols" >
		<div class="span4">
			<fieldset class="adminform">
				<legend><?php echo JText::_('COM_CSC_FIELDSET_NAME'); ?></legend>
				<?php echo $this->form->renderField('name'); ?>
				<?php echo $this->form->renderField('native'); ?>
				<?php echo $this->form->renderField('country_id'); ?>
			</fieldset>
		</div>
		<div class="span4">
			<fieldset class="adminform">
				<legend><?php echo JText::_('COM_CSC_FIELDSET_ISOANDCODES'); ?></legend>
				<?php echo $this->form->renderField('fips_code'); ?>
				<?php echo $this->form->renderField('iso2'); ?>
				<?php echo $this->form->renderField('wikiDataId'); ?>
			</fieldset>
		</div>
		<div class="span4">
			<fieldset class="adminform">
				<legend><?php echo JText::_('COM_CSC_FIELDSET_GEO'); ?></legend>
				<?php echo $this->form->renderField('latitude'); ?>
				<?php echo $this->form->renderField('longitude'); ?>
			</fieldset>
		</div>
	</div>

	<input type="hidden" name="task" value=""/>
	<?php echo JHtml::_('form.token'); ?>
</form>
