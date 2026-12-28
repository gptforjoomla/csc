<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Table;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

final class CatalogueTable extends Table
{
    public function __construct(DatabaseInterface $db, string $kind)
    {
        parent::__construct(Datasets::table($kind), 'id', $db);
    }

    public function check(): bool
    {
        $this->name = trim((string) $this->name);
        if ($this->name === '') {
            $this->setError(Text::_('JGLOBAL_VALIDATION_FORM_FAILED'));
            return false;
        }

        return parent::check();
    }
}
