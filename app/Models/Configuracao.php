<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Configuração guardada no banco (chave → valor em JSON). */
class Configuracao extends Model
{
    /** O banco continua com os nomes em inglês. */
    protected $table = 'settings';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    /** @var array<string, mixed>|null */
    private static ?array $cache = null;

    /** @return array<string, mixed> */
    public static function values(): array
    {
        if (self::$cache === null) {
            try {
                self::$cache = Schema::hasTable('settings')
                    ? static::query()->pluck('value', 'key')->map(fn ($v) => json_decode((string) $v, true))->all()
                    : [];
            } catch (Throwable) {
                self::$cache = [];
            }
        }

        return self::$cache;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::values()[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE)]);
        self::$cache = null;
    }

    public static function forget(string $key): void
    {
        static::query()->whereKey($key)->delete();
        self::$cache = null;
    }

    public static function flushCache(): void
    {
        self::$cache = null;
    }
}
