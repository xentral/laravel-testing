<?php declare(strict_types=1);

namespace Xentral\LaravelTesting\Tests\Fixtures\SlimCoverage\tests;

use PHPUnit\Framework\TestCase;
use Xentral\LaravelTesting\Tests\Fixtures\SlimCoverage\src\Calculator;
use Xentral\LaravelTesting\Tests\Fixtures\SlimCoverage\src\Greeter;

final class SecondTest extends TestCase
{
    public function test_add(): void
    {
        self::assertSame(3, (new Calculator)->add(1, 2));
    }

    public function test_greet(): void
    {
        self::assertSame('Hello Ada', (new Greeter)->greet('Ada'));
    }
}
