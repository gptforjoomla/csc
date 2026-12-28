<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\View\Locations;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') || die;

final class HtmlView extends BaseHtmlView
{
    protected array $items;
    protected string $kind;
    protected string $search;
    protected Pagination $pagination;
    protected bool $canEdit;
    protected bool $canPublish;
    protected bool $canImport;

    public function display($tpl = null): void
    {
        $user = Factory::getApplication()->getIdentity();
        $model = $this->getModel();
        $this->items = $model->getItems();
        $this->kind = $model->getState('dataset');
        $this->search = (string) $model->getState('filter.search');
        $this->pagination = $model->getPagination();
        $this->pagination->setAdditionalUrlParam('kind', $this->kind);
        $this->canEdit = $user->authorise('core.edit', 'com_csc');
        $this->canPublish = $user->authorise('core.edit.state', 'com_csc');
        $this->canImport = $user->authorise('core.admin', 'com_csc');

        ToolbarHelper::title(Text::_('COM_CSC'), 'globe');
        if ($user->authorise('core.options', 'com_csc')) {
            ToolbarHelper::preferences('com_csc');
        }

        parent::display($tpl);
    }
}
