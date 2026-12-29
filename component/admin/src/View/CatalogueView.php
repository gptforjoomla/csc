<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\View;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\ListView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') || die;

abstract class CatalogueView extends ListView
{
    protected $option = 'com_csc';
    protected $supportsBatch = false;
    protected bool $canEditItem = false;
    protected bool $canChangeState = false;

    protected function addToolbar(): void
    {
        $kind = $this->getName();
        $user = $this->getCurrentUser();
        $this->canChangeState = $user->authorise('core.edit.state', 'com_csc');
        $this->canEditItem = $this->canChangeState || $user->authorise('core.edit', 'com_csc');

        ToolbarHelper::title(Text::_(Datasets::LABELS[$kind]), 'globe');

        if ($kind === 'postcodes') {
            $assets = $this->getDocument()->getWebAssetManager();
            $assets->getRegistry()->addExtensionRegistryFile('com_csc');
            $assets->useStyle('com_csc.form-ltr');
        }

        if ($this->canChangeState && $this->items) {
            $task = Datasets::ITEM[$kind];
            $toolbar = $this->getDocument()->getToolbar();
            $actions = $toolbar->dropdownButton('status-group')
                ->text('JTOOLBAR_CHANGE_STATUS')
                ->toggleSplit(false)
                ->icon('icon-ellipsis-h')
                ->buttonClass('btn btn-action')
                ->listCheck(true)
                ->getChildToolbar();
            $actions->publish($task . '.publish')->listCheck(true);
            $actions->unpublish($task . '.unpublish')->listCheck(true);
            if (in_array($kind, Datasets::FEATURED, true)) {
                $actions->standardButton('featured', 'JFEATURE', $task . '.featured')->listCheck(true);
                $actions->standardButton('unfeatured', 'JUNFEATURE', $task . '.unfeatured')->listCheck(true);
            }
            $this->getDocument()->getWebAssetManager()->useScript('multiselect');
        }

        if ($user->authorise('core.options', 'com_csc')) {
            ToolbarHelper::preferences('com_csc');
        }
    }
}
