<?php
declare(strict_types=1);

namespace TestApp\Form\Concerns;

/**
 * Shared price validation rules for test forms.
 */
trait HasPriceRulesTrait
{
    /**
     * Price field rules shared across forms.
     *
     * @return array<string, list<string>>
     */
    protected function priceRules(): array
    {
        return [
            'price_amount' => ['required', 'numeric', 'min:0'],
            'price_currency' => ['required', 'string'],
        ];
    }
}
