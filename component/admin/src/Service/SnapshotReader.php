<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

\defined('_JEXEC') || die;

final class SnapshotReader
{
    /** Stream one source entity at a time from a plain or Gzip-compressed JSON array or CSV file. */
    public function read(string $path): \Generator
    {
        $magic = file_get_contents($path, false, null, 0, 2);
        $stream = fopen($magic === "\x1f\x8b" ? 'compress.zlib://' . $path : $path, 'rb');
        if (!$stream) {
            throw new \InvalidArgumentException('Cannot open the data file.');
        }

        try {
            $head = fread($stream, 4096);
            if ($head === false || !rewind($stream)) {
                throw new \InvalidArgumentException('Cannot read the data file.');
            }
            if (str_starts_with($head, "\xEF\xBB\xBF")) {
                fread($stream, 3);
                $head = substr($head, 3);
            }

            yield from str_starts_with(ltrim($head), '[') ? $this->json($stream) : $this->csv($stream);
        } finally {
            fclose($stream);
        }
    }

    private function csv($stream): \Generator
    {
        $header = fgetcsv($stream, 1048576, ',', '"', '');
        if (!is_array($header) || in_array(null, $header, true) || count($header) !== count(array_unique($header))) {
            throw new \InvalidArgumentException('Invalid CSV header.');
        }
        while (($row = fgetcsv($stream, 1048576, ',', '"', '')) !== false) {
            if ($row === [null]) {
                continue;
            }
            if (count($header) !== count($row)) {
                throw new \InvalidArgumentException('A CSV row does not match the header.');
            }
            yield array_combine($header, $row);
        }
    }

    private function json($stream): \Generator
    {
        $expected = '[';
        $depth = 0;
        $quoted = false;
        $escaped = false;
        $record = '';

        // Reading a full cities JSON file at once exceeds PHP's memory limit on most Joomla sites.
        while (!feof($stream)) {
            $chunk = fread($stream, 65536);
            if ($chunk === false) {
                throw new \InvalidArgumentException('Cannot read the JSON data file.');
            }

            $size = strlen($chunk);
            $offset = 0;
            $start = 0;
            while ($offset < $size) {
                if ($depth === 0) {
                    $offset += strspn($chunk, " \r\n\t", $offset);
                    if ($offset === $size) {
                        break;
                    }
                    $character = $chunk[$offset++];
                    if ($character === '[' && $expected === '[') {
                        $expected = 'first';
                    } elseif ($character === ']' && in_array($expected, ['first', 'separator'], true)) {
                        $expected = 'end';
                    } elseif ($character === ',' && $expected === 'separator') {
                        $expected = 'record';
                    } elseif ($character === '{' && in_array($expected, ['first', 'record'], true)) {
                        $start = $offset - 1;
                        $depth = 1;
                    } else {
                        throw new \InvalidArgumentException('The JSON data file must contain one array of objects.');
                    }

                    continue;
                }

                if ($quoted) {
                    if ($escaped) {
                        $escaped = false;
                        ++$offset;
                        continue;
                    }
                    $offset += strcspn($chunk, '"\\', $offset);
                    if ($offset < $size) {
                        $escaped = $chunk[$offset] === '\\';
                        $quoted = $escaped;
                        ++$offset;
                    }
                    continue;
                }

                $offset += strcspn($chunk, '{}"', $offset);
                if ($offset === $size) {
                    break;
                }
                $character = $chunk[$offset++];
                if ($character === '"') {
                    $quoted = true;
                } elseif ($character === '{') {
                    ++$depth;
                } elseif (--$depth === 0) {
                    $record .= substr($chunk, $start, $offset - $start);
                    if (strlen($record) > 1048576) {
                        throw new \InvalidArgumentException('A JSON record is too large.');
                    }

                    try {
                        $value = json_decode($record, false, 32, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
                    } catch (\JsonException $error) {
                        throw new \InvalidArgumentException('A JSON record is malformed.', previous: $error);
                    }
                    yield (array) $value;
                    $record = '';
                    $expected = 'separator';
                    $start = $offset;
                }
            }

            if ($depth !== 0) {
                $record .= substr($chunk, $start);
                if (strlen($record) > 1048576) {
                    throw new \InvalidArgumentException('A JSON record is too large.');
                }
            }
        }

        if ($expected !== 'end' || $depth !== 0) {
            throw new \InvalidArgumentException('The JSON data file ended before its array was complete.');
        }
    }
}
