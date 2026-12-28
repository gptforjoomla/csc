<?php

declare(strict_types=1);

use Gptforjoomla\Component\Csc\Administrator\Extension\CscComponent;
use Gptforjoomla\Component\Csc\Administrator\Service\Locations;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

\defined('_JEXEC') || die;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $namespace = 'Gptforjoomla\Component\Csc';
        $container->registerServiceProvider(new ComponentDispatcherFactory($namespace));
        $container->registerServiceProvider(new MVCFactory($namespace));
        $container->set(ComponentInterface::class, static function (Container $container): CscComponent {
            $component = new CscComponent(
                $container->get(ComponentDispatcherFactoryInterface::class),
                new Locations($container->get(DatabaseInterface::class))
            );
            $component->setMVCFactory($container->get(MVCFactoryInterface::class));

            return $component;
        });
    }
};
