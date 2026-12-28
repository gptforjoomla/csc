<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Rule;

use Gptforjoomla\Component\Csc\Administrator\Service\LocationValue;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\Registry\Registry;

\defined('_JEXEC') || die;

final class CsclocationRule extends FormRule
{
    /** Ensure the submitted identifiers describe one published location. */
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null): bool
    {
        if ($value === null || $value === '') {
            return !in_array((string) $element['required'], ['1', 'true', 'required'], true);
        }

        $location = LocationValue::decode($value);
        return $location !== null && Factory::getApplication()
            ->bootComponent('com_csc')->getLocations()->resolve(...$location) !== null;
    }
}
