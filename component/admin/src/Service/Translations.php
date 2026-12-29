<?php

declare(strict_types=1);

namespace Gptforjoomla\Component\Csc\Administrator\Service;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') || die;

final class Translations
{
    /**
     * Convert the stored language-to-name map to rows for Joomla's repeatable subform.
     *
     * @param string $stored JSON from the effective source or local record.
     * @return list<array{language: string, name: string}> Editable translations.
     */
    public static function rows(string $stored): array
    {
        $rows = [];
        foreach (self::editableNames(self::decode($stored)) as $language => $name) {
            $rows[] = ['language' => (string) $language, 'name' => $name];
        }

        return $rows;
    }

    /**
     * Apply editable translations, ignoring blank rows and preserving other imported values.
     *
     * @param array $rows Language and name rows from the validated edit form.
     * @param string|null $stored Current JSON from the effective source or local record.
     * @return string|object|null JSON-compatible value for the local override.
     * @throws \InvalidArgumentException If a row is incomplete or repeats a language.
     */
    public static function applyRows(array $rows, ?string $stored): string|object|null
    {
        $names = [];
        foreach ($rows as $row) {
            $language = $row['language'] ?? '';
            $name = $row['name'] ?? '';
            if (is_string($language) && trim($language) === '' && is_string($name) && trim($name) === '') {
                continue;
            }

            if (!is_string($language) || !is_string($name) || trim($language) === '' || trim($name) === '') {
                throw new \InvalidArgumentException(Text::_('COM_CSC_TRANSLATIONS_INVALID_ROW'));
            }
            $language = trim($language);
            if (array_key_exists($language, $names)) {
                throw new \InvalidArgumentException(Text::_('COM_CSC_TRANSLATIONS_DUPLICATE_LANGUAGE'));
            }
            $names[$language] = $name;
        }

        $saved = self::decode($stored ?? '');
        $editable = self::editableNames($saved);
        if ($names === $editable) {
            return $stored;
        }

        // A form save can change the displayed translations without dropping other imported JSON values.
        $names += array_diff_key($saved, $editable);

        return $names === [] ? null : (object) $names;
    }

    private static function decode(string $stored): array
    {
        $value = json_decode($stored, false, 32, JSON_BIGINT_AS_STRING);

        return is_object($value) || is_array($value) ? (array) $value : [];
    }

    private static function editableNames(array $values): array
    {
        return array_filter(
            $values,
            static fn ($value, $language): bool => is_string($value) && trim($value) !== '' && trim((string) $language) !== '',
            ARRAY_FILTER_USE_BOTH
        );
    }
}
