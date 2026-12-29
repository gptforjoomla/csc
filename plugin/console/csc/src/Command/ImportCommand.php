<?php

declare(strict_types=1);

namespace Gptforjoomla\Plugin\Console\Csc\Command;

use Gptforjoomla\Component\Csc\Administrator\Service\ImportQueue;
use Joomla\CMS\Factory;
use Joomla\Console\Command\AbstractCommand;
use Joomla\Database\DatabaseInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

\defined('_JEXEC') || die;

final class ImportCommand extends AbstractCommand
{
    protected static $defaultName = 'csc:import';

    protected function configure(): void
    {
        $this->setDescription('Process one pending full Countries, States and Cities import.');
    }

    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $app = $this->getApplication();
        $app->bootComponent('com_csc');
        if (function_exists('set_time_limit')) {
            set_time_limit(0);
        }
        $queue = new ImportQueue(Factory::getContainer()->get(DatabaseInterface::class), (string) $app->get('tmp_path'));
        $state = $queue->run();

        if ($state === 'completed') {
            $output->writeln('CSC reference data imported.');
        } elseif ($state === 'failed') {
            $output->writeln('CSC import failed. See the import status or Joomla log.');
            return 1;
        }

        return 0;
    }
}
