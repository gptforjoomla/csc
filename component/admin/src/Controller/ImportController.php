<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Controller;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Gptforjoomla\Component\Csc\Administrator\Service\Importer;
use Gptforjoomla\Component\Csc\Administrator\Service\WorldImporter;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

final class ImportController extends BaseController
{
    public function run(): void
    {
        $this->process(static function (DatabaseInterface $db, array $files): void {
            (new Importer($db))->import($files);
        }, array_keys(Datasets::ALL));
    }

    public function world(): void
    {
        $this->process(static function (DatabaseInterface $db, array $files): void {
            if (function_exists('set_time_limit')) {
                set_time_limit(600);
            }
            (new WorldImporter($db))->import($files['world']);
        }, ['world']);
    }

    private function process(callable $import, array $required): void
    {
        if (!$this->checkToken()) {
            return;
        }
        if (!$this->app->getIdentity()->authorise('core.admin', 'com_csc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $url = Route::_('index.php?option=com_csc&view=import', false);
        $files = [];
        foreach ($required as $kind) {
            $file = $this->input->files->get($kind, [], 'array');
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                $key = $required === ['world'] ? 'COM_CSC_WORLD_REQUIRED' : 'COM_CSC_IMPORT_FILES_REQUIRED';
                $this->setRedirect($url, Text::_($key), 'error');
                return;
            }
            $files[$kind] = $file['tmp_name'];
        }

        try {
            $import(Factory::getContainer()->get(DatabaseInterface::class), $files);
            $this->setRedirect($url, Text::_('COM_CSC_IMPORT_SUCCESS'));
        } catch (\InvalidArgumentException $error) {
            $this->setRedirect($url, Text::_('COM_CSC_IMPORT_INVALID') . ' ' . $error->getMessage(), 'error');
        } catch (\Throwable $error) {
            Log::addLogger(['text_file' => 'com_csc.php'], Log::ERROR, ['com_csc']);
            Log::add($error->getMessage(), Log::ERROR, 'com_csc');
            $this->setRedirect($url, Text::_('COM_CSC_IMPORT_FAILED'), 'error');
        }
    }
}
