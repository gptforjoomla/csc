<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\View\Import;

use Gptforjoomla\Component\Csc\Administrator\Service\ImportQueue;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

final class HtmlView extends BaseHtmlView
{
    protected ?array $job = null;
    protected bool $workerEnabled = false;

    public function display($tpl = null): void
    {
        if (!$this->getCurrentUser()->authorise('core.admin', 'com_csc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $app = Factory::getApplication();
        $queue = new ImportQueue(Factory::getContainer()->get(DatabaseInterface::class), (string) $app->get('tmp_path'));
        $this->job = $queue->status(true);
        $this->workerEnabled = PluginHelper::isEnabled('console', 'csc');
        $this->getDocument()->getWebAssetManager()->useScript('com_csc.import-status');

        ToolbarHelper::title(Text::_('COM_CSC_IMPORT'), 'file-import');
        parent::display($tpl);
    }
}
