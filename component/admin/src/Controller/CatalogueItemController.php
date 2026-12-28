<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') || die;

abstract class CatalogueItemController extends FormController
{
    /** Publish the selected records from the current catalogue list. */
    public function publish(): void
    {
        $this->changePublication(true);
    }

    /** Unpublish the selected records from the current catalogue list. */
    public function unpublish(): void
    {
        $this->changePublication(false);
    }

    /**
     * Apply the list action to the submitted selection and redirect to the catalogue.
     *
     * @param bool $published The new local publication state.
     * @throws \RuntimeException If the user lacks permission to change state.
     */
    private function changePublication(bool $published): void
    {
        if (!$this->checkToken()) {
            return;
        }

        if (!$this->app->getIdentity()->authorise('core.edit.state', 'com_csc')) {
            throw new \RuntimeException(Text::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'), 403);
        }

        $this->setRedirect(Route::_('index.php?option=com_csc&view=' . $this->view_list, false));

        try {
            $count = $this->getModel()->setPublication($this->input->post->get('cid', [], 'int'), $published);
        } catch (\Exception $error) {
            $this->setMessage(Text::sprintf('JERROR_SAVE_FAILED', $error->getMessage()), 'error');
            return;
        }

        if ($count === 0) {
            $this->setMessage(Text::_('JERROR_NO_ITEMS_SELECTED'), 'warning');
            return;
        }

        $key = $published ? 'COM_CSC_N_ITEMS_PUBLISHED' : 'COM_CSC_N_ITEMS_UNPUBLISHED';
        $this->setMessage(Text::plural($key, $count));
    }

    protected function allowAdd($data = []): bool
    {
        // Upstream IDs are assigned by the source release and are imported as a catalogue.
        return false;
    }

    protected function allowEdit($data = [], $key = 'id'): bool
    {
        $user = $this->app->getIdentity();

        return (int) ($data[$key] ?? 0) > 0
            && ($user->authorise('core.edit', 'com_csc') || $user->authorise('core.edit.state', 'com_csc'));
    }
}
