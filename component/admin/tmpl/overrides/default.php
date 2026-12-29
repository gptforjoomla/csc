<?php

declare(strict_types=1);

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') || die;

$order = $this->state->get('list.ordering');
$direction = $this->state->get('list.direction');
$endpoint = Route::_('index.php?option=com_csc&view=overrides');
$value = static fn ($value, $field) => match (true) {
    $value === null => Text::_('COM_CSC_EMPTY_VALUE'),
    $field === 'state' => Text::_((int) $value === 1 ? 'JPUBLISHED' : 'JUNPUBLISHED'),
    $field === 'featured' => Text::_((int) $value === 1 ? 'JFEATURED' : 'JUNFEATURED'),
    default => (string) $value,
};
?>
<form action="<?php echo $endpoint; ?>" method="post" name="adminForm" id="adminForm">
    <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
    <?php if (!$this->items) : ?>
        <p class="alert alert-info"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></p>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table align-middle itemList">
                <caption class="visually-hidden"><?php echo Text::_('COM_CSC_OVERRIDES'); ?></caption>
                <thead>
                    <tr>
                        <?php if ($this->hasRestorableItems) : ?>
                            <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <?php endif; ?>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_CSC_DATASET', 'o.dataset', $direction, $order); ?></th>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_CSC_RECORD', 'o.record_key', $direction, $order); ?></th>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_CSC_FIELD', 'o.field', $direction, $order); ?></th>
                        <th scope="col"><?php echo Text::_('COM_CSC_REFERENCE_VALUE'); ?></th>
                        <th scope="col"><?php echo Text::_('COM_CSC_LOCAL_VALUE'); ?></th>
                        <th scope="col"><?php echo Text::_('COM_CSC_EDITOR'); ?></th>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_CSC_MODIFIED_AT', 'o.modified_at', $direction, $order); ?></th>
                        <th scope="col"><?php echo Text::_('COM_CSC_ACTIONS'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($this->items as $index => $item) : ?>
                        <?php
                        $label = $item->record_name ?: '#' . $item->record_key;
                        $fieldLabel = $this->fieldLabel($item->field);
                        $canRestore = $this->canRestore($item);
                        ?>
                        <tr>
                            <?php if ($this->hasRestorableItems) : ?>
                                <td class="text-center">
                                    <?php if ($canRestore) : ?>
                                        <?php
                                        $key = implode(':', [$item->dataset, (int) $item->record_key, $item->field]);
                                        echo HTMLHelper::_('grid.id', $index, $this->escape($key), false, 'cid', 'cb', $label . ' / ' . $fieldLabel);
                                        ?>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <td><?php echo $this->escape(isset(Datasets::LABELS[$item->dataset]) ? Text::_(Datasets::LABELS[$item->dataset]) : $item->dataset); ?></td>
                            <th scope="row">
                                <?php if ($item->source_exists && isset(Datasets::ITEM[$item->dataset])) : ?>
                                    <a href="<?php echo Route::_('index.php?option=com_csc&view=' . Datasets::ITEM[$item->dataset] . '&id=' . (int) $item->record_key); ?>">
                                        <?php echo $this->escape((string) $label); ?>
                                    </a>
                                <?php else : ?>
                                    <?php echo $this->escape((string) $label); ?>
                                <?php endif; ?>
                            </th>
                            <td><?php echo $this->escape($fieldLabel); ?></td>
                            <td class="text-break"><?php echo $this->escape($item->source_exists ? $value($item->reference, $item->field) : Text::_('COM_CSC_SOURCE_MISSING')); ?></td>
                            <td class="text-break"><?php echo $this->escape($value($item->value, $item->field)); ?></td>
                            <td><?php echo $this->escape($item->editor ?: ((int) $item->modified_by ? '#' . $item->modified_by : Text::_('COM_CSC_SYSTEM'))); ?></td>
                            <td><?php echo HTMLHelper::_('date', $item->modified_at, Text::_('DATE_FORMAT_LC6')); ?></td>
                            <td>
                                <?php if ($canRestore) : ?>
                                    <button class="btn btn-sm btn-outline-secondary" type="submit" form="csc-restore-<?php echo (int) $index; ?>">
                                        <?php echo Text::_('COM_CSC_RESTORE_VALUE'); ?>
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php echo $this->pagination->getListFooter(); ?>
    <?php endif; ?>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
<?php foreach ($this->items ?: [] as $index => $item) : ?>
    <?php if (!$this->canRestore($item)) { continue; } ?>
    <form action="<?php echo $endpoint; ?>" method="post" id="csc-restore-<?php echo (int) $index; ?>">
        <input type="hidden" name="task" value="overrides.restore">
        <input type="hidden" name="dataset" value="<?php echo $this->escape($item->dataset); ?>">
        <input type="hidden" name="record_id" value="<?php echo (int) $item->record_key; ?>">
        <input type="hidden" name="field" value="<?php echo $this->escape($item->field); ?>">
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
<?php endforeach; ?>
