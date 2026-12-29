<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Controller;

use Gptforjoomla\Component\Csc\Administrator\Service\GithubSnapshot;
use Gptforjoomla\Component\Csc\Administrator\Service\ImportQueue;
use Joomla\CMS\Cache\CacheControllerFactoryInterface;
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
        $this->respond($this->queue()->status(true));
    }

    /** Compare the installed snapshot with the latest release available to the importer. */
    public function release(): void
    {
        $this->assertAdmin();
        $lookup = static function (): ?array {
            try {
                return (new GithubSnapshot())->latest(5);
            } catch (\Exception) {
                return null;
            }
        };
        try {
            $cache = Factory::getContainer()->get(CacheControllerFactoryInterface::class)
                ->createCacheController('callback', [
                    'defaultgroup' => 'com_csc',
                    'caching' => true,
                    'lifetime' => 15,
                ]);
            $latest = $cache->get($lookup, [], 'csc-latest-github-release');
        } catch (\Exception) {
            $latest = $lookup();
        }

        if ($latest === null) {
            $this->respond(['message' => Text::_('COM_CSC_IMPORT_RELEASE_UNAVAILABLE')]);
            return;
        }

        $installed = $this->queue()->status(true)['installed_release_tag'] ?? '';
        $comparison = GithubSnapshot::compareTags($latest['tag'], $installed);
        $message = match ($comparison) {
            1 => 'COM_CSC_IMPORT_RELEASE_NEWER',
            0 => 'COM_CSC_IMPORT_RELEASE_CURRENT',
            -1 => 'COM_CSC_IMPORT_RELEASE_AHEAD',
            default => 'COM_CSC_IMPORT_RELEASE_UNKNOWN',
        };
        $this->respond([
            'tag' => $latest['tag'],
            'message' => Text::_($message),
            'assetMessage' => $latest['size'] > 0 ? '' : Text::_('COM_CSC_IMPORT_RELEASE_NO_ASSET'),
        ]);
    }

    private function respond(?array $data): void
    {
        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        echo new JsonResponse($data);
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
        $releaseTag = '';
        if (!$github) {
            $file = $this->input->files->get('world', [], 'array');
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                $this->setRedirect($url, Text::_('COM_CSC_WORLD_REQUIRED'), 'error');
                return;
            }
            $upload = $file['tmp_name'];
            $releaseTag = trim($this->input->post->getString('release_tag', ''));
            if ($releaseTag !== '' && !GithubSnapshot::isReleaseTag($releaseTag)) {
                $this->setRedirect($url, Text::_('COM_CSC_IMPORT_RELEASE_INVALID'), 'error');
                return;
            }
        }

        try {
            $queue = $this->queue();
            $queue->enqueue($upload, $releaseTag);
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
