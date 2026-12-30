<?php declare(strict_types=1);

// vendor/bin/paratest for a package: Laravel's runner needs an application, and there is no bootstrap/app.php here.
require dirname(__DIR__, 3).'/vendor/autoload.php';

use Illuminate\Testing\ParallelRunner;
use Orchestra\Testbench\Foundation\Application;
use ParaTest\Coverage\CoverageMerger;
use ParaTest\ParaTestCommand;

ParallelRunner::resolveApplicationUsing(static fn () => Application::create());

if (getenv('LOAD_PARATEST_MERGER_FIRST') !== false) {
    class_exists(CoverageMerger::class);
}

ParaTestCommand::applicationFactory((string) getcwd())->run();
