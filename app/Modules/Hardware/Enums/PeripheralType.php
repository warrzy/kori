<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Enums;

enum PeripheralType: string
{
    case Printer = 'printer';
    case CashDrawer = 'cash_drawer';
    case BarcodeScanner = 'barcode_scanner';
    case CustomerDisplay = 'customer_display';
    case Scale = 'scale';
    case PaymentTerminal = 'payment_terminal';

    public function label(): string
    {
        return match ($this) {
            self::Printer => 'Imprimante thermique',
            self::CashDrawer => 'Tiroir-caisse',
            self::BarcodeScanner => 'Lecteur de codes-barres',
            self::CustomerDisplay => 'Afficheur client',
            self::Scale => 'Balance',
            self::PaymentTerminal => 'Terminal de paiement',
        };
    }
}
