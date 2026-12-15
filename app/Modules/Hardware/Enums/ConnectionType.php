<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Enums;

enum ConnectionType: string
{
    case Usb = 'usb';
    case Ethernet = 'ethernet';
    case Wifi = 'wifi';
    case Bluetooth = 'bluetooth';
    case Serial = 'serial';
    case PrinterKick = 'printer_kick'; // tiroir RJ11/RJ12 piloté par l'imprimante
    case Hid = 'hid';
    case Camera = 'camera';
    case Virtual = 'virtual';

    public function label(): string
    {
        return match ($this) {
            self::Usb => 'USB',
            self::Ethernet => 'Ethernet',
            self::Wifi => 'Wi-Fi',
            self::Bluetooth => 'Bluetooth',
            self::Serial => 'Série RS232',
            self::PrinterKick => 'Via l\'imprimante (RJ11/RJ12)',
            self::Hid => 'USB HID (clavier)',
            self::Camera => 'Caméra',
            self::Virtual => 'Simulateur',
        };
    }
}
