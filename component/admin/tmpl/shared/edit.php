<?php

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') || die;
?>
<?php if ((int) $this->item->state === 1 && (int) $this->item->effective_state === 0) : ?>
    <p class="alert alert-warning"><?php echo Text::_('COM_CSC_INHERITED_UNPUBLISHED_HINT'); ?></p>
<?php endif; ?>
<form action="<?php echo Route::_('index.php?option=com_csc&view=' . $this->getName() . '&layout=edit&id=' . (int) $this->item->id); ?>"
    method="post" id="adminForm" name="adminForm" class="form-validate">
    <?php foreach ($this->form->getFieldsets() as $fieldset) : ?>
        <fieldset class="card mb-3">
            <legend class="card-header h5"><?php echo Text::_($fieldset->label); ?></legend>
            <div class="card-body">
                <?php echo $this->form->renderFieldset($fieldset->name); ?>
            </div>
        </fieldset>
    <?php endforeach; ?>
    <?php $localFields = $this->getModel()->getLocalFields(); ?>
    <?php if ($localFields !== []) : ?>
        <fieldset class="card mb-3">
            <legend class="card-header h5"><?php echo Text::_('COM_CSC_RESET_LOCAL'); ?></legend>
            <div class="card-body">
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
            </div>
        </fieldset>
    <?php endif; ?>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
