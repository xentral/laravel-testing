<?php declare(strict_types=1);

use Symfony\Component\Process\Process;

/*
 * Runs pest --parallel on fixture suites whose phpunit.xml loads XentralQaseExtension. Pest bootstraps
 * extensions in its parent process after the event facade is sealed, so an extension that still registers
 * subscribers there turns a green run into exit code 1.
 */
it('exits under pest --parallel as PHPUnit would', function (string $suite, int $expectedExitCode) {
    $root = dirname(__DIR__, 3);
    $fixtures = 'tests/Fixtures/ParallelExitCode';

    $process = new Process(
        [PHP_BINARY, 'vendor/bin/pest', '--parallel', '--processes=2', '--configuration='.$fixtures.'/phpunit.xml', $fixtures.'/'.$suite],
        $root,
        // A parallel outer run leaks its worker variables, which would make the inner run act as a worker.
        [
            'QASE_MODE' => 'off',
            'QASE_FALLBACK' => 'off',
            'PARATEST' => false,
            'TEST_TOKEN' => false,
            'UNIQUE_TEST_TOKEN' => false,
            'LARAVEL_PARALLEL_TESTING' => false,
            'PEST_PARALLEL' => false,
        ],
        null,
        120,
    );
    $process->run();

    expect($process->getExitCode())->toBe($expectedExitCode, $process->getOutput().$process->getErrorOutput());
})->with([
    'every test passes' => ['Pass', 0],
    'a test fails' => ['Fail', 1],
    'a test errors' => ['Error', 2],
]);
