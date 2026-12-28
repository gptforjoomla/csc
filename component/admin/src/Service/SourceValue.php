<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

\defined('_JEXEC') || die;

final class SourceValue
{
    public static function normalize(mixed $value, string $type, string $kind, int|string $row, string $column): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($type === 'json') {
            try {
                if (is_string($value)) {
                    $value = json_decode($value, false, 32, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
                }
                if ($value === null) {
                    return null;
                }
                if (is_array($value) || is_object($value)) {
                    return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
            } catch (\JsonException $error) {
                throw new \InvalidArgumentException($kind . ' record ' . $row . ' has invalid ' . $column . '.', previous: $error);
            }
            throw new \InvalidArgumentException($kind . ' record ' . $row . ' has invalid ' . $column . '.');
        }
        if (!is_scalar($value)) {
            throw new \InvalidArgumentException($kind . ' record ' . $row . ' has invalid ' . $column . '.');
        }

        $string = trim(is_bool($value) ? (string) (int) $value : (string) $value);
        if ($string === '' || ($type === 'id' && $string === '0')) {
            return null;
        }

        [$format, $length] = array_pad(explode(':', $type, 2), 2, '255');
        $valid = match ($format) {
            'text' => mb_strlen($string) <= (int) $length,
            'iso2' => preg_match('/^[A-Z]{2}$/D', $string),
            'iso3' => preg_match('/^[A-Z]{3}$/D', $string),
            'numeric_code' => preg_match('/^[0-9]{3}$/D', $string),
            'id' => ctype_digit($string) && (float) $string <= 4294967295,
            'smallint' => ctype_digit($string) && (float) $string <= 65535,
            'int' => preg_match('/^-?[0-9]+$/D', $string) && (float) $string >= -2147483648 && (float) $string <= 2147483647,
            'bigint' => ctype_digit($string) && (strlen($string) < 20 || (strlen($string) === 20 && strcmp($string, '18446744073709551615') <= 0)),
            'flag' => $string === '0' || $string === '1',
            'latitude' => is_numeric($string) && abs((float) $string) <= 90,
            'longitude' => is_numeric($string) && abs((float) $string) <= 180,
            'decimal' => is_numeric($string) && is_finite((float) $string),
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})?)?$/D', $string)
                && checkdate((int) substr($string, 5, 2), (int) substr($string, 8, 2), (int) substr($string, 0, 4)),
            default => false,
        };
        if (!$valid) {
            throw new \InvalidArgumentException(sprintf('%s record %s has invalid %s.', $kind, $row, $column));
        }

        return match ($format) {
            'latitude', 'longitude' => number_format((float) $string, 8, '.', ''),
            'date' => (new \DateTimeImmutable($string, new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            default => $string,
        };
    }
}
