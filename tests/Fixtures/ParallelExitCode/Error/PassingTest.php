<?php declare(strict_types=1);

namespace Xentral\LaravelTesting\Tests\Fixtures\ParallelExitCode\Error;

use PHPUnit\Framework\TestCase;

final class PassingTest extends TestCase
{
    public function test_probe(): void
    {
        $this->assertTrue(true);
    }
}
