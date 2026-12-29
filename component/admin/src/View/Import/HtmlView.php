<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\View\Import;

use Gptforjoomla\Component\Csc\Administrator\Service\ImportQueue;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Component\Scheduler\Administrator\Model\TaskModel;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

final class HtmlView extends BaseHtmlView
{
    protected ?array $job = null;
    protected ?object $schedule = null;
    protected bool $canManageSchedule = false;
    protected bool $consoleEnabled = false;

    public function display($tpl = null): void
    {
        $user = $this->getCurrentUser();
        if (!$user->authorise('core.admin', 'com_csc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $app = Factory::getApplication();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $queue = new ImportQueue($db, (string) $app->get('tmp_path'));
        $this->job = $queue->status(true);
        $this->consoleEnabled = PluginHelper::isEnabled('console', 'csc');

        if (ComponentHelper::isEnabled('com_scheduler')) {
            $this->canManageSchedule = $user->authorise('core.manage', 'com_scheduler');
            if (PluginHelper::isEnabled('task', 'csc')) {
                $routine = ImportQueue::SCHEDULE_TYPE;
                $query = $db->getQuery(true)->select($db->quoteName(['id', 'last_execution']))
                    ->from($db->quoteName(TaskModel::TASK_TABLE))
                    ->where($db->quoteName('type') . ' = :routine')
                    ->where($db->quoteName('state') . ' = 1')
                    ->order($db->quoteName('id'))
                    ->bind(':routine', $routine);
                $this->schedule = $db->setQuery($query, 0, 1)->loadObject();
            }
        }

        $this->getDocument()->getWebAssetManager()->useScript('com_csc.import-status');
        ToolbarHelper::title(Text::_('COM_CSC_IMPORT'), 'file-import');
        parent::display($tpl);
    }
}
