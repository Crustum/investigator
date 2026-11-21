<?php
declare(strict_types=1);

namespace TestApp\Model\Entity;

use Cake\ORM\Entity;
use TestApp\DTOs\MoneyDTO;
use TestApp\DTOs\PriceDTO;

/**
 * Test user entity with virtual fields covering typed and inferred getters.
 */
class User extends Entity
{
    /**
     * Virtual fields exposed by the entity.
     *
     * @var list<string>
     */
    protected array $_virtual = [
        'formatted_name',
        'age_in_months',
        'without_doc_block',
        'money_in_cents',
        'money',
        'without_doc_block_closure',
        'money_closure',
        'money_closure_untyped',
        'price',
        'attribute_via_static_get',
        'attribute_via_constructor',
        'money_via_static_get',
        'money_via_constructor',
    ];

    /**
     * Fields that can be mass assigned.
     *
     * @var array<string, bool>
     */
    protected array $_accessible = [
        'name' => true,
        'email' => true,
        'password' => true,
    ];

    /**
     * Fields hidden from serialization.
     *
     * @var list<string>
     */
    protected array $_hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Formatted display name.
     *
     * @return string
     */
    protected function _getFormattedName(): string
    {
        return 'User: ' . ($this->_fields['name'] ?? '');
    }

    /**
     * Age in months, nullable by design.
     *
     * @return int|null
     */
    protected function _getAgeInMonths(): ?int
    {
        return null;
    }

    /**
     * Getter without a docblock, type comes from the signature.
     *
     * @return string
     */
    protected function _getWithoutDocBlock(): string
    {
        return 'no doc';
    }

    /**
     * Amount converted to cents.
     *
     * @return int
     */
    protected function _getMoneyInCents(): int
    {
        return (int)($this->_fields['amount'] ?? 0) * 100;
    }

    /**
     * Money value object.
     *
     * @return \TestApp\DTOs\MoneyDTO
     */
    protected function _getMoney(): MoneyDTO
    {
        return new MoneyDTO(
            amount: (int)($this->_fields['amount'] ?? 0),
            currency: (string)($this->_fields['currency'] ?? 'USD'),
        );
    }

    /**
     * Getter without a docblock using a closure body.
     *
     * @return string
     */
    protected function _getWithoutDocBlockClosure(): string
    {
        return 'no doc closure';
    }

    /**
     * Money value object built in a closure body.
     *
     * @return \TestApp\DTOs\MoneyDTO
     */
    protected function _getMoneyClosure(): MoneyDTO
    {
        return new MoneyDTO(
            amount: (int)($this->_fields['amount'] ?? 0),
            currency: (string)($this->_fields['currency'] ?? 'USD'),
        );
    }

    /**
     * Money value object without a declared return type.
     *
     * @return \TestApp\DTOs\MoneyDTO
     */
    protected function _getMoneyClosureUntyped()
    {
        return new MoneyDTO(
            amount: (int)($this->_fields['amount'] ?? 0),
            currency: (string)($this->_fields['currency'] ?? 'USD'),
        );
    }

    /**
     * Price value object.
     *
     * @return \TestApp\DTOs\PriceDTO
     */
    protected function _getPrice(): PriceDTO
    {
        return new PriceDTO(
            amount: (int)($this->_fields['amount'] ?? 0),
            currency: (string)($this->_fields['currency'] ?? 'USD'),
        );
    }

    /**
     * Getter kept under the historical static-factory property name.
     *
     * @return string
     */
    protected function _getAttributeViaStaticGet(): string
    {
        return (string)($this->_fields['attribute_via_static_get'] ?? 'fallback');
    }

    /**
     * Getter kept under the historical constructor property name.
     *
     * @return string
     */
    protected function _getAttributeViaConstructor(): string
    {
        return 'constructed';
    }

    /**
     * Money value object kept under the historical static-factory property name.
     *
     * @return \TestApp\DTOs\MoneyDTO
     */
    protected function _getMoneyViaStaticGet(): MoneyDTO
    {
        return new MoneyDTO(
            amount: (int)($this->_fields['amount'] ?? 0),
            currency: (string)($this->_fields['currency'] ?? 'USD'),
        );
    }

    /**
     * Money value object kept under the historical constructor property name.
     *
     * @return \TestApp\DTOs\MoneyDTO
     */
    protected function _getMoneyViaConstructor(): MoneyDTO
    {
        return new MoneyDTO(
            amount: (int)($this->_fields['amount'] ?? 0),
            currency: (string)($this->_fields['currency'] ?? 'USD'),
        );
    }
}
