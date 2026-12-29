<?php

declare(strict_types=1);

use Gptforjoomla\Plugin\Task\Csc\Extension\Csc;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

\defined('_JEXEC') || die;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, static function (Container $container): Csc {
            $plugin = new Csc((array) PluginHelper::getPlugin('task', 'csc'), $container->get(DatabaseInterface::class));
            $plugin->setApplication(Factory::getApplication());

            return $plugin;
        });
    }
};
