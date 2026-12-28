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
		if (task == "country.cancel" || document.formvalidator.isValid(document.getElementById("country-form")))
		{
			Joomla.submitform(task, document.getElementById("country-form"));
		}
	};
');
?>

<form action="<?php echo JRoute::_('index.php?option=com_csc&layout=edit&id=' . (int) $this->item->id); ?>"	method="post" name="adminForm" id="country-form" class="form-validate form-horizontal">

	<?php echo JHtml::_('bootstrap.startTabSet', 'myTab', array('active' => 'Country')); ?>
	<?php echo JHtml::_('bootstrap.addTab', 'myTab', 'Country', JText::_('COM_CSC_TAB_COUNTRY', true)); ?>
	<div class="row-fluid">
		<div class="row-fluid form-horizontal-desktop float-cols" >
			<div class="span6">
				<fieldset class="adminform">
					<legend><?php echo JText::_('COM_CSC_FIELDSET_NAME'); ?></legend>
					<?php echo $this->form->renderField('name'); ?>
					<?php echo $this->form->renderField('native'); ?>
				</fieldset>
			</div>
			<div class="span6">
				<fieldset class="adminform">
					<legend><?php echo JText::_('COM_CSC_FIELDSET_ISOANDCODES'); ?></legend>
					<?php echo $this->form->renderField('iso3'); ?>
					<?php echo $this->form->renderField('iso2'); ?>
					<?php echo $this->form->renderField('currency'); ?>
					<?php echo $this->form->renderField('phonecode'); ?>
				</fieldset>
			</div>
		</div>
	</div>
	<?php echo JHtml::_('bootstrap.endTab'); ?>
	<?php echo JHtml::_('bootstrap.addTab', 'myTab', 'ExtraInformation', JText::_('COM_CSC_TAB_EXTRAINFORMATION', true)); ?>
	<div class="row-fluid">
		<div class="row-fluid form-horizontal-desktop float-cols" >
			<div class="span4">
				<fieldset class="adminform">
					<legend><?php echo JText::_('COM_CSC_FIELDSET_REGION'); ?></legend>
					<?php echo $this->form->renderField('region'); ?>
					<?php echo $this->form->renderField('subregion'); ?>
					<?php echo $this->form->renderField('capital'); ?>
				</fieldset>
			</div>
			<div class="span4">
				<fieldset class="adminform">
					<legend><?php echo JText::_('COM_CSC_FIELDSET_GEO'); ?></legend>
					<?php echo $this->form->renderField('latitude'); ?>
					<?php echo $this->form->renderField('longitude'); ?>
				</fieldset>
			</div>
			<div class="span4">
				<fieldset class="adminform">
					<legend><?php echo JText::_('COM_CSC_FIELDSET_EXTRA'); ?></legend>
					<?php echo $this->form->renderField('emoji'); ?>
					<?php echo $this->form->renderField('emojiU'); ?>
					<?php echo $this->form->renderField('wikiDataId'); ?>
				</fieldset>
			</div>
		</div>
	</div>
	<?php echo JHtml::_('bootstrap.endTab'); ?>
	<?php echo JHtml::_('bootstrap.addTab', 'myTab', 'TimeZones', JText::_('COM_CSC_TAB_TIMEZONES', true)); ?>
	<div class="row-fluid">
		<div class="span12 form-horizontal">
			<?php echo $this->form->getInput('timezones'); ?>
		</div>
	</div>
	<?php echo JHtml::_('bootstrap.endTab'); ?>

	<?php echo JHtml::_('bootstrap.endTabSet'); ?>

	<input type="hidden" name="task" value=""/>
	<?php echo JHtml::_('form.token'); ?>
</form>
