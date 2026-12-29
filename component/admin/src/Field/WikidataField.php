<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Field;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\HTML\HTMLHelper;

\defined('_JEXEC') || die;

final class WikidataField extends FormField
{
    protected $type = 'Wikidata';

    /**
     * Render a read-only link for a Wikidata item identifier.
     *
     * @return string The linked identifier, the escaped source value, or a placeholder.
     */
    protected function getInput(): string
    {
        $value = trim((string) $this->value);
        $identifier = strtoupper($value);
        $label = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        if (preg_match('/^Q[1-9][0-9]*$/D', $identifier)) {
            return HTMLHelper::_('link', 'https://www.wikidata.org/wiki/' . $identifier, $label, [
                'id' => $this->id,
                'dir' => 'ltr',
                'target' => '_blank',
                'rel' => 'noopener noreferrer',
            ]);
        }

        $id = htmlspecialchars($this->id, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<span id="' . $id . '" dir="ltr">' . ($label !== '' ? $label : '&ndash;') . '</span>';
    }
}
