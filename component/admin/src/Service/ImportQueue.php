<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') || die;

final class ImportQueue
{
    public const TABLE = '#__csc_import_queue';
    public const SCHEDULE_TYPE = 'plg_task_csc_import';
    public const ACTIVE = ['queued', 'downloading', 'staging', 'validating', 'applying'];
    private const MAX_ATTEMPTS = 2;

    public function __construct(private readonly DatabaseInterface $db, private readonly string $directory)
    {
    }

    /**
     * Queue a full import and move any HTTP upload out of PHP's request-scoped storage.
     *
     * @param string|null $upload Temporary uploaded file, or null to download a GitHub release.
     * @throws \RuntimeException If the upload cannot be stored or another import is active.
     */
    public function enqueue(?string $upload): void
    {
        $db = $this->db;
        $old = $this->status();
        $token = bin2hex(random_bytes(16));
        $path = $this->path($token);
        if ($upload !== null) {
            if (!move_uploaded_file($upload, $path)) {
                throw new \RuntimeException('The uploaded file could not be stored in the Joomla temporary directory.');
            }
            @chmod($path, 0600);
        }

        try {
            $db->setQuery('INSERT IGNORE INTO ' . self::TABLE . ' (id) VALUES (1)')->execute();
            $this->update([
                'token' => $token,
                'source' => $upload === null ? 'github' : 'upload',
                'phase' => 'queued',
                'attempts' => 0,
                'progress' => 0,
                'total' => 0,
                'release_tag' => '',
                'error' => '',
            ], " AND phase IN ('idle','completed','failed')", true);
            if ($db->getAffectedRows() !== 1) {
                throw new \RuntimeException('Another full CSC import is already queued or running.');
            }
        } catch (\Throwable $error) {
            $this->removeFile($path);
            throw $error;
        }

        if ($old && in_array($old['phase'], ['completed', 'failed'], true)) {
            $this->removeFile($this->path($old['token']));
        }
    }

    /** Return the current job without including the internal file token. */
    public function status(bool $public = false): ?array
    {
        $row = $this->db->setQuery('SELECT * FROM ' . self::TABLE . ' WHERE id = 1')->loadAssoc();
        if ($public && $row) {
            unset($row['token']);
        }

        return $row ?: null;
    }

    /**
     * Pick up the queued job from Joomla CLI and serialize concurrent cron invocations.
     *
     * A job interrupted by a process exit can retry once. The result is committed in the
     * same transaction as the reference data, so a retry cannot reapply a committed job.
     *
     * @return string Terminal job state or idle/busy when there is no work for this process.
     * @throws \Throwable If the worker cannot obtain or update its queue.
     */
    public function run(): string
    {
        $db = $this->db;
        $lock = "SHA2(CONCAT(DATABASE(), ':csc:queue:', " . $db->quote($db->getPrefix()) . '), 256)';
        if ((int) $db->setQuery('SELECT GET_LOCK(' . $lock . ', 0)')->loadResult() !== 1) {
            return 'busy';
        }

        try {
            $job = $this->status();
            if (!$job || $job['phase'] === 'idle') {
                return 'idle';
            }

            $path = $this->path($job['token']);
            if (!in_array($job['phase'], self::ACTIVE, true)) {
                $this->removeFile($path);
                return 'idle';
            }

            if ((int) $job['attempts'] >= self::MAX_ATTEMPTS) {
                $this->update(['phase' => 'failed', 'error' => 'The background worker was interrupted twice.']);
                $this->removeFile($path);
                return 'failed';
            }

            $this->update([
                'attempts' => (int) $job['attempts'] + 1,
                'phase' => $job['source'] === 'github' ? 'downloading' : 'staging',
                'progress' => 0,
                'total' => 0,
            ]);

            $removeFile = false;
            try {
                if ($job['source'] === 'github') {
                    (new GithubSnapshot())->download(
                        $path,
                        fn (string $tag) => $this->update(['release_tag' => $tag]),
                        fn (int $bytes, int $size) => $this->update(['progress' => $bytes, 'total' => $size])
                    );
                }

                (new WorldImporter($db))->import(
                    $path,
                    fn (string $phase, int $rows) => $this->update(['phase' => $phase, 'progress' => $rows, 'total' => 0]),
                    fn (int $rows) => $this->update(['phase' => 'completed', 'progress' => $rows, 'total' => $rows])
                );
                $removeFile = true;
                return 'completed';
            } catch (\Throwable $error) {
                $message = mb_strcut($error->getMessage(), 0, 1000, 'UTF-8');
                // A cleanup error after commit must not mark the applied job, or a more recent job, as failed.
                $this->update(
                    ['phase' => 'failed', 'error' => $message],
                    ' AND token = ' . $db->quote($job['token']) . " AND phase <> 'completed'"
                );
                $failed = $db->getAffectedRows() === 1;
                $removeFile = true;
                Log::addLogger(['text_file' => 'com_csc.php'], Log::ERROR, ['com_csc']);
                Log::add($message, Log::ERROR, 'com_csc');
                return $failed ? 'failed' : 'completed';
            } finally {
                if ($removeFile) {
                    $this->removeFile($path);
                }
            }
        } finally {
            $db->setQuery('SELECT RELEASE_LOCK(' . $lock . ')')->loadResult();
        }
    }

    private function path(string $token): string
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $token)) {
            throw new \RuntimeException('Invalid CSC import file token.');
        }

        if ($this->directory === '' || !is_dir($this->directory)) {
            throw new \RuntimeException('The Joomla temporary directory is unavailable to the import worker.');
        }

        return rtrim($this->directory, '/\\') . '/csc-import-' . $token . '.bin';
    }

    private function removeFile(string $path): void
    {
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function update(array $values, string $where = '', bool $queued = false): void
    {
        $db = $this->db;
        $set = [];
        foreach ($values as $column => $value) {
            $set[] = $db->quoteName($column) . ' = ' . (is_int($value) ? $value : $db->quote($value));
        }
        $set[] = 'updated_at = UTC_TIMESTAMP()';
        if ($queued) {
            $set[] = 'queued_at = UTC_TIMESTAMP()';
        }
        $db->setQuery('UPDATE ' . self::TABLE . ' SET ' . implode(', ', $set) . ' WHERE id = 1' . $where)->execute();
    }
}
