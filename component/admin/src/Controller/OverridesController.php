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
        $this->checkRestoreAccess($kind, $id, $field);

        (new Overrides(Factory::getContainer()->get(DatabaseInterface::class)))->restore($kind, $id, $field);
        $this->setRedirect(Route::_('index.php?option=com_csc&view=overrides', false), Text::_('COM_CSC_LOCAL_RESTORED'));
    }

    /**
     * Restore the selected local changes after validating the whole selection.
     *
     * @return void
     * @throws \RuntimeException If a row identifier is invalid or the user cannot restore it.
     */
    public function restoreSelected(): void
    {
        if (!$this->checkToken()) {
            return;
        }

        $redirect = Route::_('index.php?option=com_csc&view=overrides', false);
        $selection = $this->input->post->get('cid', [], 'array');
        if (!$selection) {
            $this->setRedirect($redirect, Text::_('JGLOBAL_NO_ITEM_SELECTED'), 'warning');
            return;
        }

        $rows = [];
        foreach ($selection as $key) {
            $parts = is_string($key) ? explode(':', $key) : [];
            if (count($parts) !== 3) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }

            [$kind, $recordId, $field] = $parts;
            $id = (int) filter_var($recordId, FILTER_VALIDATE_INT);
            $this->checkRestoreAccess($kind, $id, $field);
            $rows[] = [$kind, $id, $field];
        }

        $count = (new Overrides(Factory::getContainer()->get(DatabaseInterface::class)))->restoreMany($rows);
        $this->setRedirect($redirect, Text::plural('COM_CSC_N_OVERRIDES_RESTORED', $count), $count > 0 ? 'message' : 'warning');
    }

    private function checkRestoreAccess(string $kind, int $id, string $field): void
    {
        $permission = isset(Overrides::FLAG_DEFAULTS[$field]) ? 'core.edit.state' : 'core.edit';
        if ($id < 1 || !Overrides::supports($kind, $field)
            || !$this->app->getIdentity()->authorise($permission, 'com_csc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }
}
