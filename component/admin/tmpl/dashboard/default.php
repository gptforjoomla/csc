<?php

declare(strict_types=1);

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') || die;

$statistics = Datasets::LABELS + ['overrides' => 'COM_CSC_OVERRIDES'];
?>
<div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-4">
    <?php foreach ($statistics as $view => $label) : ?>
        <div class="col">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6">
                        <a class="stretched-link" href="<?php echo Route::_('index.php?option=com_csc&view=' . $view); ?>">
                            <?php echo Text::_($label); ?>
                        </a>
                    </h2>
                    <p class="display-6 fw-semibold mb-0"><?php echo number_format((int) $this->counts[$view]); ?></p>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<section class="card">
    <h2 class="card-header h5"><?php echo Text::_('COM_CSC_GUIDES'); ?></h2>
    <div class="card-body">
        <div class="row row-cols-1 row-cols-lg-2 g-4">
            <?php if ($this->canImport) : ?>
                <div class="col">
                    <h3 class="h6">
                        <a href="<?php echo Route::_('index.php?option=com_csc&view=import'); ?>">
                            <?php echo Text::_('COM_CSC_IMPORT'); ?>
                        </a>
                    </h3>
                    <p class="mb-0"><?php echo Text::_('COM_CSC_GUIDE_IMPORT'); ?></p>
                </div>
            <?php endif; ?>
            <div class="col">
                <h3 class="h6"><?php echo Text::_('COM_CSC_GUIDE_MANAGE_HEADING'); ?></h3>
                <p class="mb-0"><?php echo Text::_('COM_CSC_GUIDE_MANAGE'); ?></p>
            </div>
            <div class="col">
                <h3 class="h6"><?php echo Text::_('COM_CSC_RESET_LOCAL'); ?></h3>
                <p class="mb-0"><?php echo Text::_('COM_CSC_GUIDE_RESTORE'); ?></p>
            </div>
            <div class="col">
                <h3 class="h6"><?php echo Text::_('COM_CSC_GUIDE_FIELDS_HEADING'); ?></h3>
                <p><?php echo Text::_('COM_CSC_GUIDE_FIELDS'); ?></p>
                <a href="https://github.com/gptforjoomla/csc#upgrade-and-integrate" target="_blank" rel="noopener noreferrer">
                    <?php echo Text::_('COM_CSC_GUIDE_INTEGRATION'); ?>
                </a>
            </div>
        </div>
    </div>
</section>
