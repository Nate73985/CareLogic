<?php
declare(strict_types=1);
namespace CareLogic;
final class InputError extends \RuntimeException {
    public function __construct(string $message, public readonly int $status = 400, public readonly array $errors = []) {
        parent::__construct($message);
    }
}
