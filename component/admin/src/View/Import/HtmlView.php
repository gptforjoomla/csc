<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\View\Import;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') || die;

final class HtmlView extends BaseHtmlView
{
    public function display($tpl = null): void
    {
        if (!$this->getCurrentUser()->authorise('core.admin', 'com_csc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        ToolbarHelper::title(Text::_('COM_CSC_IMPORT'), 'file-import');
        parent::display($tpl);
    }
}
