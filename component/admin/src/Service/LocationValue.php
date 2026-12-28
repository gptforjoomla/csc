<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

\defined('_JEXEC') || die;

/** The portable value stored by the Joomla form field and custom field. */
final class LocationValue
{
    /** @return array{country:string,state:int,city:int}|null */
    public static function decode(mixed $value): ?array
    {
        if (!is_string($value) || strlen($value) > 160) {
            return null;
        }

        $values = json_decode($value, true, 4);
        if (!is_array($values)
            || !is_string($values['country'] ?? null)
            || !preg_match('/^[A-Z]{2}$/D', $values['country'])
            || !is_int($values['state'] ?? null) || $values['state'] < 0
            || !is_int($values['city'] ?? null) || $values['city'] < 0) {
            return null;
        }

        return ['country' => $values['country'], 'state' => $values['state'], 'city' => $values['city']];
    }
}
