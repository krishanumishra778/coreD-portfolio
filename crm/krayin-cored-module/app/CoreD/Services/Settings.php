<?php

namespace App\CoreD\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Small key/value store for settings that staff edit in CRM > Security (alert recipients and channels).
 * Secrets never live here: API keys and the Turnstile secret stay in the server .env.
 * A missing table (migration not run yet) or a missing row falls back to the .env / config value.
 */
class Settings
{
    private static ?array $cache = null;

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, ?string $value, ?int $userId = null): void
    {
        DB::table('cored_settings')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_by' => $userId, 'updated_at' => now(), 'created_at' => now()]);
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    /** Alert e-mail recipients: staff setting first, else CORED_NOTIFY_TO. */
    public static function notifyTo(): array
    {
        $raw = self::get('alerts.notify_to');
        $raw = $raw === null ? (string) config('cored.notify_to') : (string) $raw;

        return self::emails($raw);
    }

    public static function channelOn(string $channel): bool
    {
        $v = self::get('alerts.'.$channel);

        return $v === null ? (bool) config('cored.alerts.'.$channel) : $v === '1';
    }

    /** @return string[] valid, de-duplicated, lower-cased addresses (max 5) */
    public static function emails(string $raw): array
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', $raw) ?: [] as $e) {
            $e = strtolower(trim($e));
            if ($e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL) && ! in_array($e, $out, true)) {
                $out[] = $e;
            }
        }

        return array_slice($out, 0, 5);
    }

    private static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        try {
            self::$cache = Schema::hasTable('cored_settings') ? DB::table('cored_settings')->pluck('value', 'key')->all() : [];
        } catch (\Throwable $e) {
            self::$cache = [];
        }

        return self::$cache;
    }
}
