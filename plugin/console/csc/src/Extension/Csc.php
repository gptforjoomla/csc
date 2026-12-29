<?php

declare(strict_types=1);

namespace Gptforjoomla\Plugin\Console\Csc\Extension;

use Gptforjoomla\Plugin\Console\Csc\Command\ImportCommand;
use Joomla\Application\ApplicationEvents;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Console\Application;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') || die;

final class Csc extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [ApplicationEvents::BEFORE_EXECUTE => 'registerCommands'];
    }

    /** Register the background import command in Joomla's console application. */
    public function registerCommands(): void
    {
        $app = $this->getApplication();
        if ($app instanceof Application) {
            $app->addCommand(new ImportCommand());
        }
    }
}
