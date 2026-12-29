<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\View;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\FormView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') || die;

abstract class CatalogueItemView extends FormView
{
    protected function addToolbar(): void
    {
        $view = $this->getName();
        $kind = array_search($view, Datasets::ITEM, true);
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(Text::_('COM_CSC_' . strtoupper($view)) . ' ' . $this->escape($this->item->name ?? $this->item->code), 'globe');

        if ($this->getLayout() === 'edit') {
            $assets = $this->getDocument()->getWebAssetManager();
            $assets->getRegistry()->addExtensionRegistryFile('com_csc');
            $assets->useScript('keepalive')->useScript('form.validate')->useStyle('com_csc.form-ltr');
            if (isset(Datasets::FIELDS[$kind]['latitude'], Datasets::FIELDS[$kind]['longitude'])) {
                $assets->useScript('com_csc.map-link');
            }
            ToolbarHelper::apply($view . '.apply');
            ToolbarHelper::save($view . '.save');
            ToolbarHelper::cancel($view . '.cancel', 'JTOOLBAR_CLOSE');
            $toolbar->inlinehelp('hide-aware-inline-help');
        } else {
            $user = $this->getCurrentUser();
            if ($user->authorise('core.edit', 'com_csc') || $user->authorise('core.edit.state', 'com_csc')) {
                $toolbar->linkButton('edit', 'JTOOLBAR_EDIT')
                    ->icon('icon-pencil')
                    ->url(Route::_('index.php?option=com_csc&task=' . $view . '.edit&id=' . (int) $this->item->id, false));
            }
            $toolbar->linkButton('back', 'JTOOLBAR_CLOSE')
                ->icon('icon-times')
                ->url(Route::_('index.php?option=com_csc&view=' . $kind, false));
        }
    }
}
