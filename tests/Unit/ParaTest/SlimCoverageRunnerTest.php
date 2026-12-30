<?php declare(strict_types=1);

use Symfony\Component\Process\Process;
use Xentral\LaravelTesting\ParaTest\SlimCoverageRunner;

function runParatest(string $report, array $env = []): Process
{
    $fixtures = 'tests/Fixtures/SlimCoverage';
    $process = new Process(
        [
            PHP_BINARY,
            $fixtures.'/paratest.php',
            '--runner='.SlimCoverageRunner::class,
            '--processes=2',
            '--configuration='.$fixtures.'/phpunit.xml',
            // PCOV only looks at src/ by default.
            "--passthru-php='-d' 'pcov.directory=.'",
            '--coverage-php='.$report,
        ],
        dirname(__DIR__, 3),
        // A parallel outer run leaks its worker variables, which would make the inner run act as a worker.
        [
            'XDEBUG_MODE' => 'coverage',
            'PARATEST' => false,
            'TEST_TOKEN' => false,
            'UNIQUE_TEST_TOKEN' => false,
            'LARAVEL_PARALLEL_TESTING' => false,
            'PEST_PARALLEL' => false,
            ...$env,
        ],
        null,
        120,
    );
    $process->run();

    return $process;
}

beforeEach(function () {
    $this->report = tempnam(sys_get_temp_dir(), 'slim-coverage-');
});

afterEach(fn () => unlink($this->report));

it('shortens the merged coverage of a parallel run', function () {
    $process = runParatest($this->report, ['COVERAGE_TESTS_FOR' => 'tests/Fixtures/SlimCoverage/src/Calculator.php']);
    expect($process->getExitCode())->toBe(0, $process->getOutput().$process->getErrorOutput());

    $testsPerFile = [];
    foreach ((include $this->report)->getData(true)->lineCoverage() as $file => $lines) {
        $testsPerFile[basename($file)] = max(array_map(static fn (?array $tests): int => count($tests ?? []), $lines));
    }

    expect($testsPerFile)->toBe(['Calculator.php' => 2, 'Greeter.php' => 1]);
})->skip(fn () => ! extension_loaded('xdebug') && ! extension_loaded('pcov'), 'needs a coverage driver');

it('fails before the first test when it cannot replace the merge', function () {
    $process = runParatest($this->report, ['LOAD_PARATEST_MERGER_FIRST' => '1']);

    expect($process->getExitCode())->not->toBe(0)
        ->and($process->getOutput().$process->getErrorOutput())->toContain('has to be created before ParaTest loads')
        ->not->toContain('OK (');
});
