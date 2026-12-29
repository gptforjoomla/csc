<?php

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') || die;
?>
<?php if ((int) $this->item->state === 1 && (int) $this->item->effective_state === 0) : ?>
    <p class="alert alert-warning"><?php echo Text::_('COM_CSC_INHERITED_UNPUBLISHED_HINT'); ?></p>
<?php endif; ?>
<form action="<?php echo Route::_('index.php?option=com_csc&view=' . $this->getName() . '&layout=edit&id=' . (int) $this->item->id); ?>"
    method="post" id="adminForm" name="adminForm" class="form-validate">
    <?php
    $heading = $this->form->getField($this->getName() === 'postcode' ? 'code' : 'name');
    $native = $this->form->getField('native');
    ?>
    <div class="row title-alias form-vertical mb-3">
        <div class="col-12 col-md-6">
            <?php echo $heading->renderField(); ?>
        </div>
        <?php if ($native) : ?>
            <div class="col-12 col-md-6">
                <?php echo $native->renderField(); ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="main-card">
        <?php $tabs = 'csc-' . $this->getName() . '-tabs'; ?>
        <?php echo HTMLHelper::_('uitab.startTabSet', $tabs, ['active' => 'identity', 'recall' => true, 'breakpoint' => 768]); ?>
        <?php foreach ($this->form->getFieldsets() as $fieldset) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', $tabs, $fieldset->name, Text::_($fieldset->label)); ?>
            <?php if ($fieldset->name === 'translations') : ?>
                <?php $translations = $this->form->getField('translations'); ?>
                <div class="hide-aware-inline-help d-none mb-2">
                    <small class="form-text"><?php echo Text::_($translations->description); ?></small>
                </div>
                <?php echo $translations->input; ?>
                <?php echo HTMLHelper::_('uitab.endTab'); ?>
                <?php continue; ?>
            <?php endif; ?>
            <?php $showSidebar = $fieldset->name === 'identity'; ?>
            <?php if ($showSidebar) : ?>
                <div class="row">
                    <div class="col-lg-9">
            <?php endif; ?>
            <fieldset class="<?php echo $showSidebar ? 'adminform' : 'options-form'; ?>">
                <legend class="visually-hidden"><?php echo Text::_($fieldset->label); ?></legend>
                <?php foreach ($this->form->getFieldset($fieldset->name) as $field) : ?>
                    <?php if (!in_array($field->fieldname, [$heading->fieldname, 'native', 'state', 'featured'], true)) : ?>
                        <?php echo $field->renderField(); ?>
                        <?php if ($field->fieldname === 'longitude') : ?>
                            <?php echo LayoutHelper::render('map-link', [
                                'latitude' => $this->form->getValue('latitude'),
                                'longitude' => $field->value,
                                'track' => true,
                            ], __DIR__); ?>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endforeach; ?>
            </fieldset>
            <?php if ($showSidebar) : ?>
                    </div>
                    <div class="col-lg-3">
                        <fieldset class="form-vertical">
                            <legend class="visually-hidden"><?php echo Text::_('JGLOBAL_FIELDSET_PUBLISHING'); ?></legend>
                            <?php echo $this->form->renderField('state'); ?>
                            <?php echo $this->form->renderField('featured'); ?>
                        </fieldset>
                    </div>
                </div>
            <?php endif; ?>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endforeach; ?>

        <?php $localFields = $this->getModel()->getLocalFields(); ?>
        <?php if ($localFields !== []) : ?>
            <?php echo HTMLHelper::_('uitab.addTab', $tabs, 'restore', Text::_('COM_CSC_RESET_LOCAL')); ?>
            <fieldset class="options-form">
                <legend class="visually-hidden"><?php echo Text::_('COM_CSC_RESET_LOCAL'); ?></legend>
                <p><?php echo Text::_('COM_CSC_RESET_LOCAL_HINT'); ?></p>
                <?php foreach ($localFields as $field) : ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="csc_reset[]"
                            value="<?php echo $this->escape($field); ?>" id="csc-reset-<?php echo $this->escape($field); ?>">
                        <label class="form-check-label" for="csc-reset-<?php echo $this->escape($field); ?>">
                            <?php echo $this->escape($this->form->getField($field)->title); ?>
                        </label>
                    </div>
                <?php endforeach; ?>
            </fieldset>
            <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php endif; ?>
        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
