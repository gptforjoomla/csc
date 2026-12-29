<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\View\Dashboard;

use Gptforjoomla\Component\Csc\Administrator\Model\DashboardModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') || die;

final class HtmlView extends BaseHtmlView
{
    protected array $counts = [];
    protected bool $canImport = false;

    public function display($tpl = null): void
    {
        /** @var DashboardModel $model */
        $model = $this->getModel();
        $this->counts = $model->getCounts();

        $user = $this->getCurrentUser();
        $this->canImport = $user->authorise('core.admin', 'com_csc');
        ToolbarHelper::title(Text::_('COM_CSC_DASHBOARD'), 'chart-bar');

        if ($user->authorise('core.options', 'com_csc')) {
            ToolbarHelper::preferences('com_csc');
        }

        parent::display($tpl);
    }
}
