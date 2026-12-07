<?php declare(strict_types=1);

namespace Xentral\LaravelTesting\Tests\Fixtures\ParallelExitCode\Fail;

use PHPUnit\Framework\TestCase;

final class FailingTest extends TestCase
{
    public function test_probe(): void
    {
        $this->assertSame(1, 2);
    }
}
