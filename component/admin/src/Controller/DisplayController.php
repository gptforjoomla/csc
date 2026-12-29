<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Controller;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') || die;

final class DisplayController extends BaseController
{
    protected $default_view = 'dashboard';

    public function display($cachable = false, $urlparams = [])
    {
        $view = $this->input->getCmd('view', $this->default_view);
        if ($view === 'locations'
            || (in_array($view, [$this->default_view, 'regions', 'countries'], true) && $this->input->getCmd('kind'))) {
            $kind = $this->input->getCmd('kind', 'countries');
            $view = in_array($kind, Datasets::LEGACY_CATALOGUES, true) ? $kind : 'countries';
            $this->input->set('view', $view);
        }
        if ($this->input->getCmd('layout') === 'edit' && in_array($view, Datasets::ITEM, true)) {
            $id = $this->input->getInt('id', 0);
            if ($id < 1 || !$this->checkEditId('com_csc.edit.' . $view, $id)) {
                $kind = array_search($view, Datasets::ITEM, true);
                $this->setRedirect(Route::_('index.php?option=com_csc&view=' . $kind, false), Text::_('JLIB_APPLICATION_ERROR_UNHELD_ID'), 'error');
                return $this;
            }

            $this->input->set('hidemainmenu', true);
        }

        return parent::display($cachable, $urlparams);
    }
}
