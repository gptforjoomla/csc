<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Site\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;

\defined('_JEXEC') || die;

final class LocationsController extends BaseController
{
    /** Send published options for one parent to the cascading form field. */
    public function options(): void
    {
        $app = $this->app;
        $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $service = $app->bootComponent('com_csc')->getLocations();
        $group = $this->input->getCmd('level');
        $country = strtoupper($this->input->getString('country', ''));
        $state = $this->input->getInt('state', 0);

        $valid = match ($group) {
            'states' => $service->resolve($country) !== null,
            'cities' => is_int($state) && $service->resolve($country, $state) !== null,
            default => false,
        };

        if (!$valid) {
            $app->setHeader('status', '400', true);
            $app->sendHeaders();
            echo new JsonResponse(null, Text::_('JGLOBAL_VALIDATION_FORM_FAILED'), true);
            $app->close();

            return;
        }

        $featuredFirst = $this->input->getBool('featured_' . $group . '_first', false);
        $choices = match (true) {
            $group === 'states' => $service->getStates($country, $featuredFirst),
            $state > 0 => $service->getCities($state, $featuredFirst),
            default => $service->getCitiesForCountry($country, $featuredFirst),
        };
        $rows = [];
        foreach ($choices as $value => $label) {
            $rows[] = ['value' => $value, 'text' => $label];
        }

        $app->sendHeaders();
        echo new JsonResponse($rows);
        $app->close();
    }
}
