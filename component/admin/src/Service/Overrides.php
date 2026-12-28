<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') || die;

final class Overrides
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** @return array<string, string|null> Explicit local values, including an explicit null. */
    public function values(string $kind, int|array $id): array
    {
        $db = $this->db;
        $key = implode(':', Datasets::identifier($kind, $id));
        $query = $db->getQuery(true)->select($db->quoteName(['field', 'value']))
            ->from($db->quoteName('#__csc_overrides'))
            ->where($db->quoteName('dataset') . ' = :dataset')
            ->where($db->quoteName('record_key') . ' = :record')
            ->bind(':dataset', $kind)->bind(':record', $key);

        return $db->setQuery($query)->loadAssocList('field', 'value');
    }

    /**
     * Add the indexed override join for a field on an entity with a scalar ID.
     *
     * The CASE distinguishes an explicit empty local value from a missing override.
     */
    public static function column(DatabaseInterface $db, $query, string $kind, string $alias, string $field): string
    {
        $local = $alias . '_' . $field . '_local';
        $query->leftJoin(
            $db->quoteName('#__csc_overrides', $local) . ' ON '
            . $db->quoteName($local . '.dataset') . ' = ' . $db->quote($kind)
            . ' AND ' . $db->quoteName($local . '.field') . ' = ' . $db->quote($field)
            . ' AND ' . $db->quoteName($local . '.record_key') . ' = CAST(' . $db->quoteName($alias . '.id') . ' AS CHAR CHARACTER SET ascii)'
        );

        $value = $db->quoteName($local . '.value');
        if ($field === 'state') {
            return 'COALESCE(CAST(' . $value . ' AS UNSIGNED), 1)';
        }

        return 'CASE WHEN ' . $db->quoteName($local . '.record_key') . ' IS NULL THEN '
            . $db->quoteName($alias . '.' . $field) . ' ELSE ' . $value . ' END';
    }

    /**
     * Apply editable fields to the local layer and leave the source record intact.
     *
     * @param array<string,mixed> $values Fields submitted by the validated Joomla form.
     * @param list<string> $reset Fields explicitly selected for return to the source value.
     */
    public function save(string $kind, int|array $id, array $values, array $reset, int $userId, bool $edit, bool $publish): void
    {
        $db = $this->db;
        $identity = Datasets::identifier($kind, $id);
        $key = implode(':', $identity);
        $allowed = $edit ? Datasets::EDITABLE[$kind] : [];
        if ($publish && isset(Datasets::ITEM[$kind])) {
            $allowed[] = 'state';
        }

        $db->transactionStart();
        try {
            $query = $db->getQuery(true)->select('*')->from($db->quoteName(Datasets::table($kind)));
            foreach ($identity as $field => $value) {
                $query->where($db->quoteName($field) . ' = ' . $value);
            }
            $source = $db->setQuery((string) $query . ' FOR UPDATE')->loadAssoc();
            if (!$source) {
                throw new \InvalidArgumentException('The CSC record no longer exists.');
            }
            $source['state'] = 1;
            $existing = $this->values($kind, $id);

            foreach ($allowed as $field) {
                if (in_array($field, $reset, true)) {
                    $this->delete($kind, $key, $field);
                    continue;
                }
                if (!array_key_exists($field, $values)) {
                    continue;
                }

                $type = $field === 'state' ? 'flag' : Datasets::FIELDS[$kind][$field];
                $local = SourceValue::normalize($values[$field], $type, $kind, $key, $field);
                $upstream = SourceValue::normalize($source[$field], $type, $kind, $key, $field);
                if (($field === 'name' || $field === 'state') && $local === null) {
                    throw new \InvalidArgumentException('A required CSC field is empty.');
                }

                if (array_key_exists($field, $existing) && $local === $existing[$field]) {
                    continue;
                }
                if ($local === $upstream) {
                    $this->delete($kind, $key, $field);
                    continue;
                }

                $arguments = [$db->quote($kind), $db->quote($key), $db->quote($field), $local === null ? 'NULL' : $db->quote($local), $userId];
                $db->setQuery('INSERT INTO ' . $db->quoteName('#__csc_overrides')
                    . ' (dataset, record_key, field, value, modified_by, modified_at) VALUES ('
                    . implode(', ', $arguments) . ', UTC_TIMESTAMP())'
                    . ' ON DUPLICATE KEY UPDATE value = VALUES(value), modified_by = VALUES(modified_by), modified_at = VALUES(modified_at)')->execute();
            }

            $db->transactionCommit();
        } catch (\Throwable $error) {
            $db->transactionRollback();
            throw $error;
        }
    }

    /**
     * Change the local publication of selected records in one transaction.
     *
     * Publication is enabled by default. Publishing removes the state override,
     * and geographic parents still determine visibility in site lookups.
     *
     * @param string $kind Catalogue dataset.
     * @param array $ids Record identifiers submitted by the list form.
     * @param bool $published The new local publication state.
     * @param int $userId Administrator making the change.
     * @return int Number of selected records that exist in the source catalogue.
     * @throws \Throwable If the database cannot apply the changes.
     */
    public function setPublication(string $kind, array $ids, bool $published, int $userId): int
    {
        $ids = array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0));
        if (!$ids) {
            return 0;
        }

        $db = $this->db;
        $table = $db->quoteName('#__csc_overrides');
        $source = $db->quoteName(Datasets::table($kind));
        $db->transactionStart();
        try {
            // Lock the source records in ID order, as edits also lock the source before writing overrides.
            $keys = $db->setQuery('SELECT id FROM ' . $source . ' WHERE id IN (' . implode(', ', $ids)
                . ') ORDER BY id FOR UPDATE')->loadColumn();

            if ($keys && $published) {
                $query = $db->getQuery(true)->delete($table)
                    ->where($db->quoteName('dataset') . ' = :dataset')
                    ->where($db->quoteName('field') . ' = ' . $db->quote('state'))
                    ->whereIn($db->quoteName('record_key'), array_map('strval', $keys), ParameterType::STRING)
                    ->bind(':dataset', $kind);
                $db->setQuery($query)->execute();
            } elseif ($keys) {
                $dataset = $db->quote($kind);
                $rows = [];
                foreach ($keys as $key) {
                    $rows[] = '(' . $dataset . ', ' . $db->quote((string) $key) . ", 'state', '0', " . $userId . ', UTC_TIMESTAMP())';
                }

                // Repeated unpublish actions preserve the existing attribution and timestamp.
                $db->setQuery('INSERT INTO ' . $table
                    . ' (dataset, record_key, field, value, modified_by, modified_at) VALUES ' . implode(', ', $rows)
                    . " ON DUPLICATE KEY UPDATE modified_by = IF(value = '0', modified_by, VALUES(modified_by)),"
                    . " modified_at = IF(value = '0', modified_at, VALUES(modified_at)), value = '0'")->execute();
            }

            $db->transactionCommit();
            return count($keys);
        } catch (\Throwable $error) {
            $db->transactionRollback();
            throw $error;
        }
    }

    /** Check whether a field belongs to the local-edit layer. */
    public static function supports(string $kind, string $field): bool
    {
        return isset(Datasets::ITEM[$kind])
            && ($field === 'state' || in_array($field, Datasets::EDITABLE[$kind], true));
    }

    /** Remove one local value so the reference value is used again. */
    public function restore(string $kind, int $id, string $field): void
    {
        if (!self::supports($kind, $field)) {
            throw new \InvalidArgumentException('Invalid CSC override field.');
        }

        $key = implode(':', Datasets::identifier($kind, $id));
        $this->delete($kind, $key, $field);
    }

    private function delete(string $kind, string $key, string $field): void
    {
        $db = $this->db;
        $query = $db->getQuery(true)->delete($db->quoteName('#__csc_overrides'))
            ->where($db->quoteName('dataset') . ' = :dataset')
            ->where($db->quoteName('record_key') . ' = :record')
            ->where($db->quoteName('field') . ' = :field')
            ->bind(':dataset', $kind)->bind(':record', $key)->bind(':field', $field);
        $db->setQuery($query)->execute();
    }
}
