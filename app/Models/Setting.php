<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $table = 'system_settings';
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['value' => 'array'];

    public static function all_(): array
    {
        return Cache::remember('settings.all', 300, fn () => static::query()->get()->mapWithKeys(fn ($s) => [$s->key => $s->value['v'] ?? null])->all());
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        try { return static::all_()[$key] ?? $default; } catch (\Throwable) { return $default; } // tolerate pre-migration state
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => ['v' => $value], 'updated_at' => now()]);
        Cache::forget('settings.all');
    }
}
