<?php

declare(strict_types=1);

use Gptforjoomla\Component\Csc\Administrator\Service\ImportQueue;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Installer\InstallerScriptTrait;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Table\Extension;
use Joomla\Component\Scheduler\Administrator\Model\TaskModel;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

return new class implements InstallerScriptInterface {
    use InstallerScriptTrait;

    private const ROUTINE = 'plg_task_csc_import';

    /**
     * Enable and register the default background task once when the plugin is first installed.
     *
     * @param string $type Joomla installation operation.
     * @param InstallerAdapter $adapter Adapter installing the Task plugin.
     * @return bool Whether Joomla can complete installation.
     */
    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if ($type === 'update') {
            return $this->syncImportSchedule();
        }
        if (!in_array($type, ['install', 'discover_install'], true)) {
            return true;
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $app = Factory::getApplication();
        $db->transactionStart();
        try {
            $plugin = new Extension($db);
            if (!$plugin->load(['type' => 'plugin', 'folder' => 'task', 'element' => 'csc'])) {
                throw new \RuntimeException('The CSC Task plugin was not registered.');
            }
            $plugin->enabled = 1;
            if (!$plugin->store()) {
                throw new \RuntimeException('The CSC Task plugin could not be enabled.');
            }

            $model = $app->bootComponent('com_scheduler')->getMVCFactory()->createModel('Task', 'Administrator', ['ignore_request' => true]);
            if ($this->taskIds($db) === []) {
                $language = $app->getLanguage();
                $language->load('plg_task_csc', JPATH_PLUGINS . '/task/csc');

                if (!$model->save([
                    'id' => 0,
                    'title' => $language->_('PLG_TASK_CSC_IMPORT_TITLE'),
                    'type' => self::ROUTINE,
                    'state' => 1,
                    'cli_exclusive' => 1,
                    'execution_rules' => [
                        'rule-type' => 'manual',
                        'exec-day' => '',
                        'exec-time' => '',
                    ],
                ])) {
                    throw new \RuntimeException('The CSC scheduled task could not be created.');
                }
            }

            $db->transactionCommit();
        } catch (\Throwable $error) {
            $db->transactionRollback();
            Log::add($error->getMessage(), Log::ERROR, 'jerror');

            return false;
        }

        return $this->syncImportSchedule();
    }

    /** Synchronize the task with any imports already in the queue. */
    private function syncImportSchedule(): bool
    {
        try {
            $app = Factory::getApplication();
            // A fresh package installs the component before its namespace map is rebuilt.
            require_once JPATH_ADMINISTRATOR . '/components/com_csc/src/Service/ImportQueue.php';
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            (new ImportQueue($db, (string) $app->get('tmp_path')))->syncSchedule();

            return true;
        } catch (\Throwable $error) {
            Log::add($error->getMessage(), Log::ERROR, 'jerror');

            return false;
        }
    }

    /** Clean up jobs owned by this plugin if the plugin is uninstalled. */
    public function uninstall(InstallerAdapter $adapter): bool
    {
        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $app = Factory::getApplication();
            $table = $app->bootComponent('com_scheduler')->getMVCFactory()->createTable('Task', 'Administrator');
            foreach ($this->taskIds($db) as $id) {
                if (!$table->delete((int) $id)) {
                    throw new \RuntimeException('The CSC scheduled task could not be removed.');
                }
            }

            return true;
        } catch (\Throwable $error) {
            Log::add($error->getMessage(), Log::ERROR, 'jerror');

            return false;
        }
    }

    private function taskIds(DatabaseInterface $db): array
    {
        $type = self::ROUTINE;
        $query = $db->getQuery(true)->select($db->quoteName('id'))
            ->from($db->quoteName(TaskModel::TASK_TABLE))
            ->where($db->quoteName('type') . ' = :type')
            ->bind(':type', $type);

        return $db->setQuery($query)->loadColumn();
    }
};
