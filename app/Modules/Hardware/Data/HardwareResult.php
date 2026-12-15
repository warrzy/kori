<?php

declare(strict_types=1);

namespace App\Modules\Hardware\Data;

use App\Modules\Hardware\Enums\HardwareStatus;

final readonly class HardwareResult
{
    public function __construct(
        public HardwareStatus $status,
        public ?string $errorCode = null,
        public ?string $message = null,
    ) {}

    public static function ok(?string $message = null): self
    {
        return new self(HardwareStatus::Ok, null, $message);
    }

    public static function failed(string $code, string $message): self
    {
        return new self(HardwareStatus::Failed, $code, $message);
    }

    public static function uncertain(string $message): self
    {
        return new self(HardwareStatus::Uncertain, 'uncertain', $message);
    }

    public function isOk(): bool
    {
        return $this->status === HardwareStatus::Ok;
    }

    /**
     * @return array{status: string, status_label: string, error_code: string|null, message: string|null}
     */
    public function toArray(): array
    {
        return ['status' => $this->status->value, 'status_label' => $this->status->label(), 'error_code' => $this->errorCode, 'message' => $this->message];
    }
}
