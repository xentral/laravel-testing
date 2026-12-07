<?php
declare(strict_types=1);

namespace Xentral\LaravelTesting\Qase;

use PHPUnit\Event\Subscriber;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;
use Qase\PhpCommons\Config\ConfigLoader;
use Qase\PhpCommons\Loggers\Logger;
use Qase\PhpCommons\Models\Config\Mode;
use Qase\PhpCommons\Reporters\ReporterFactory;
use Qase\PHPUnitReporter\Attributes\AttributeParser;
use Qase\PHPUnitReporter\Attributes\AttributeReader;
use Qase\PHPUnitReporter\Events;

class XentralQaseExtension implements Extension
{
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        // Pest's parallel runner bootstraps extensions in its parent process after the event facade is sealed.
        // Registering then throws, PHPUnit records a runner warning, and that fails the run although every test
        // passed. With reporting off the subscribers would report nothing, so they are not registered at all.
        if (! self::reportingIsEnabled()) {
            return;
        }

        $logger = new Logger;
        $coreReporter = ReporterFactory::create('phpunit/phpunit', 'qase/phpunit-reporter');
        $attributeReader = new AttributeReader;
        $attributeParser = new AttributeParser($logger, $attributeReader);

        $reporter = CustomQaseReporter::getInstance($attributeParser, $coreReporter);

        $facade->registerSubscribers(...self::subscribers($reporter));
    }

    /**
     * @return list<Subscriber>
     */
    private static function subscribers(CustomQaseReporter $reporter): array
    {
        return [
            new Events\TestConsideredRiskySubscriber($reporter),
            new Events\TestPreparedSubscriber($reporter),
            new Events\TestFinishedSubscriber($reporter),
            new Events\TestFailedSubscriber($reporter),
            new Events\TestErroredSubscriber($reporter),
            new Events\TestMarkedIncompleteSubscriber($reporter),
            new Events\TestSkippedSubscriber($reporter),
            new Events\TestWarningTriggeredSubscriber($reporter),
            new Events\TestPassedSubscriber($reporter),
            new Events\TestRunnerFinishedSubscriber($reporter),
            new Events\TestRunnerStartedSubscriber($reporter),
        ];
    }

    private static function reportingIsEnabled(): bool
    {
        $config = (new ConfigLoader)->getConfig();

        return $config->getMode() !== Mode::OFF || $config->getFallback() !== Mode::OFF;
    }
}
