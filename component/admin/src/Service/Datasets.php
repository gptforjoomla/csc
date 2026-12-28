<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

\defined('_JEXEC') || die;

final class Datasets
{
    public const ALL = [
        'countries' => 'COM_CSC_COUNTRIES',
        'states' => 'COM_CSC_STATES',
        'cities' => 'COM_CSC_CITIES',
    ];

    public static function table(string $kind): string
    {
        if (!isset(self::ALL[$kind])) {
            throw new \InvalidArgumentException('Invalid CSC dataset.');
        }

        return '#__csc_' . $kind;
    }
}
