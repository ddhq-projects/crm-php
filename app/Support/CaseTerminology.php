<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The only source of the user-facing names for cases.
 *
 * Administrators rename the record type on the Settings page; the class,
 * the `cases` table, the `cases` relationship, the `/cases` route and the
 * `case.*` events keep their technical names on purpose.
 */
final class CaseTerminology
{
    public const SINGULAR_KEY = 'case_label_singular';

    public const PLURAL_KEY = 'case_label_plural';

    public const DEFAULT_SINGULAR = 'Case';

    public const DEFAULT_PLURAL = 'Cases';

    public static function singular(): string
    {
        return self::resolve(self::SINGULAR_KEY, self::DEFAULT_SINGULAR);
    }

    public static function plural(): string
    {
        return self::resolve(self::PLURAL_KEY, self::DEFAULT_PLURAL);
    }

    /**
     * Lowercase forms for sentences such as "Recent cases" or "open cases".
     */
    public static function lowerSingular(): string
    {
        return mb_strtolower(self::singular());
    }

    public static function lowerPlural(): string
    {
        return mb_strtolower(self::plural());
    }

    private static function resolve(string $key, string $default): string
    {
        $value = trim((string) Settings::get($key, $default));

        return $value === '' ? $default : $value;
    }
}
