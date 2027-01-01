<?php

namespace Squire\Tests;

use Squire\Models\Country;

class CountriesTest extends TestCase
{
    public function test_countries_use_current_currencies(): void
    {
        $expected = [
            'bg' => 'eur',
            'by' => 'byn',
            'cw' => 'xcg',
            'hr' => 'eur',
            'lt' => 'eur',
            'mr' => 'mru',
            'sl' => 'sle',
            'st' => 'stn',
            'sx' => 'xcg',
            've' => 'ves',
            'zm' => 'zmw',
            'zw' => 'zwg',
        ];

        foreach (['de', 'en', 'es', 'fr', 'pl'] as $locale) {
            app()->setLocale($locale);
            Country::clearBootedModels();

            $this->assertSame(
                $expected,
                Country::query()->whereIn('id', array_keys($expected))->orderBy('id')->pluck('currency_id', 'id')->all(),
                "Unexpected country currencies for locale [{$locale}].",
            );
        }
    }
}
