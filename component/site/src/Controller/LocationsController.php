<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Site\Controller;

use Gptforjoomla\Component\Csc\Administrator\Service\Locations;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;

\defined('_JEXEC') || die;

final class LocationsController extends BaseController
{
    /** Send published options for a selected parent in the custom field. */
    public function options(): void
    {
        $service = $this->app->bootComponent('com_csc')->getLocations();
        $group = $this->input->getCmd('level');
        $country = strtoupper($this->input->getString('country', ''));
        $state = $this->input->getInt('state', 0);
        $region = $this->input->getInt('region', 0);
        $display = $this->input->getCmd('display', 'native');
        $display = in_array($display, Locations::LABEL_MODES, true) ? $display : 'native';
        // Joomla's Language Filter rewrites the routed language, even for an AJAX request from the administrator.
        $language = $this->input->getString('csc_language', '')
            ?: $this->input->get->getString('language', '')
            ?: $this->input->getString('language', $this->app->getLanguage()->getTag());

        $valid = match ($group) {
            'subregions' => $region > 0 && $service->resolveRegion($region) !== null,
            'states' => $service->resolve($country) !== null,
            'cities' => $service->resolve($country, $state) !== null,
            default => false,
        };

        if (!$valid) {
            $this->app->setHeader('status', '400', true);
            $this->send(new JsonResponse(null, Text::_('JGLOBAL_VALIDATION_FORM_FAILED'), true));
            return;
        }

        $featuredFirst = $this->input->getBool('featured_' . $group . '_first', false);
        if ($group === 'cities' && $this->input->getBool('search', false)) {
            $rows = $service->searchCities(
                $country, $state, $this->input->getBool('whole_country', false),
                $this->input->getString('term', ''), $featuredFirst, $display, $language
            );
        } else {
            // Preserve the existing lookup response for direct integrations.
            $choices = match ($group) {
                'subregions' => $service->getSubregions($region, $display, $language),
                'states' => $service->getStates($country, $featuredFirst, $display, $language),
                default => $state > 0 ? $service->getCities($state, $featuredFirst, $display, $language)
                    : $service->getCitiesForCountry($country, $featuredFirst, $display, $language),
            };
            $rows = [];
            foreach ($choices as $value => $label) {
                $rows[] = ['value' => $value, 'text' => $label];
            }
        }

        $this->send(new JsonResponse($rows));
    }

    private function send(JsonResponse $response): void
    {
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->sendHeaders();
        echo $response;
        $this->app->close();
    }
}
