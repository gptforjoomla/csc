<?php

declare(strict_types=1);

namespace Gptforjoomla\Plugin\Fields\Csc\Extension;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormHelper;
use Joomla\Component\Fields\Administrator\Plugin\FieldsPlugin;

\defined('_JEXEC') || die;

final class Csc extends FieldsPlugin
{
    protected $autoloadLanguage = true;

    public function onCustomFieldsPrepareDom($field, \DOMElement $parent, Form $form)
    {
        $node = parent::onCustomFieldsPrepareDom($field, $parent, $form);
        if ($node === null) {
            return null;
        }

        FormHelper::addFieldPrefix('Gptforjoomla\Component\Csc\Administrator\Field');
        FormHelper::addRulePrefix('Gptforjoomla\Component\Csc\Administrator\Rule');
        $node->setAttribute('type', 'csclocation');
        $node->setAttribute('csc_field_id', (string) $field->id);
        $node->setAttribute('parent_field', (string) (int) $field->fieldparams->get('parent_field', 0));
        $node->setAttribute('filter', 'raw');
        $node->setAttribute('validate', 'csclocation');

        return $node;
    }
}
