<?php

namespace Squire\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Squire\Models\Country;

class CountriesTest extends TestCase
{
    public static function locales(): array
    {
        return [['de'], ['en'], ['es'], ['fr'], ['pl']];
    }

    #[DataProvider('locales')]
    public function test_countries_do_not_use_withdrawn_currencies(string $locale): void
    {
        app()->setLocale($locale);

        $withdrawn = ['ang', 'bgn', 'byr', 'hrk', 'ltl', 'mro', 'sll', 'std', 'vef', 'zmk', 'zwl'];

        $this->assertSame([], Country::query()->whereIn('currency_id', $withdrawn)->pluck('currency_id', 'id')->all());
    }
}
