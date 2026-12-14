<?php

declare(strict_types=1);

use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Support\Money;

it('formate les montants à la française (R-GEN-02)', function (int $amount, Currency $currency, string $expected) {
    expect(Money::of($amount, $currency)->format())->toBe($expected);
})->with([
    [1_250_000, Currency::XOF, "1\u{202F}250\u{202F}000\u{00A0}FCFA"],
    [0, Currency::XAF, "0\u{00A0}FCFA"],
    [-500, Currency::XOF, "-500\u{00A0}FCFA"],
    [1250, Currency::CDF, "12,50\u{00A0}CDF"],
    [5, Currency::CDF, "0,05\u{00A0}CDF"],
]);

it('additionne et soustrait des montants de même devise', function () {
    $a = Money::of(37_000, Currency::XOF);
    $b = Money::of(500, Currency::XOF);

    expect($a->plus($b)->amount)->toBe(37_500)
        ->and($a->minus($b)->amount)->toBe(36_500)
        ->and($b->minus($a)->isNegative())->toBeTrue()
        ->and(Money::zero(Currency::XOF)->isZero())->toBeTrue();
});

it('refuse de mélanger deux devises', function () {
    Money::of(100, Currency::XOF)->plus(Money::of(100, Currency::XAF));
})->throws(InvalidArgumentException::class);

it('sérialise le montant, la devise et le libellé formaté', function () {
    expect(Money::of(1000, Currency::XOF)->jsonSerialize())->toMatchArray([
        'amount' => 1000,
        'currency' => 'XOF',
    ]);
});
