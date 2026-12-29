<?php

declare(strict_types=1);

use Gptforjoomla\Component\Csc\Administrator\Service\SchemaMigration;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Installer\InstallerScriptTrait;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

if (!trait_exists(InstallerScriptTrait::class)) {
    class Com_CscInstallerScript
    {
        public function preflight($type, $adapter)
        {
            throw new \RuntimeException('CSC 6 requires Joomla 6 and PHP 8.3 or later.');
        }
    }

    return;
}

return new class implements InstallerScriptInterface {
    use InstallerScriptTrait;

    public function __construct()
    {
        $this->minimumJoomla = '6.0.0';
        $this->minimumPhp = '8.3.0';
        $this->deleteFiles = [
            '/administrator/components/com_csc/src/Service/Importer.php',
            '/administrator/components/com_csc/src/Service/SnapshotReader.php',
        ];
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        if (!in_array($type, ['install', 'update', 'discover_install'], true)) {
            return true;
        }

        $services = JPATH_ADMINISTRATOR . '/components/com_csc/src/Service/';
        require_once $services . 'Datasets.php';
        require_once $services . 'SchemaMigration.php';

        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            (new SchemaMigration($db))->migrate();
            $queue = file_get_contents(JPATH_ADMINISTRATOR . '/components/com_csc/sql/import-queue.mysql.sql');
            if ($queue === false) {
                throw new \RuntimeException('Could not read the CSC import queue schema.');
            }
            $db->setQuery($queue)->execute();
            $this->migrateImportVersion($db);

            if ($type === 'update') {
                $this->removeFiles();
            }

            return true;
        } catch (\Throwable $error) {
            Log::add($error->getMessage(), Log::ERROR, 'jerror');
            return false;
        }
    }

    /**
     * Add snapshot metadata and recover the last completed import on older installations.
     *
     * @param DatabaseInterface $db Installation database connection.
     * @throws \Throwable If the queue schema or completed import cannot be migrated.
     */
    private function migrateImportVersion(DatabaseInterface $db): void
    {
        $table = '#__csc_import_queue';
        $columns = $db->getTableColumns($db->replacePrefix($table));
        $add = [];
        foreach (['installed_source' => 8, 'installed_release_tag' => 100] as $name => $length) {
            if (!isset($columns[$name])) {
                $add[] = 'ADD ' . $db->quoteName($name) . " VARCHAR($length) NOT NULL DEFAULT ''";
            }
        }
        if ($add !== []) {
            $db->setQuery('ALTER TABLE ' . $db->quoteName($table) . ' ' . implode(', ', $add))->execute();
        }

        // The old queue retained the release tag only until the next import was queued.
        $db->setQuery('UPDATE ' . $db->quoteName($table) . ' SET installed_source = source, installed_release_tag = release_tag'
            . " WHERE id = 1 AND installed_source = '' AND phase = 'completed' AND source IN ('github', 'upload')")->execute();
    }
};
