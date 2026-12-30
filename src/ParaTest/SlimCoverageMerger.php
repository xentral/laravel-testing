<?php declare(strict_types=1);

namespace Xentral\LaravelTesting\ParaTest;

use SebastianBergmann\CodeCoverage\CodeCoverage;
use SplFileInfo;

/**
 * Stands in for ParaTest's CoverageMerger, see SlimCoverageRunner.
 *
 * A worker's coverage file lists, for every covered line, every test that ran it. Unserialized, each of those test ids
 * is a string of its own, so merging the workers of a large suite takes many times the memory the workers needed.
 * Reports such as Clover only ask whether a line is covered, so one test per line is enough for them. The files named
 * in COVERAGE_TESTS_FOR keep their complete lists, for tools that need to know which tests cover a line.
 */
final class SlimCoverageMerger
{
    public const ENV = 'COVERAGE_TESTS_FOR';

    /** @var array<string, true>|null absolute paths that keep every test, null to shorten nothing */
    private readonly ?array $completeFiles;

    /** @var array<string, string> one shared string per test id */
    private array $testIds = [];

    public function __construct(private readonly CodeCoverage $coverage)
    {
        $files = getenv(self::ENV);
        $this->completeFiles = $files === false ? null : self::absolutePaths($files);
    }

    public function addCoverageFromFile(SplFileInfo $coverageFile): void
    {
        if (! $coverageFile->isFile() || $coverageFile->getSize() === 0) {
            return;
        }

        $coverage = include $coverageFile->getPathname();
        assert($coverage instanceof CodeCoverage);

        if ($this->completeFiles !== null) {
            $this->shorten($coverage, $this->completeFiles);
        }

        $this->coverage->merge($coverage);
    }

    /** @param array<string, true> $completeFiles */
    private function shorten(CodeCoverage $coverage, array $completeFiles): void
    {
        $merged = $this->coverage->getData(true)->lineCoverage();
        $data = $coverage->getData(true);
        $files = $data->lineCoverage();
        // Without this the loop would write to a copy of the whole array.
        $data->setLineCoverage([]);

        foreach ($files as $file => &$lines) {
            $complete = isset($completeFiles[$file]);
            foreach ($lines as $line => &$tests) {
                if ($tests === null || $tests === []) {
                    continue;
                }
                if (! $complete) {
                    // Another worker already covers the line: an empty list keeps the merge from adding a second test.
                    $tests = empty($merged[$file][$line]) ? [reset($tests)] : [];
                }
                foreach ($tests as &$test) {
                    $test = $this->testIds[$test] ??= $test;
                }
                unset($test);
            }
            unset($tests);
        }
        unset($lines);

        $data->setLineCoverage($files);
    }

    /** @return array<string, true> */
    private static function absolutePaths(string $files): array
    {
        $paths = [];
        foreach (preg_split('/\R/', $files, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $file) {
            $path = realpath(trim($file));
            if ($path !== false) {
                $paths[$path] = true;
            }
        }

        return $paths;
    }
}
