<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Field;

use Gptforjoomla\Component\Csc\Administrator\Service\Translations;
use Joomla\CMS\Form\Field\SubformField;

\defined('_JEXEC') || die;

final class CsctranslationsField extends SubformField
{
    protected $type = 'Csctranslations';

    /**
     * Bind stored or submitted translations and start an empty editor with one blank row.
     *
     * @param \SimpleXMLElement $element Field definition.
     * @param mixed $value Stored JSON or submitted rows.
     * @param string|null $group Form field group.
     * @return bool Whether Joomla initialized the field.
     */
    public function setup(\SimpleXMLElement $element, $value, $group = null): bool
    {
        $initialized = parent::setup($element, is_string($value) ? Translations::rows($value) : $value, $group);

        if ($initialized && !$this->readonly && !$this->value) {
            $this->value = [['language' => '', 'name' => '']];
        }

        return $initialized;
    }

    /**
     * Render Joomla's subform for editors and a list for read-only access.
     *
     * @return string The editable or read-only translations.
     */
    protected function getInput(): string
    {
        if (!$this->readonly) {
            return parent::getInput();
        }

        $id = htmlspecialchars($this->id, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $rows = [];
        foreach ((array) $this->value as $row) {
            $language = htmlspecialchars($row['language'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $name = htmlspecialchars($row['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $rows[] = '<li><bdi dir="ltr">' . $language . '</bdi> <bdi>' . $name . '</bdi></li>';
        }

        return '<div id="' . $id . '">' . ($rows ? '<ul class="list-unstyled mb-0">' . implode('', $rows) . '</ul>' : '&ndash;') . '</div>';
    }
}
