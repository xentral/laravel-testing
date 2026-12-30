<?php declare(strict_types=1);

namespace Xentral\LaravelTesting\Tests\Fixtures\SlimCoverage\src;

final class Calculator
{
    public function add(int $a, int $b): int
    {
        return $a + $b;
    }

    public function neverTested(): int
    {
        return 0;
    }
}
