<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    public const HOME_POLL_INTERVAL_KEY = 'home_poll_interval_seconds';

    public const HOME_POLL_INTERVALS = [
        0 => 'Desactivado',
        60 => 'Cada minuto',
        120 => 'Cada 2 minutos',
        300 => 'Cada 5 minutos',
        600 => 'Cada 10 minutos',
    ];

    protected $fillable = ['key', 'value'];

    public static function homePollInterval(): int
    {
        $interval = (int) static::getValue(self::HOME_POLL_INTERVAL_KEY, '60');

        return array_key_exists($interval, self::HOME_POLL_INTERVALS) ? $interval : 60;
    }

    public static function getValue(string $key, string $default): string
    {
        return (string) Cache::rememberForever(
            'site-setting:'.$key,
            fn () => static::query()->where('key', $key)->value('value') ?? $default,
        );
    }

    public static function setValue(string $key, string $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );

        Cache::forever('site-setting:'.$key, $value);
    }
}
