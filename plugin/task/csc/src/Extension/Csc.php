<?php

declare(strict_types=1);

namespace Gptforjoomla\Plugin\Task\Csc\Extension;

use Gptforjoomla\Component\Csc\Administrator\Service\ImportQueue;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') || die;

final class Csc extends CMSPlugin implements SubscriberInterface
{
    use TaskPluginTrait;

    protected $autoloadLanguage = true;

    protected const TASKS_MAP = [
        ImportQueue::SCHEDULE_TYPE => [
            'langConstPrefix' => 'PLG_TASK_CSC_IMPORT',
            'form' => 'import',
            'method' => 'runImport',
        ],
    ];

    public function __construct(array $config, private readonly DatabaseInterface $db)
    {
        parent::__construct($config);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            'onTaskOptionsList' => 'advertiseRoutines',
            'onExecuteTask' => 'standardRoutineHandler',
            'onTaskExecuteSuccess' => 'syncImportSchedule',
            'onTaskExecuteFailure' => 'syncImportSchedule',
            'onContentPrepareForm' => 'enhanceTaskItemForm',
        ];
    }

    /**
     * Synchronize CSC after Joomla writes the task result and its next execution date.
     *
     * @param Event $event Scheduler event with the completed task as its subject.
     */
    public function syncImportSchedule(Event $event): void
    {
        $task = $event->getArgument('subject');
        $app = $this->getApplication();
        if ($task->get('type') !== ImportQueue::SCHEDULE_TYPE || !$app->isClient('cli')) {
            return;
        }

        try {
            (new ImportQueue($this->db, (string) $app->get('tmp_path')))->syncSchedule();
        } catch (\Throwable $error) {
            $task->log($error->getMessage(), 'error');
        }
    }

    /** Process queued imports from the Joomla CLI Scheduler. */
    protected function runImport(ExecuteTaskEvent $event): int
    {
        $app = $this->getApplication();
        $lang = $app->getLanguage();

        if (!$app->isClient('cli')) {
            $message = $lang->_('PLG_TASK_CSC_IMPORT_CLI_REQUIRED');
            $this->snapshot['output'] = $message;
            $this->logTask($message, 'warning');

            return Status::NO_RUN;
        }

        try {
            $app->bootComponent('com_csc');
            $queue = new ImportQueue($this->db, (string) $app->get('tmp_path'));
            $result = $queue->run();

            if ($result === 'failed') {
                $this->logTask($lang->_('PLG_TASK_CSC_IMPORT_FAILED'), 'error');

                return Status::KNOCKOUT;
            }
            if ($result === 'busy') {
                return Status::WILL_RESUME;
            }
            if ($result === 'completed') {
                $this->logTask($lang->_('PLG_TASK_CSC_IMPORT_COMPLETED'));
            }
        } catch (\Throwable $error) {
            $this->logTask($error->getMessage(), 'error');

            return Status::KNOCKOUT;
        }

        return Status::OK;
    }
}
