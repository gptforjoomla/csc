<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Controller;

use Gptforjoomla\Component\Csc\Administrator\Service\Datasets;
use Gptforjoomla\Component\Csc\Administrator\Service\Importer;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') || die;

final class LocationsController extends BaseController
{
    public function save(): void
    {
        $this->checkToken();
        $user = $this->app->getIdentity();
        $kind = $this->input->post->getCmd('kind');
        $id = $this->input->post->getInt('id', 0);
        if (!isset(Datasets::ALL[$kind]) || !is_int($id) || $id < 1
            || (!$user->authorise('core.edit', 'com_csc') && !$user->authorise('core.edit.state', 'com_csc'))) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->getQuery(true)->update($db->quoteName(Datasets::table($kind)))
            ->where($db->quoteName('id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER);
        if ($user->authorise('core.edit', 'com_csc')) {
            $name = trim($this->input->post->getString('name', ''));
            $native = trim($this->input->post->getString('native', ''));
            if ($name === '' || mb_strlen($name) > ($kind === 'countries' ? 100 : 255) || mb_strlen($native) > 255) {
                $this->setRedirect(Route::_('index.php?option=com_csc&kind=' . $kind, false), Text::_('JGLOBAL_VALIDATION_FORM_FAILED'), 'error');

                return;
            }

            $query->set($db->quoteName('name') . ' = :name')->bind(':name', $name)
                ->set($db->quoteName('native') . ' = :native')->bind(':native', $native);
        }
        if ($user->authorise('core.edit.state', 'com_csc')) {
            $state = $this->input->post->getInt('state', 0) === 1 ? 1 : 0;
            $query->set($db->quoteName('state') . ' = :state')->bind(':state', $state, ParameterType::INTEGER);
        }

        $db->setQuery($query)->execute();
        $this->setRedirect(Route::_('index.php?option=com_csc&kind=' . $kind, false), Text::_('JLIB_APPLICATION_SAVE_SUCCESS'));
    }

    public function import(): void
    {
        $this->checkToken();
        if (!$this->app->getIdentity()->authorise('core.admin', 'com_csc')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $files = [];
        foreach (array_keys(Datasets::ALL) as $kind) {
            $file = $this->input->files->get($kind, [], 'array');
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                $this->setRedirect(Route::_('index.php?option=com_csc', false), Text::_('COM_CSC_IMPORT_FILES_REQUIRED'), 'error');

                return;
            }
            $files[$kind] = $file['tmp_name'];
        }

        try {
            $importer = new Importer(Factory::getContainer()->get(DatabaseInterface::class));
            $importer->import($files);
            $this->setRedirect(Route::_('index.php?option=com_csc', false), Text::_('COM_CSC_IMPORT_SUCCESS'));
        } catch (\InvalidArgumentException $exception) {
            $this->setRedirect(Route::_('index.php?option=com_csc', false), Text::_('COM_CSC_IMPORT_INVALID') . ' ' . $exception->getMessage(), 'error');
        } catch (\Throwable $exception) {
            Log::addLogger(['text_file' => 'com_csc.php'], Log::ERROR, ['com_csc']);
            Log::add($exception->getMessage(), Log::ERROR, 'com_csc');
            $this->setRedirect(Route::_('index.php?option=com_csc', false), Text::_('COM_CSC_IMPORT_FAILED'), 'error');
        }
    }
}
