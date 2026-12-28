<?php

declare(strict_types=1);

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') || die;

$base = 'index.php?option=com_csc';
$escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<nav class="nav nav-tabs mb-3" aria-label="<?php echo $escape(Text::_('COM_CSC')); ?>">
    <?php foreach (Datasets::ALL as $key => $label) : ?>
        <a class="nav-link<?php echo $key === $this->kind ? ' active' : ''; ?>"
            href="<?php echo Route::_($base . '&kind=' . $key); ?>"
            <?php echo $key === $this->kind ? ' aria-current="page"' : ''; ?>>
            <?php echo Text::_($label); ?>
        </a>
    <?php endforeach; ?>
</nav>

<form action="<?php echo Route::_($base . '&kind=' . $this->kind); ?>" method="post" id="adminForm" name="adminForm">
    <div class="d-flex flex-wrap align-items-end gap-2 mb-3">
        <div>
            <label for="filter_search" class="form-label"><?php echo Text::_('JSEARCH_FILTER'); ?></label>
            <input id="filter_search" name="filter_search" type="search" class="form-control" value="<?php echo $escape($this->search); ?>">
        </div>
        <button type="submit" class="btn btn-primary"><?php echo Text::_('JSEARCH_FILTER'); ?></button>
        <button type="submit" class="btn btn-secondary" name="filter_search" value=""><?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?></button>
    </div>
    <?php echo $this->pagination->getListFooter(); ?>
</form>

<?php if ($this->items === []) : ?>
    <p class="alert alert-info"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></p>
<?php else : ?>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th scope="col"><?php echo Text::_('JGLOBAL_ID'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CSC_COUNTRY_CODE'); ?></th>
                    <th scope="col"><?php echo Text::_('JGLOBAL_NAME'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CSC_NATIVE'); ?></th>
                    <th scope="col"><?php echo Text::_('JSTATUS'); ?></th>
                    <?php if ($this->canEdit || $this->canPublish) : ?><th scope="col"><?php echo Text::_('JACTIONS'); ?></th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($this->items as $item) : ?>
                <?php $form = 'csc-record-' . (int) $item->id; ?>
                <tr>
                    <td><?php echo (int) $item->id; ?></td>
                    <td><?php echo $escape($item->code); ?></td>
                    <td><?php if ($this->canEdit) : ?>
                        <input form="<?php echo $form; ?>" name="name" class="form-control" required
                            maxlength="<?php echo $this->kind === 'countries' ? 100 : 255; ?>"
                            aria-label="<?php echo $escape(Text::_('JGLOBAL_NAME')); ?>" value="<?php echo $escape($item->name); ?>">
                    <?php else : echo $escape($item->name); endif; ?></td>
                    <td><?php if ($this->canEdit) : ?>
                        <input form="<?php echo $form; ?>" name="native" class="form-control" maxlength="255"
                            aria-label="<?php echo $escape(Text::_('COM_CSC_NATIVE')); ?>" value="<?php echo $escape($item->native); ?>">
                    <?php else : echo $escape($item->native); endif; ?></td>
                    <td><?php if ($this->canPublish) : ?>
                        <select form="<?php echo $form; ?>" name="state" class="form-select" aria-label="<?php echo $escape(Text::_('JSTATUS')); ?>">
                            <option value="1"<?php echo (int) $item->state === 1 ? ' selected' : ''; ?>><?php echo Text::_('JPUBLISHED'); ?></option>
                            <option value="0"<?php echo (int) $item->state !== 1 ? ' selected' : ''; ?>><?php echo Text::_('JUNPUBLISHED'); ?></option>
                        </select>
                    <?php else : echo Text::_((int) $item->state === 1 ? 'JPUBLISHED' : 'JUNPUBLISHED'); endif; ?></td>
                    <?php if ($this->canEdit || $this->canPublish) : ?>
                        <td>
                            <form id="<?php echo $form; ?>" action="<?php echo Route::_($base . '&task=locations.save'); ?>" method="post">
                                <input name="id" type="hidden" value="<?php echo (int) $item->id; ?>">
                                <input name="kind" type="hidden" value="<?php echo $escape($this->kind); ?>">
                                <?php echo HTMLHelper::_('form.token'); ?>
                                <button type="submit" class="btn btn-outline-primary"><?php echo Text::_('JSAVE'); ?></button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php if ($this->canImport) : ?>
    <section class="card mt-4" aria-labelledby="csc-import-title">
        <div class="card-body">
            <h2 class="h5" id="csc-import-title"><?php echo Text::_('COM_CSC_IMPORT'); ?></h2>
            <p><?php echo Text::_('COM_CSC_IMPORT_HELP'); ?></p>
            <form action="<?php echo Route::_($base . '&task=locations.import'); ?>" method="post" enctype="multipart/form-data">
                <div class="row g-3">
                    <?php foreach (Datasets::ALL as $key => $label) : ?>
                        <div class="col-md-4">
                            <label class="form-label" for="csc-file-<?php echo $key; ?>"><?php echo Text::_($label); ?></label>
                            <input class="form-control" type="file" id="csc-file-<?php echo $key; ?>" name="<?php echo $key; ?>" accept=".csv,.gz" required>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php echo HTMLHelper::_('form.token'); ?>
                <button class="btn btn-primary mt-3" type="submit"><?php echo Text::_('COM_CSC_IMPORT'); ?></button>
            </form>
        </div>
    </section>
<?php endif; ?>
