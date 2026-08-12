<?php

namespace App\Services;

class ImportResult
{
    public int $imported = 0;

    public int $errors = 0;

    /** @var string[] */
    public array $messages = [];

    public function addError(string $message): void
    {
        $this->errors++;
        $this->messages[] = $message;
    }
}
