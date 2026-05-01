<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class OfficeSetting extends Model
{
    protected $fillable = ['key', 'value', 'label', 'type', 'description'];

    // ── Hardcoded fallbacks (used when table doesn't exist yet) ─────────────
    private static array $fallbacks = [
        'office_start_time'          => '17:00',
        'late_threshold_time'        => '17:30',
        'checkin_cutoff_time'        => '18:00',
        'next_day_window_end'        => '02:00',
        'checkout_feedback_required' => '0',
    ];

    // ── Safe table-existence check (cached so it only runs once per request) ─
    private static ?bool $tableExists = null;

    public static function tableExists(): bool
    {
        if (static::$tableExists === null) {
            try {
                static::$tableExists = Schema::hasTable('office_settings');
            } catch (\Throwable $e) {
                static::$tableExists = false;
            }
        }
        return static::$tableExists;
    }

    /**
     * Get a setting value by key.
     * Falls back gracefully if the table doesn't exist yet.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        // If table doesn't exist yet, return hardcoded fallback
        if (!static::tableExists()) {
            return static::$fallbacks[$key] ?? $default;
        }

        try {
            $settings = Cache::remember('office_settings', 3600, function () {
                return static::all()->keyBy('key');
            });

            $row = $settings->get($key);
            if (!$row) {
                return static::$fallbacks[$key] ?? $default;
            }

            return match ($row->type) {
                'boolean' => (bool) $row->value,
                'number'  => (int)  $row->value,
                default   => $row->value,
            };
        } catch (\Throwable $e) {
            // Any DB error → return fallback silently
            return static::$fallbacks[$key] ?? $default;
        }
    }

    /**
     * Save a setting and bust the cache.
     */
    public static function set(string $key, mixed $value): void
    {
        if (!static::tableExists()) return;
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('office_settings');
    }

    /**
     * Save many settings at once.
     */
    public static function setMany(array $data): void
    {
        if (!static::tableExists()) return;
        foreach ($data as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('office_settings');
        // Reset the table-existence cache so next call re-checks
        static::$tableExists = null;
    }

    /**
     * Returns a Carbon for today at the configured time string (e.g. "17:30").
     */
    public static function todayAt(string $key, string $fallback = '00:00'): Carbon
    {
        $time     = static::get($key, $fallback);
        $parts    = explode(':', $time);
        $h        = (int) ($parts[0] ?? 0);
        $m        = (int) ($parts[1] ?? 0);
        return now()->copy()->setHour($h)->setMinute($m)->setSecond(0);
    }

    /**
     * Return all settings as key => value array (safe).
     */
    public static function allAsArray(): array
    {
        if (!static::tableExists()) return static::$fallbacks;
        try {
            return static::all()->pluck('value', 'key')->toArray();
        } catch (\Throwable $e) {
            return static::$fallbacks;
        }
    }
}
