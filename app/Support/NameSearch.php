<?php

namespace App\Support;

// "Starts with" name search used across the system.
// Typing "bro" finds Brownie, Brown, Bronson... and "cru" finds "Dela Cruz",
// because every typed word only has to match the START of some word in a name.
class NameSearch
{
    public static function words(?string $term): array
    {
        return preg_split('/[\s,]+/', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    // Makes % and _ typed by the user harmless inside a LIKE pattern.
    public static function escape(string $word): string
    {
        return addcslashes($word, '%_\\');
    }

    // Adds: the column starts with the word, OR a later word in the column starts with it.
    public static function orWordStart($query, array $columns, string $escapedWord): void
    {
        foreach ($columns as $column) {
            $query->orWhere($column, 'like', $escapedWord . '%')
                  ->orWhere($column, 'like', '% ' . $escapedWord . '%');
        }
    }

    // Every typed word must match the start of a word in at least one column.
    public static function apply($query, array $columns, ?string $term)
    {
        foreach (self::words($term) as $word) {
            $escaped = self::escape($word);
            $query->where(fn ($q) => self::orWordStart($q, $columns, $escaped));
        }

        return $query;
    }
}