<?php declare(strict_types=1);

use PHPUnit\Event\EventFacadeIsSealedException;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Registry;
use Xentral\LaravelTesting\Qase\XentralQaseExtension;

/*
 * Inside a running test the event facade is sealed, the same state Pest's parallel runner bootstraps
 * extensions in. Registering a subscriber then throws, so whether bootstrap() throws tells whether it
 * tried to register.
 */

function bootstrapQaseExtensionWithMode(string $mode): void
{
    $previous = getenv('QASE_MODE');
    putenv('QASE_MODE='.$mode);

    try {
        (new XentralQaseExtension)->bootstrap(Registry::get(), new Facade, ParameterCollection::fromArray([]));
    } finally {
        putenv($previous === false ? 'QASE_MODE' : 'QASE_MODE='.$previous);
    }
}

it('has bootstrap method', function () {
    $extension = new XentralQaseExtension;

    expect($extension)->toBeInstanceOf(Extension::class);
});

it('registers no subscribers while Qase reporting is off', function () {
    bootstrapQaseExtensionWithMode('off');
})->throwsNoExceptions();

it('registers its subscribers when Qase reporting is on', function () {
    bootstrapQaseExtensionWithMode('report');
})->throws(EventFacadeIsSealedException::class);
