<?php declare(strict_types=1);

use ParaTest\Coverage\CoverageMerger;
use SebastianBergmann\CodeCoverage\CodeCoverage;
use SebastianBergmann\CodeCoverage\Data\RawCodeCoverageData;
use SebastianBergmann\CodeCoverage\Driver\Driver;
use SebastianBergmann\CodeCoverage\Filter;
use SebastianBergmann\CodeCoverage\Report\PHP;
use Xentral\LaravelTesting\ParaTest\SlimCoverageMerger;

const CALCULATOR = 'tests/Fixtures/SlimCoverage/src/Calculator.php';
const GREETER = 'tests/Fixtures/SlimCoverage/src/Greeter.php';

function emptyCoverage(): CodeCoverage
{
    $driver = new class extends Driver
    {
        public function start(): void {}

        public function stop(): RawCodeCoverageData
        {
            return RawCodeCoverageData::fromXdebugWithoutPathCoverage([]);
        }

        public function nameAndVersion(): string
        {
            return 'none';
        }
    };

    return new CodeCoverage($driver, new Filter);
}

/** Two workers: both cover line 9 with two tests each, only the second one covers line 14. Line 13 is dead code. */
function mergedLines(string $mergerClass): array
{
    $merged = emptyCoverage();
    $merger = new $mergerClass($merged);

    foreach ([1 => [], 2 => ['w2::c']] as $worker => $line14) {
        $lines = [9 => ["w$worker::a", "w$worker::b"], 13 => null, 14 => $line14, 20 => []];
        $coverage = emptyCoverage();
        $data = $coverage->getData(true);
        $data->setLineCoverage([realpath(CALCULATOR) => $lines, realpath(GREETER) => $lines]);
        $coverage->setData($data);

        $path = tempnam(sys_get_temp_dir(), 'slim-coverage-');
        (new PHP)->process($coverage, $path);
        $merger->addCoverageFromFile(new SplFileInfo($path));
        unlink($path);
    }

    return array_map(
        static fn (array $lines): array => array_map(static fn (?array $tests): ?array => $tests === null ? null : array_values($tests), $lines),
        $merged->getData(true)->lineCoverage(),
    );
}

afterEach(fn () => putenv(SlimCoverageMerger::ENV));

it('merges like ParaTest while no files are named', function () {
    putenv(SlimCoverageMerger::ENV);

    expect(mergedLines(SlimCoverageMerger::class))->toBe(mergedLines(CoverageMerger::class));
});

it('keeps one test per covered line', function () {
    putenv(SlimCoverageMerger::ENV.'=');

    $expected = [9 => ['w1::a'], 13 => null, 14 => ['w2::c'], 20 => []];

    expect(mergedLines(SlimCoverageMerger::class))->toBe([realpath(CALCULATOR) => $expected, realpath(GREETER) => $expected]);
});

it('keeps every test for the named files', function () {
    putenv(SlimCoverageMerger::ENV.'='.CALCULATOR."\napp/Deleted.php\n");

    $lines = mergedLines(SlimCoverageMerger::class);

    expect($lines[realpath(CALCULATOR)])->toBe(mergedLines(CoverageMerger::class)[realpath(CALCULATOR)])
        ->and($lines[realpath(GREETER)][9])->toBe(['w1::a']);
});

it('skips the file of a worker that ran no test', function () {
    $merged = emptyCoverage();
    $path = tempnam(sys_get_temp_dir(), 'slim-coverage-');
    (new SlimCoverageMerger($merged))->addCoverageFromFile(new SplFileInfo($path));
    unlink($path);
    (new SlimCoverageMerger($merged))->addCoverageFromFile(new SplFileInfo($path));

    expect($merged->getData(true)->lineCoverage())->toBe([]);
});
