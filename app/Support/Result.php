<?php

namespace App\Support;

class Result
{
    public function __construct(
        private bool $isSuccess,
        private mixed $data = null,
        private ?string $error = null,
        private ?string $message = null,
        private ?int $code = null,
    ) {}

    public function isSuccess(): bool
    {
        return $this->isSuccess;
    }

    public function getData(): mixed
    {
        return $this->data;
    }

    public function getError(): ?string
    {
        return $this->error;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function getCode(): ?int
    {
        return $this->code;
    }

    public static function success(?string $message = null, mixed $data = null, int $code = 200): self
    {
        return new self(true, $data, null, $message, $code);
    }

    public static function failure(string $error, ?string $message = null, int $code = 400): self
    {
        return new self(false, null, $error, $message, $code);
    }
}
