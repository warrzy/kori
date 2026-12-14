<?php

declare(strict_types=1);

use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Enums\OhadaCountry;

it('couvre les 17 États membres de l\'OHADA (R-ENT-03)', function () {
    expect(OhadaCountry::cases())->toHaveCount(17);
});

it('déduit la devise par défaut du pays (R-ENT-03)', function (OhadaCountry $country, Currency $currency) {
    expect($country->defaultCurrency())->toBe($currency);
})->with([
    [OhadaCountry::CI, Currency::XOF],
    [OhadaCountry::SN, Currency::XOF],
    [OhadaCountry::CM, Currency::XAF],
    [OhadaCountry::GA, Currency::XAF],
    [OhadaCountry::GN, Currency::GNF],
    [OhadaCountry::KM, Currency::KMF],
    [OhadaCountry::CD, Currency::CDF],
]);

it('trie les options par libellé', function () {
    $labels = array_column(OhadaCountry::options(), 'label');
    expect($labels[0])->toBe('Bénin')->and(end($labels))->toBe('Togo');
});
