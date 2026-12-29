<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\View\Overrides;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Gptforjoomla\Component\Csc\Administrator\Service\Overrides;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\ListView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') || die;

final class HtmlView extends ListView
{
    protected $option = 'com_csc';
    protected $supportsBatch = false;
    protected bool $hasRestorableItems = false;

    protected function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_CSC_OVERRIDES'), 'history');

        foreach ($this->items ?: [] as $item) {
            if ($this->canRestore($item)) {
                $this->hasRestorableItems = true;
                break;
            }
        }

        if ($this->hasRestorableItems) {
            $this->getDocument()->getToolbar()
                ->confirmButton('restore', 'COM_CSC_RESTORE_SELECTED', 'overrides.restoreSelected')
                ->icon('icon-undo')
                ->message('COM_CSC_RESTORE_SELECTED_CONFIRM')
                ->listCheck(true);
            $this->getDocument()->getWebAssetManager()->useScript('multiselect');
        }
    }

    protected function fieldLabel(string $field): string
    {
        $key = match ($field) {
            'name' => 'JFIELD_NAME_LABEL',
            'state' => 'COM_CSC_LOCAL_PUBLICATION',
            'featured' => 'JFEATURED',
            'emojiU' => 'COM_CSC_EMOJI_U',
            default => 'COM_CSC_' . strtoupper($field),
        };

        $label = Text::_($key);
        return $label === $key ? $field : $label;
    }

    protected function canRestore(object $item): bool
    {
        return isset(Datasets::ITEM[$item->dataset])
            && ctype_digit((string) $item->record_key)
            && (int) $item->record_key > 0
            && Overrides::supports($item->dataset, $item->field)
            && $this->getCurrentUser()->authorise(isset(Overrides::FLAG_DEFAULTS[$item->field]) ? 'core.edit.state' : 'core.edit', 'com_csc');
    }
}
