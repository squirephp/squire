<?php

namespace Squire\Tests;

use Illuminate\Support\Facades\App;
use Squire\Exceptions\SourceNotFoundException;
use Squire\Models\Airline;
use Squire\Models\Airport;
use Squire\Models\Continent;
use Squire\Models\Country;
use Squire\Models\Currency;
use Squire\Models\GbCounty;
use Squire\Models\Region;
use Squire\Models\Timezone;
use Squire\Repository;

class ModelTest extends TestCase
{
    public function test_can_query_models(): void
    {
        Repository::registerSource(Models\Foo::class, App::getLocale(), __DIR__ . '/data/foo-en.csv');

        $this->assertEquals(2, Models\Foo::count());
        $this->assertEquals('bar', Models\Foo::first()->foo);

        $this->testModel(Airline::class);
        $this->testModel(Airport::class);
        $this->testModel(Continent::class);
        $this->testModel(Country::class);
        $this->testModel(Currency::class);
        $this->testModel(GbCounty::class);
        $this->testModel(Region::class);
        $this->testModel(Timezone::class);
    }

    protected function testModel(string $model): void
    {
        $locales = array_keys(Repository::getSources($model));

        foreach ($locales as $locale) {
            App::setLocale($locale);

            $model::clearBootedModels();

            $this->assertIsObject($model::all());
        }
    }

    public function test_can_migrate_models_without_php_deprecations(): void
    {
        Repository::registerSource(Models\Foo::class, App::getLocale(), __DIR__ . '/data/foo-en.csv');

        $deprecations = [];
        $errorReporting = error_reporting(E_ALL);

        set_error_handler(function (int $severity, string $message) use (&$deprecations): bool {
            if (($severity === E_DEPRECATED) || ($severity === E_USER_DEPRECATED)) {
                $deprecations[] = $message;

                return true;
            }

            return false;
        });

        try {
            Models\Foo::cache([App::getLocale()]);
        } finally {
            restore_error_handler();
            error_reporting($errorReporting);
        }

        $this->assertSame([], $deprecations);
    }

    public function test_models_use_an_in_memory_database_when_the_cache_cannot_be_written(): void
    {
        Repository::registerSource(Models\Foo::class, 'en', __DIR__ . '/data/foo-en.csv');

        $cacheDirectory = sys_get_temp_dir() . '/squire-' . uniqid();
        $cachePath = "{$cacheDirectory}/squire-squire-tests-models-foo-en.sqlite";
        mkdir("{$cachePath}/blocked", recursive: true);
        touch($cachePath, 1);
        config(['squire.cache-path' => $cacheDirectory]);

        try {
            App::setLocale('en');
            Models\Foo::clearBootedModels();

            $this->assertEquals(2, Models\Foo::count());
            $this->assertEquals('en', Models\Foo::first()->lang);
            $this->assertSame(['squire-squire-tests-models-foo-en.sqlite'], array_values(array_diff(scandir($cacheDirectory), ['.', '..'])));
        } finally {
            Models\Foo::clearBootedModels();
            rmdir("{$cachePath}/blocked");
            rmdir($cachePath);
            rmdir($cacheDirectory);
        }
    }

    public function test_can_translate_models(): void
    {
        Repository::registerSource(Models\Foo::class, 'en', __DIR__ . '/data/foo-en.csv');
        Repository::registerSource(Models\Foo::class, 'es', __DIR__ . '/data/foo-es.csv');

        App::setLocale('en');
        $this->assertEquals('en', Models\Foo::first()->lang);

        Models\Foo::clearBootedModels();

        App::setLocale('es');
        $this->assertEquals('es', Models\Foo::first()->lang);
    }

    public function test_extended_models_use_the_sources_of_their_parent(): void
    {
        Repository::registerSource(Models\Foo::class, 'en', __DIR__ . '/data/foo-en.csv');
        Repository::registerSource(Models\Foo::class, 'es', __DIR__ . '/data/foo-es.csv');

        App::setLocale('en');
        Models\ExtendedFoo::clearBootedModels();
        $this->assertEquals(2, Models\ExtendedFoo::count());
        $this->assertInstanceOf(Models\ExtendedFoo::class, Models\ExtendedFoo::first());
        $this->assertEquals('en', Models\ExtendedFoo::first()->lang);

        Models\ExtendedFoo::clearBootedModels();

        App::setLocale('es');
        $this->assertEquals('es', Models\ExtendedFoo::first()->lang);
    }

    public function test_extended_models_can_register_their_own_sources(): void
    {
        Repository::registerSource(Models\Foo::class, 'en', __DIR__ . '/data/foo-en.csv');
        Repository::registerSource(Models\ExtendedFoo::class, 'es', __DIR__ . '/data/foo-es.csv');

        $this->assertSame(['en'], array_keys(Repository::getSources(Models\Foo::class)));
        $this->assertSame(['es'], array_keys(Repository::getSources(Models\ExtendedFoo::class)));
    }

    public function test_classes_that_are_not_installed_have_no_sources(): void
    {
        $this->assertFalse(Repository::sourceIsRegistered('Squire\\Models\\NotInstalled'));

        $this->expectException(SourceNotFoundException::class);
        Repository::getSources('Squire\\Models\\NotInstalled');
    }

    public function test_can_format_usd(): void
    {
        $this->assertSame('$5.00', Currency::find('usd')->format(500));
        $this->assertSame('$500.00', Currency::find('usd')->format(500, true));
    }
}
