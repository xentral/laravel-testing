<?php declare(strict_types=1);

namespace Xentral\LaravelTesting\Tests\Fixtures\ParallelExitCode\Error;

use PHPUnit\Framework\TestCase;

final class ThrowingTest extends TestCase
{
    public function test_probe(): void
    {
        throw new \RuntimeException('probe');
    }
}
