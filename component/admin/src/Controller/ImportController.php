<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Controller;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Gptforjoomla\Component\Csc\Administrator\Service\Importer;
use Gptforjoomla\Component\Csc\Administrator\Service\ImportQueue;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

final class ImportController extends BaseController
{
    /** Import the optional three-file refresh through its existing entry point. */
    public function run(): void
    {
        if (!$this->checkToken()) {
            return;
        }
        $this->assertAdmin();
        $url = Route::_('index.php?option=com_csc&view=import', false);
        $files = [];
        foreach (array_keys(Datasets::ALL) as $kind) {
            $file = $this->input->files->get($kind, [], 'array');
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                $this->setRedirect($url, Text::_('COM_CSC_IMPORT_FILES_REQUIRED'), 'error');
                return;
            }
            $files[$kind] = $file['tmp_name'];
        }

        try {
            (new Importer(Factory::getContainer()->get(DatabaseInterface::class)))->import($files);
            $this->setRedirect($url, Text::_('COM_CSC_IMPORT_SUCCESS'));
        } catch (\InvalidArgumentException $error) {
            $this->setRedirect($url, Text::_('COM_CSC_IMPORT_INVALID') . ' ' . $error->getMessage(), 'error');
        } catch (\Throwable $error) {
            Log::addLogger(['text_file' => 'com_csc.php'], Log::ERROR, ['com_csc']);
            Log::add($error->getMessage(), Log::ERROR, 'com_csc');
            $this->setRedirect($url, Text::_('COM_CSC_IMPORT_FAILED'), 'error');
        }
    }

    /** Queue a local MySQL export and return without parsing the dump. */
    public function world(): void
    {
        $this->enqueue(false);
    }

    /** Queue the official GitHub export for download and import by the CLI worker. */
    public function github(): void
    {
        $this->enqueue(true);
    }

    /** Return the current phase and counters to the administrator's import status panel. */
    public function status(): void
    {
        $this->assertAdmin();
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        echo new JsonResponse($this->queue()->status(true));
        $this->app->close();
    }

    private function enqueue(bool $github): void
    {
        if (!$this->checkToken()) {
            return;
        }
        $this->assertAdmin();
        $url = Route::_('index.php?option=com_csc&view=import', false);
        $upload = null;
        if (!$github) {
            $file = $this->input->files->get('world', [], 'array');
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                $this->setRedirect($url, Text::_('COM_CSC_WORLD_REQUIRED'), 'error');
                return;
            }
            $upload = $file['tmp_name'];
        }

        try {
            $queue = $this->queue();
            $queue->enqueue($upload);
            $this->setRedirect($url, Text::_('COM_CSC_IMPORT_QUEUED'));
        } catch (\Throwable $error) {
            Log::addLogger(['text_file' => 'com_csc.php'], Log::ERROR, ['com_csc']);
            Log::add($error->getMessage(), Log::ERROR, 'com_csc');
            $this->setRedirect($url, Text::_('COM_CSC_IMPORT_QUEUE_FAILED'), 'error');
        }
    }

    private function assertAdmin(): void
    {
        if (!$this->app->getIdentity()->authorise('core.admin', 'com_csc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    private function queue(): ImportQueue
    {
        return new ImportQueue(Factory::getContainer()->get(DatabaseInterface::class), (string) $this->app->get('tmp_path'));
    }
}
