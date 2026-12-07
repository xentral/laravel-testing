<?php declare(strict_types=1);

namespace Xentral\LaravelTesting\Tests\Fixtures\ParallelExitCode\Pass;

use PHPUnit\Framework\TestCase;

final class SecondTest extends TestCase
{
    public function test_probe(): void
    {
        $this->assertTrue(true);
    }
}
