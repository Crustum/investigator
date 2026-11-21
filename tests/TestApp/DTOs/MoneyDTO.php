<?php
declare(strict_types=1);

namespace TestApp\DTOs;

use Cake\Datasource\EntityInterface;
use Cake\Datasource\EntityTrait;

/**
 * Money value object. Implements the entity interface so the analyzer reads
 * it as an arrayable type with a `toArray()` shape.
 */
class MoneyDTO implements EntityInterface
{
    use EntityTrait;

    public function __construct(
        public readonly int $amount,
        public readonly string $currency,
    ) {
    }

    public function toArray(): array
    {
        return [
            'amount' => $this->amount,
            'currency' => $this->currency,
            'currency_amount' => $this->currency . ' ' . $this->amount,
        ];
    }
}
