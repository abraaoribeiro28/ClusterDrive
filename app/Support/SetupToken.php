<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SetupToken
{
    private const PATH = 'setup-token';

    public static function issue(): string
    {
        $token = Str::random(32);

        Storage::disk('local')->put(self::PATH, $token);

        return $token;
    }

    public static function current(): ?string
    {
        return Storage::disk('local')->get(self::PATH);
    }

    public static function currentOrIssue(): string
    {
        return self::current() ?? self::issue();
    }

    public static function matches(?string $token): bool
    {
        $current = self::current();

        return $current !== null
            && $token !== null
            && hash_equals($current, $token);
    }

    public static function clear(): void
    {
        Storage::disk('local')->delete(self::PATH);
    }
}
