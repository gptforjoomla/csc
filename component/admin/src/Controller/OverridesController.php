<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Controller;

use Gptforjoomla\Component\Csc\Administrator\Service\Overrides;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

final class OverridesController extends BaseController
{
    public function restore(): void
    {
        if (!$this->checkToken()) {
            return;
        }

        $kind = $this->input->post->getCmd('dataset', '');
        $id = $this->input->post->getInt('record_id', 0);
        $field = $this->input->post->getCmd('field', '');
        $permission = isset(Overrides::FLAG_DEFAULTS[$field]) ? 'core.edit.state' : 'core.edit';

        if ($id < 1 || !Overrides::supports($kind, $field)
            || !$this->app->getIdentity()->authorise($permission, 'com_csc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        (new Overrides(Factory::getContainer()->get(DatabaseInterface::class)))->restore($kind, $id, $field);
        $this->setRedirect(Route::_('index.php?option=com_csc&view=overrides', false), Text::_('COM_CSC_LOCAL_RESTORED'));
    }
}
