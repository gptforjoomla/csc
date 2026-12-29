<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

use Joomla\CMS\Http\HttpFactory;

\defined('_JEXEC') || die;

final class GithubSnapshot
{
    private const REPOSITORY = 'dr5hn/countries-states-cities-database';
    public const ASSET_NAME = 'sql-world.sql.gz';

    /** Check whether a release tag can safely name a release or download URL segment. */
    public static function isReleaseTag(string $tag): bool
    {
        return preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,99}$/D', $tag) === 1;
    }

    /**
     * Compare upstream version tags, including numeric export revisions such as -export.2.
     *
     * @param string $first Release tag being compared.
     * @param string $second Release tag used as the reference.
     * @return int|null The ordering of the first tag, or null if the tags cannot be ordered.
     */
    public static function compareTags(string $first, string $second): ?int
    {
        if ($first !== '' && $first === $second) {
            return 0;
        }

        $pattern = '/^v?(\d+\.\d+\.\d+)(?:-export\.(\d+))?$/D';
        if (!preg_match($pattern, $first, $left) || !preg_match($pattern, $second, $right)) {
            return null;
        }

        return version_compare($left[1] . '.' . ($left[2] ?? '0'), $right[1] . '.' . ($right[2] ?? '0'));
    }

    /**
     * Read the upstream release marked as latest and its MySQL world export metadata.
     *
     * @param int $timeout Maximum time in seconds allowed for the metadata request.
     * @return array{tag: string, size: int, digest: string} A zero size means the export is unavailable.
     * @throws \Throwable If GitHub cannot return valid release metadata.
     */
    public function latest(int $timeout = 20): array
    {
        $request = HttpFactory::getHttp()->get('https://api.github.com/repos/' . self::REPOSITORY . '/releases/latest', [
            'Accept' => 'application/vnd.github+json',
            'User-Agent' => 'Joomla CSC',
        ], $timeout);
        if ($request->getStatusCode() !== 200) {
            throw new \RuntimeException('The GitHub release API returned HTTP ' . $request->getStatusCode() . '.');
        }
        $record = json_decode((string) $request->getBody(), true, 32, JSON_THROW_ON_ERROR);
        $tag = (string) ($record['tag_name'] ?? '');
        if (!self::isReleaseTag($tag)) {
            throw new \RuntimeException('GitHub did not provide a valid release tag.');
        }

        $assets = array_column($record['assets'] ?? [], null, 'name');
        $asset = $assets[self::ASSET_NAME] ?? [];

        return [
            'tag' => $tag,
            'size' => ($asset['state'] ?? '') === 'uploaded' ? max(0, (int) ($asset['size'] ?? 0)) : 0,
            'digest' => (string) ($asset['digest'] ?? ''),
        ];
    }

    /**
     * Download the MySQL world export of the latest published release directly to disk.
     *
     * @param string $path Destination in Joomla's temporary directory.
     * @param callable(string): void $release Report the selected release tag.
     * @param callable(int, int): void $progress Report durably downloaded bytes and the asset size.
     * @throws \Throwable If the asset cannot be selected, transferred, or verified.
     */
    public function download(string $path, callable $release, callable $progress): void
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('The PHP CLI cURL extension is required for importing from GitHub.');
        }

        ['tag' => $tag, 'size' => $size, 'digest' => $digest] = $this->latest();
        if ($size === 0) {
            throw new \RuntimeException('GitHub release ' . $tag . ' does not provide ' . self::ASSET_NAME . '.');
        }

        $release($tag);
        $progress(0, $size);
        $url = 'https://github.com/' . self::REPOSITORY . '/releases/download/' . rawurlencode($tag) . '/' . rawurlencode(self::ASSET_NAME);
        $stream = fopen($path, 'wb');
        if (!$stream) {
            throw new \RuntimeException('The temporary download file could not be opened.');
        }
        @chmod($path, 0600);

        $curl = curl_init($url);
        $lastUpdate = microtime(true);
        try {
            curl_setopt_array($curl, [
                CURLOPT_FILE => $stream,
                CURLOPT_FAILONERROR => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 4,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_CONNECTTIMEOUT => 20,
                CURLOPT_LOW_SPEED_LIMIT => 1024,
                CURLOPT_LOW_SPEED_TIME => 60,
                CURLOPT_USERAGENT => 'Joomla CSC',
                CURLOPT_NOPROGRESS => false,
                CURLOPT_XFERINFOFUNCTION => static function ($handle, $expected, $received) use ($size, $progress, &$lastUpdate): int {
                    if ($received > $size) {
                        return 1;
                    }
                    if ($received > 0 && microtime(true) - $lastUpdate >= 1.0) {
                        $progress((int) $received, $size);
                        $lastUpdate = microtime(true);
                    }

                    return 0;
                },
            ]);
            if (curl_exec($curl) === false) {
                throw new \RuntimeException('GitHub download failed: ' . curl_error($curl));
            }
        } finally {
            unset($curl);
            fclose($stream);
        }

        clearstatcache(true, $path);
        if (filesize($path) !== $size) {
            throw new \RuntimeException('The GitHub download size does not match the release asset.');
        }
        if ($digest !== '' && !hash_equals($digest, 'sha256:' . hash_file('sha256', $path))) {
            throw new \RuntimeException('The GitHub download checksum does not match the release asset.');
        }
        $progress($size, $size);
    }
}
