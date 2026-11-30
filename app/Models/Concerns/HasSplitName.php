<?php

namespace App\Models\Concerns;

/**
 * Name helpers for models that store last_name / first_name / middle_name.
 *
 *   $user->full_name    -> "Juan D. Dela Cruz"
 *   $user->formal_name  -> "Dela Cruz, Juan D."
 *   User::searchName('dela cruz, juan')->get();
 */
trait HasSplitName
{
    public function getFullNameAttribute(): string
    {
        $mi = $this->middle_name ? ' ' . mb_substr($this->middle_name, 0, 1) . '.' : '';
        return trim("{$this->first_name}{$mi} {$this->last_name}");
    }

    public function getFormalNameAttribute(): string
    {
        $mi = $this->middle_name ? ' ' . mb_substr($this->middle_name, 0, 1) . '.' : '';
        return trim("{$this->last_name}, {$this->first_name}{$mi}");
    }

    /** Every typed word must match the last, first or middle name. */
    public function scopeSearchName($query, ?string $term)
    {
        foreach (preg_split('/[\s,]+/', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY) as $w) {
            $query->where(function ($q) use ($w) {
                $q->where('last_name', 'like', "%{$w}%")
                  ->orWhere('first_name', 'like', "%{$w}%")
                  ->orWhere('middle_name', 'like', "%{$w}%");
            });
        }
        return $query;
    }
}