<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Violation d'une règle de gestion (RG-Mx-yy).
 * Rendue en JSON 422 : {"code": "RG-M2-03", "message": "...", "details": {...}}
 */
class BusinessRuleException extends RuntimeException
{
    public function __construct(
        public readonly string $ruleCode,
        string $message,
        public readonly array $details = [],
        public readonly int $status = 422,
    ) {
        parent::__construct($message);
    }
}
