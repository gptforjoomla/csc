<?php

declare(strict_types=1);

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Gptforjoomla\Component\Csc\Administrator\Service\ImportQueue;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') || die;

$labels = [];
foreach (['idle', ...ImportQueue::ACTIVE, 'completed', 'failed', 'rows', 'status_unavailable'] as $label) {
    $labels[$label] = Text::_('COM_CSC_IMPORT_PHASE_' . strtoupper($label));
}
$active = in_array($this->job['phase'] ?? '', ImportQueue::ACTIVE, true);
?>
<section class="card mb-4">
    <h2 class="card-header h5"><?php echo Text::_('COM_CSC_WORLD_IMPORT'); ?></h2>
    <div class="card-body">
        <p><?php echo Text::_('COM_CSC_WORLD_HELP'); ?></p>
        <?php if ($this->schedule) : ?>
            <p>
                <?php echo Text::_('COM_CSC_IMPORT_SCHEDULE_ACTIVE'); ?>
                <?php if ($this->canManageSchedule) : ?>
                    <a href="<?php echo Route::_('index.php?option=com_scheduler&view=tasks'); ?>"><?php echo Text::_('COM_CSC_IMPORT_SCHEDULE_MANAGE'); ?></a>
                <?php endif; ?>
            </p>
            <details class="mb-3" <?php echo $this->schedule->last_execution === null && !$this->consoleEnabled ? 'open' : ''; ?>>
                <summary><?php echo Text::_('COM_CSC_IMPORT_SCHEDULE_SETUP'); ?></summary>
                <p class="mb-1"><?php echo Text::_('COM_CSC_IMPORT_SCHEDULE_CRON'); ?></p>
                <code class="text-break"><?php echo $this->escape('php ' . escapeshellarg(JPATH_ROOT . '/cli/joomla.php') . ' scheduler:run --all'); ?></code>
            </details>
        <?php elseif ($this->consoleEnabled) : ?>
            <p><?php echo Text::_('COM_CSC_IMPORT_CONSOLE_ACTIVE'); ?> <code>php cli/joomla.php csc:import</code></p>
        <?php else : ?>
            <p class="alert alert-warning"><?php echo Text::_('COM_CSC_IMPORT_SCHEDULE_DISABLED'); ?></p>
        <?php endif; ?>

        <div class="border rounded p-3 mb-3"
            data-csc-import-url="<?php echo $this->escape(Route::_('index.php?option=com_csc&task=import.status&format=json', false)); ?>"
            data-labels="<?php echo $this->escape(json_encode($labels, JSON_THROW_ON_ERROR)); ?>"
            data-active="<?php echo $active ? '1' : '0'; ?>">
            <div class="fw-semibold" role="status" data-csc-phase><?php echo $this->escape($labels[$this->job['phase'] ?? 'idle']); ?></div>
            <div data-csc-counter></div>
            <progress class="w-100" data-csc-progress hidden aria-label="<?php echo Text::_('COM_CSC_IMPORT_PROGRESS', true); ?>"></progress>
            <div class="text-break text-danger" data-csc-error><?php echo $this->escape($this->job['error'] ?? ''); ?></div>
        </div>

        <form action="<?php echo Route::_('index.php?option=com_csc&task=import.github'); ?>" method="post" class="mb-4">
            <?php echo HTMLHelper::_('form.token'); ?>
            <button type="submit" class="btn btn-primary" data-csc-queue-button <?php echo $active ? 'disabled' : ''; ?>><?php echo Text::_('COM_CSC_IMPORT_GITHUB'); ?></button>
        </form>
        <form action="<?php echo Route::_('index.php?option=com_csc&task=import.world'); ?>" method="post" enctype="multipart/form-data">
            <label class="form-label" for="csc-world"><?php echo Text::_('COM_CSC_WORLD_FILE'); ?></label>
            <input class="form-control" type="file" id="csc-world" name="world" accept=".sql,.gz" required>
            <?php echo HTMLHelper::_('form.token'); ?>
            <button type="submit" class="btn btn-secondary mt-3" data-csc-queue-button <?php echo $active ? 'disabled' : ''; ?>><?php echo Text::_('COM_CSC_IMPORT_QUEUE_FILE'); ?></button>
        </form>
    </div>
</section>
<section class="card">
    <h2 class="card-header h5"><?php echo Text::_('COM_CSC_PARTIAL_IMPORT'); ?></h2>
    <div class="card-body">
        <p><?php echo Text::_('COM_CSC_IMPORT_HELP'); ?></p>
        <form action="<?php echo Route::_('index.php?option=com_csc&task=import.run'); ?>" method="post" enctype="multipart/form-data">
            <div class="row g-3">
                <?php foreach (Datasets::ALL as $key => $label) : ?>
                    <div class="col-md-4">
                        <label class="form-label" for="csc-file-<?php echo $key; ?>"><?php echo Text::_($label); ?></label>
                        <input class="form-control" type="file" id="csc-file-<?php echo $key; ?>" name="<?php echo $key; ?>" accept=".json,.csv,.gz" required>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php echo HTMLHelper::_('form.token'); ?>
            <button type="submit" class="btn btn-primary mt-3" data-csc-queue-button <?php echo $active ? 'disabled' : ''; ?>><?php echo Text::_('COM_CSC_IMPORT'); ?></button>
        </form>
    </div>
</section>
