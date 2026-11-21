<?php
declare(strict_types=1);

namespace TestApp\Form;

use Cake\Form\Form;
use TestApp\Form\Concerns\HasPriceRulesTrait;

/**
 * Test form exercising rule spreads across methods and traits.
 */
class StoreGroupForm extends Form
{
    use HasPriceRulesTrait;

    /**
     * Note field rules.
     *
     * @return array<string, mixed>
     */
    protected function noteRules(): array
    {
        return [
            'note' => ['nullable', 'string'],
        ];
    }

    /**
     * Combined validation rules.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            ...$this->priceRules(),
            ...$this->noteRules(),
            ...$this->contactRules(),
        ];
    }

    /**
     * Contact field rules.
     *
     * @return array<string, mixed>
     */
    protected function contactRules(): array
    {
        return [
            'email' => ['required', 'email'],
            ...$this->addressRules(),
        ];
    }

    /**
     * Address field rules.
     *
     * @return array<string, mixed>
     */
    protected function addressRules(): array
    {
        return [
            'city' => ['required', 'string'],
        ];
    }

    /**
     * Rules merged through array_merge.
     *
     * @return array<string, mixed>
     */
    public function merged(): array
    {
        return array_merge($this->priceRules(), [
            'name' => ['required', 'string', 'max:255'],
        ]);
    }

    /**
     * Rules combined through spreads only.
     *
     * @return array<string, mixed>
     */
    public function onlySpreads(): array
    {
        return [...$this->priceRules(), ...$this->noteRules()];
    }
}
