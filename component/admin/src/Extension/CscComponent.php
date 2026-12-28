<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Extension;

use Gptforjoomla\Component\Csc\Administrator\Service\Locations;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\MVCComponent;

\defined('_JEXEC') || die;

final class CscComponent extends MVCComponent
{
    public function __construct(ComponentDispatcherFactoryInterface $dispatcher, private readonly Locations $locations)
    {
        parent::__construct($dispatcher);
    }

    /** Return the location service for other extensions running on this Joomla site. */
    public function getLocations(): Locations
    {
        return $this->locations;
    }
}
