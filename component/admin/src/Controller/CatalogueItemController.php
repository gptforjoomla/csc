<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Controller;

use Gptforjoomla\Component\Csc\Administrator\Service\Overrides;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') || die;

abstract class CatalogueItemController extends FormController
{
    /** Publish the selected records from the current catalogue list. */
    public function publish(): void
    {
        $this->changeFlag('state', true);
    }

    /** Unpublish the selected records from the current catalogue list. */
    public function unpublish(): void
    {
        $this->changeFlag('state', false);
    }

    /** Mark the selected records as featured. */
    public function featured(): void
    {
        $this->changeFlag('featured', true);
    }

    /** Remove the featured flag from the selected records. */
    public function unfeatured(): void
    {
        $this->changeFlag('featured', false);
    }

    /**
     * Apply the list action to the submitted selection and redirect to the catalogue.
     *
     * @param string $field Local flag managed by this action.
     * @param bool $enabled The new flag value.
     * @throws \RuntimeException If the user lacks permission or the dataset does not support the flag.
     */
    private function changeFlag(string $field, bool $enabled): void
    {
        if (!$this->checkToken()) {
            return;
        }

        if (!$this->app->getIdentity()->authorise('core.edit.state', 'com_csc')) {
            throw new \RuntimeException(Text::_('JLIB_APPLICATION_ERROR_EDITSTATE_NOT_PERMITTED'), 403);
        }

        if (!Overrides::supports($this->view_list, $field)) {
            throw new \RuntimeException(Text::_('JERROR_LAYOUT_PAGE_NOT_FOUND'), 404);
        }

        $this->setRedirect(Route::_('index.php?option=com_csc&view=' . $this->view_list, false));

        $ids = $this->input->post->get('cid', [], 'int');
        $model = $this->getModel();
        try {
            $count = $field === 'featured' ? $model->setFeatured($ids, $enabled) : $model->setPublication($ids, $enabled);
        } catch (\Exception $error) {
            $this->setMessage(Text::sprintf('JERROR_SAVE_FAILED', $error->getMessage()), 'error');
            return;
        }

        if ($count === 0) {
            $this->setMessage(Text::_('JERROR_NO_ITEMS_SELECTED'), 'warning');
            return;
        }

        $key = $field === 'featured'
            ? ($enabled ? 'COM_CSC_N_ITEMS_FEATURED' : 'COM_CSC_N_ITEMS_UNFEATURED')
            : ($enabled ? 'COM_CSC_N_ITEMS_PUBLISHED' : 'COM_CSC_N_ITEMS_UNPUBLISHED');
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
