<?php declare(strict_types=1);

namespace Xentral\LaravelTesting\Tests\Fixtures\SlimCoverage\src;

final class Greeter
{
    public function greet(string $name): string
    {
        return 'Hello '.$name;
    }

    public function neverTested(): int
    {
        return 0;
    }
}
