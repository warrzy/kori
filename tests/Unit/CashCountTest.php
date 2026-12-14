<?php

declare(strict_types=1);

use App\Modules\Cash\Enums\CashSessionStatus;
use App\Modules\Cash\Services\CashCount;
use App\Modules\Core\Enums\Currency;
use App\Modules\Core\Exceptions\BusinessRuleViolation;

it('[SC-01-10] calcule le fonds à partir du billetage FCFA (R-SES-02)', function () {
    $count = CashCount::from(Currency::XOF, null, ['note_10000' => 2, 'note_5000' => 3, 'coin_500' => 4, 'coin_25' => 0], 'amount');

    expect($count->total->amount)->toBe(37_000)
        ->and($count->denominations)->toBe(['note_10000' => 2, 'note_5000' => 3, 'coin_500' => 4]);
});

it('accepte un montant saisi directement', function () {
    expect(CashCount::from(Currency::XOF, 12_500, null, 'amount')->total->amount)->toBe(12_500)
        ->and(CashCount::from(Currency::XOF, 12_500, [], 'amount')->denominations)->toBeNull();
});

it('refuse un montant incohérent avec le billetage (R-SES-02)', function () {
    CashCount::from(Currency::XOF, 30_000, ['note_10000' => 2], 'amount');
})->throws(BusinessRuleViolation::class);

it('refuse une coupure inconnue pour la devise (R-SES-11)', function () {
    // La pièce de 250 n'existe pas en XAF.
    CashCount::from(Currency::XAF, null, ['coin_250' => 1], 'amount');
})->throws(BusinessRuleViolation::class);

it('refuse les quantités hors bornes (R-SES-11)', function (mixed $quantity) {
    CashCount::from(Currency::XOF, null, ['coin_100' => $quantity], 'amount');
})->with([-1, 100_001, 1.5, 'abc'])->throws(BusinessRuleViolation::class);

it('exige un montant ou un billetage (R-SES-02)', function () {
    CashCount::from(Currency::XOF, null, null, 'amount');
})->throws(BusinessRuleViolation::class);

it('refuse un montant négatif (R-GEN-03)', function () {
    CashCount::from(Currency::XOF, -1, null, 'amount');
})->throws(BusinessRuleViolation::class);

it('n\'autorise que les transitions ouverte → clôturée → validée (R-SES-09)', function () {
    expect(CashSessionStatus::Open->canTransitionTo(CashSessionStatus::Closed))->toBeTrue()
        ->and(CashSessionStatus::Open->canTransitionTo(CashSessionStatus::Validated))->toBeFalse()
        ->and(CashSessionStatus::Closed->canTransitionTo(CashSessionStatus::Validated))->toBeTrue()
        ->and(CashSessionStatus::Closed->canTransitionTo(CashSessionStatus::Open))->toBeFalse()
        ->and(CashSessionStatus::Validated->canTransitionTo(CashSessionStatus::Closed))->toBeFalse();
});

it('fournit des coupures cohérentes pour chaque devise', function (Currency $currency) {
    $values = array_values($currency->denominations());
    expect($values)->not->toBeEmpty();
    foreach ($values as $value) {
        expect($value)->toBeInt()->toBeGreaterThan(0);
    }
})->with(Currency::cases());
