<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class PublicCatalogCache
{
    private const VERSION_KEY = 'public_catalog_version';

    public static function version(): string
    {
        return (string) Cache::rememberForever(self::VERSION_KEY, static fn (): string => '1');
    }

    public static function bump(): void
    {
        Cache::forever(self::VERSION_KEY, Str::uuid()->toString());
    }

    public static function key(string $namespace, array $params = []): string
    {
        ksort($params);
        $hash = md5(json_encode($params) ?: '');

        return 'public_catalog:v'.self::version().":{$namespace}:{$hash}";
    }
}
