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
    protected $supportsBatch = false;

    protected function addToolbar(): void
    {
        ToolbarHelper::title(Text::_(Datasets::LABELS[$this->getName()]), 'globe');

        if ($this->getCurrentUser()->authorise('core.options', 'com_csc')) {
            ToolbarHelper::preferences('com_csc');
        }
    }
}
