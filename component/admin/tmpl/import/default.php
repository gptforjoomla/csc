<?php

declare(strict_types=1);

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') || die;
?>
<section class="card mb-4">
    <h2 class="card-header h5"><?php echo Text::_('COM_CSC_WORLD_IMPORT'); ?></h2>
    <div class="card-body">
        <p><?php echo Text::_('COM_CSC_WORLD_HELP'); ?></p>
        <form action="<?php echo Route::_('index.php?option=com_csc&task=import.world'); ?>" method="post" enctype="multipart/form-data">
            <label class="form-label" for="csc-world"><?php echo Text::_('COM_CSC_WORLD_FILE'); ?></label>
            <input class="form-control" type="file" id="csc-world" name="world" accept=".sql,.gz" required>
            <?php echo HTMLHelper::_('form.token'); ?>
            <button type="submit" class="btn btn-primary mt-3"><?php echo Text::_('COM_CSC_IMPORT'); ?></button>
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
            <button type="submit" class="btn btn-primary mt-3"><?php echo Text::_('COM_CSC_IMPORT'); ?></button>
        </form>
    </div>
</section>
