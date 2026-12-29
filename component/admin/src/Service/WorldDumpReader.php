<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

\defined('_JEXEC') || die;

final class WorldDumpReader
{
    /** Yield validated scalar tuples from an unmodified Countries States Cities MySQL dump. */
    public function read(string $path): \Generator
    {
        $compressed = file_get_contents($path, false, null, 0, 2) === "\x1f\x8b";
        $trailer = $compressed ? file_get_contents($path, false, null, -8, 8) : null;
        $crc = $compressed ? hash_init('crc32b') : null;
        $bytes = 0;
        $complete = false;
        $stream = fopen($compressed ? 'compress.zlib://' . $path : $path, 'rb');
        if (!$stream) {
            throw new \InvalidArgumentException('Cannot open the world SQL dump.');
        }

        try {
            $number = 0;
            while (($line = fgets($stream, 4194305)) !== false) {
                ++$number;
                if (strlen($line) >= 4194304 && !str_ends_with($line, "\n")) {
                    throw new \InvalidArgumentException('An SQL dump line exceeds 4 MiB.');
                }

                if ($crc !== null) {
                    hash_update($crc, $line);
                    $bytes += strlen($line);
                }

                if ($complete && trim($line) !== '') {
                    throw new \InvalidArgumentException('Unexpected data after the MySQL dump footer.');
                }
                if (str_starts_with($line, '-- Dump completed on ')) {
                    $complete = true;
                }

                // Dump directives, DDL and session statements are never sent to the database.
                if (!preg_match('/^\s*INSERT\b/i', $line)) {
                    continue;
                }

                if (!preg_match('/^\s*INSERT INTO \x60([a-z_]+)\x60\s+\(([\x60a-zA-Z0-9_,\s]+)\)\s+VALUES\s+/i', $line, $match)) {
                    throw new \InvalidArgumentException('Invalid INSERT header at dump line ' . $number . '.');
                }

                $kind = $match[1];
                $columns = array_map(static fn (string $column): string => trim($column, " \t\r\n\x60"), explode(',', $match[2]));
                $expected = array_keys(Datasets::FIELDS[$kind] ?? []);
                if ($expected === [] || count($columns) !== count($expected) || array_diff($expected, $columns)) {
                    throw new \InvalidArgumentException('Unexpected table or columns at dump line ' . $number . '.');
                }

                $offset = strlen($match[0]);
                while (true) {
                    $offset += strspn($line, " \t\r\n", $offset);
                    if (($line[$offset] ?? null) !== '(') {
                        throw new \InvalidArgumentException('Expected an SQL row at dump line ' . $number . '.');
                    }
                    ++$offset;
                    $values = [];
                    foreach ($columns as $index => $column) {
                        $offset += strspn($line, " \t\r\n", $offset);
                        $values[] = $this->scalar($line, $offset, $number);
                        $offset += strspn($line, " \t\r\n", $offset);
                        $separator = $index === count($columns) - 1 ? ')' : ',';
                        if (($line[$offset++] ?? null) !== $separator) {
                            throw new \InvalidArgumentException('Invalid column count at dump line ' . $number . '.');
                        }
                    }

                    yield [$kind, $columns, '(' . implode(',', $values) . ')'];
                    $offset += strspn($line, " \t\r\n", $offset);
                    $separator = $line[$offset++] ?? null;
                    if ($separator === ';' && trim(substr($line, $offset)) === '') {
                        break;
                    }
                    if ($separator !== ',') {
                        throw new \InvalidArgumentException('Invalid row separator at dump line ' . $number . '.');
                    }
                }
            }

            if (!feof($stream) || !$complete) {
                throw new \InvalidArgumentException('Could not read the entire world SQL dump.');
            }
            if ($crc !== null && pack('V2', hexdec(hash_final($crc)), $bytes & 0xffffffff) !== $trailer) {
                throw new \InvalidArgumentException('The gzip archive is incomplete or its checksum is invalid.');
            }
        } finally {
            fclose($stream);
        }
    }

    private function scalar(string $line, int &$offset, int $number): string
    {
        if (($line[$offset] ?? null) !== "'") {
            $length = strcspn($line, ",) \t\r\n", $offset);
            $value = substr($line, $offset, $length);
            $offset += $length;
            if ($value === 'NULL' || preg_match('/^[+-]?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?$/D', $value)) {
                return $value;
            }

            throw new \InvalidArgumentException('Expected a scalar SQL value at dump line ' . $number . '.');
        }

        $value = '';
        $size = strlen($line);
        ++$offset;
        while ($offset < $size) {
            $length = strcspn($line, "'\\", $offset);
            $value .= substr($line, $offset, $length);
            $offset += $length;
            $character = $line[$offset++] ?? null;
            if ($character === "'") {
                if (($line[$offset] ?? null) === "'") {
                    $value .= "'";
                    ++$offset;
                    continue;
                }

                // Hex literals prevent differences in SQL modes from changing the meaning of escaped text.
                return strpbrk($value, "'\\\0\x1a") === false ? "'" . $value . "'" : "X'" . bin2hex($value) . "'";
            }
            if ($character === '\\' && $offset < $size) {
                $escaped = $line[$offset++];
                $value .= match ($escaped) {
                    '0' => "\0",
                    'b' => "\x08",
                    'n' => "\n",
                    'r' => "\r",
                    't' => "\t",
                    'Z' => "\x1a",
                    '%', '_' => '\\' . $escaped,
                    default => $escaped,
                };
            }
        }

        throw new \InvalidArgumentException('An SQL string is incomplete at dump line ' . $number . '.');
    }
}
