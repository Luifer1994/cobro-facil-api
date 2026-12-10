<?php

namespace App\Support\Cache;

use Illuminate\Support\Facades\Cache;

/**
 * Caché con tags. Redis es el store que los soporta de verdad; file/database no.
 * Hasta que un módulo lo necesite, no hay claves.
 */
class TaggedCache
{
    public static function remember(string $tag, string $key, int $ttl, callable $callback): mixed
    {
        return Cache::tags([$tag])->remember($key, $ttl, $callback);
    }

    public static function flush(string $tag): void
    {
        Cache::tags([$tag])->flush();
    }
}
