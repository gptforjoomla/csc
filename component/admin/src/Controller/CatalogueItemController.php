<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Controller;

use Joomla\CMS\MVC\Controller\FormController;

\defined('_JEXEC') || die;

abstract class CatalogueItemController extends FormController
{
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
