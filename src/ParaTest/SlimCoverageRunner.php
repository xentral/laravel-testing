<?php declare(strict_types=1);

namespace Xentral\LaravelTesting\ParaTest;

use Illuminate\Testing\ParallelRunner;
use ParaTest\Coverage\CoverageMerger;
use ParaTest\Options;
use ParaTest\WrapperRunner\WrapperRunner;
use ReflectionClass;
use RuntimeException;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Laravel's parallel runner with a coverage merge that needs less memory:
 *
 *   COVERAGE_TESTS_FOR="app/Foo.php" vendor/bin/paratest --runner='\Xentral\LaravelTesting\ParaTest\SlimCoverageRunner'
 *
 * ParaTest has no extension point for the merge, so SlimCoverageMerger takes the name of its internal class.
 */
final class SlimCoverageRunner extends ParallelRunner
{
    /** @param Options $options Laravel's docblock also names a class that only older ParaTest versions have */
    public function __construct(Options $options, OutputInterface $output)
    {
        self::replaceCoverageMerger();

        parent::__construct($options, $output);
    }

    private static function replaceCoverageMerger(): void
    {
        if (class_exists(CoverageMerger::class, false)) {
            if ((new ReflectionClass(CoverageMerger::class))->getName() === SlimCoverageMerger::class) {
                return;
            }

            throw new RuntimeException('SlimCoverageRunner has to be created before ParaTest loads '.CoverageMerger::class.'.');
        }

        // Checked before the first test: a renamed class or method would otherwise only show after the whole run, or
        // not at all, as the old memory use.
        $source = (string) file_get_contents((string) (new ReflectionClass(WrapperRunner::class))->getFileName());
        foreach (['new CoverageMerger($coverageManager->codeCoverage())', '->addCoverageFromFile($coverageFile)'] as $call) {
            if (! str_contains($source, $call)) {
                throw new RuntimeException(sprintf(
                    'This version of ParaTest no longer merges coverage with "%s". Adapt %s to it, or use \%s until then.',
                    $call,
                    SlimCoverageMerger::class,
                    ParallelRunner::class,
                ));
            }
        }

        class_alias(SlimCoverageMerger::class, CoverageMerger::class);
    }
}
