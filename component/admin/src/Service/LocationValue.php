<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

\defined('_JEXEC') || die;

final class LocationValue
{
    public const LEVELS = ['region', 'subregion', 'country', 'state', 'city'];
    /** @return array{country:string,state:int,city:int}|null */
    public static function decode(mixed $value): ?array
    {
        $parts = self::unpack($value);
        if ($parts === null || $parts['format'] !== 'iso2') {
            return null;
        }

        return ['country' => $parts['country'], 'state' => $parts['state'], 'city' => $parts['city']];
    }

    /**
     * Read the persisted value without needing a database connection to identify its format.
     *
     * An integer JSON country value is a CSC ID. A three-digit string is an ISO numeric code
     * and keeps its leading zeros. Standalone scalar values use the field's configured format.
     *
     * @return array{country:int|string,state:int,city:int,format:string}|null
     */
    public static function unpack(mixed $value, bool $scalar = false): ?array
    {
        if ((!is_string($value) && !is_int($value)) || strlen((string) $value) > 160) {
            return null;
        }

        $value = trim((string) $value);
        if (!str_starts_with($value, '{')) {
            return $scalar && preg_match('/^[A-Z0-9]{1,10}$/D', $value)
                ? ['country' => $value, 'state' => 0, 'city' => 0, 'format' => '']
                : null;
        }

        $parts = json_decode($value, true, 4);
        $country = $parts['country'] ?? null;
        if (!is_int($parts['state'] ?? null) || $parts['state'] < 0 || !is_int($parts['city'] ?? null) || $parts['city'] < 0) {
            return null;
        }

        $format = match (true) {
            is_int($country) && $country > 0 => 'id',
            is_string($country) && preg_match('/^[A-Z]{2}$/D', $country) === 1 => 'iso2',
            is_string($country) && preg_match('/^[A-Z]{3}$/D', $country) === 1 => 'iso3',
            is_string($country) && preg_match('/^\d{3}$/D', $country) === 1 => 'numeric_code',
            default => '',
        };

        return $format === '' ? null : [
            'country' => $country,
            'state' => $parts['state'],
            'city' => $parts['city'],
            'format' => $format,
        ];
    }

    /**
     * Normalize the configured picker list and include geographic parents required by the selection.
     *
     * @return list<string> Visible levels in hierarchy order.
     */
    public static function pickers(array|string|null $settings, array $inherited = []): array
    {
        $available = self::LEVELS;
        $defaults = ['country', 'state', 'city'];
        $options = is_array($settings) ? $settings : explode(',', (string) $settings);
        $chosen = array_intersect($available, $options);
        if ($chosen === []) {
            return $defaults;
        }
        if (in_array('subregion', $chosen, true) && !in_array('region', $inherited, true)) {
            $chosen[] = 'region';
        }
        if ((in_array('state', $chosen, true) || in_array('city', $chosen, true)) && !in_array('country', $inherited, true)) {
            $chosen[] = 'country';
        }

        return array_values(array_intersect($available, $chosen));
    }

    /** @return array{region:int,subregion:int}|null */
    public static function readRegion(mixed $value): ?array
    {
        if (!is_string($value) || strlen($value) > 160) {
            return null;
        }
        $parts = json_decode($value, true, 4);
        $region = $parts['region'] ?? null;
        $subregion = $parts['subregion'] ?? 0;
        if (!is_int($region) || $region < 1 || !is_int($subregion) || $subregion < 0) {
            return null;
        }

        return ['region' => $region, 'subregion' => $subregion];
    }
}
