<?php

declare(strict_types=1);

use Gptforjoomla\Component\Csc\Administrator\Service\GithubSnapshot;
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
$installedTag = $this->job['installed_release_tag'] ?? '';
$manualTag = $installedTag !== '' && ($this->job['installed_source'] ?? '') === 'upload';
$releasesLink = '<a href="https://github.com/dr5hn/countries-states-cities-database/releases" target="_blank" rel="noopener noreferrer">'
    . $this->escape(Text::_('COM_CSC_IMPORT_DOWNLOAD_SOURCE')) . '</a>';
?>
<section class="card mb-4">
    <h2 class="card-header h5"><?php echo Text::_('COM_CSC_WORLD_IMPORT'); ?></h2>
    <div class="card-body">
        <p><?php echo Text::_('COM_CSC_WORLD_HELP'); ?></p>

        <dl class="border rounded p-3 mb-3"
            data-csc-release-url="<?php echo $this->escape(Route::_('index.php?option=com_csc&task=import.release&format=json', false)); ?>"
            data-unavailable="<?php echo $this->escape(Text::_('COM_CSC_IMPORT_RELEASE_UNAVAILABLE')); ?>">
            <dt><?php echo Text::_('COM_CSC_IMPORT_RELEASE_INSTALLED'); ?></dt>
            <dd>
                <bdi dir="ltr" data-csc-installed-tag><?php echo $this->escape($installedTag); ?></bdi>
                <span data-csc-installed-unknown <?php echo $installedTag !== '' ? 'hidden' : ''; ?>><?php echo Text::_('COM_CSC_IMPORT_RELEASE_NOT_RECORDED'); ?></span>
                <small class="text-body-secondary" data-csc-installed-manual <?php echo !$manualTag ? 'hidden' : ''; ?>><?php echo Text::_('COM_CSC_IMPORT_RELEASE_MANUAL'); ?></small>
            </dd>
            <dt><?php echo Text::_('COM_CSC_IMPORT_RELEASE_LATEST'); ?></dt>
            <dd class="mb-0" role="status">
                <bdi dir="ltr" data-csc-release-tag></bdi>
                <span data-csc-release-message><?php echo Text::_('COM_CSC_IMPORT_RELEASE_CHECKING'); ?></span>
                <span data-csc-release-asset></span>
            </dd>
        </dl>
        <?php if ($this->schedule) : ?>
            <p>
                <?php echo Text::_('COM_CSC_IMPORT_SCHEDULE_ACTIVE'); ?>
                <?php if ($this->canManageSchedule) : ?>
                    <a href="<?php echo Route::_('index.php?option=com_scheduler&view=tasks'); ?>"><?php echo Text::_('COM_CSC_IMPORT_SCHEDULE_MANAGE'); ?></a>
                <?php endif; ?>
            </p>
            <details class="mb-3" <?php echo $this->schedule->last_execution === null ? 'open' : ''; ?>>
                <summary><?php echo Text::_('COM_CSC_IMPORT_SCHEDULE_SETUP'); ?></summary>
                <p class="mb-1"><?php echo Text::_('COM_CSC_IMPORT_SCHEDULE_CRON'); ?></p>
                <code class="text-break"><?php echo $this->escape('php ' . escapeshellarg(JPATH_ROOT . '/cli/joomla.php') . ' scheduler:run --all'); ?></code>
            </details>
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
            <p class="form-text mt-0" id="csc-world-download-help">
                <?php echo Text::sprintf('COM_CSC_WORLD_DOWNLOAD_HELP', '<code dir="ltr">' . $this->escape(GithubSnapshot::ASSET_NAME) . '</code>'); ?>
                <?php echo $releasesLink; ?>
            </p>
            <input class="form-control" type="file" id="csc-world" name="world" accept=".sql,.gz" aria-describedby="csc-world-download-help" required>
            <div class="mt-3">
                <label class="form-label" for="csc-release-tag"><?php echo Text::_('COM_CSC_IMPORT_RELEASE_TAG'); ?></label>
                <input class="form-control" type="text" id="csc-release-tag" name="release_tag"
                    dir="ltr" maxlength="100" pattern="[A-Za-z0-9][A-Za-z0-9._\-]{0,99}"
                    spellcheck="false" aria-describedby="csc-release-tag-help">
                <p class="form-text" id="csc-release-tag-help"><?php echo Text::_('COM_CSC_IMPORT_RELEASE_TAG_DESC'); ?></p>
            </div>
            <?php echo HTMLHelper::_('form.token'); ?>
            <button type="submit" class="btn btn-secondary mt-3" data-csc-queue-button <?php echo $active ? 'disabled' : ''; ?>><?php echo Text::_('COM_CSC_IMPORT_QUEUE_FILE'); ?></button>
        </form>
    </div>
</section>
