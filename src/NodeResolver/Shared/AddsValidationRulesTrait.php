<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Shared;

use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\StringType;

/**
 * Collects validation rules from pipe-style and array rule definitions.
 *
 * Pipe segments (`required`, `min:0`) parse into name-plus-parameters pairs
 * through the shared validation rule parser.
 */
trait AddsValidationRulesTrait
{
    /**
     * Collect the validation rules of a rules argument into the result.
     *
     * @param mixed $rulesArg Rules argument to read.
     * @return void
     */
    protected function addValidationRules(mixed $rulesArg): void
    {
        $rules = $this->from($rulesArg);
        $methodResult = $this->scope->result();

        if (! $methodResult instanceof MethodResult) {
            return;
        }

        foreach ($rules->value as $key => $value) {
            switch (true) {
                case $value instanceof StringType:
                    $methodResult->addValidationRule(
                        $key,
                        array_map(
                            Util::parseValidationRule(...),
                            explode('|', (string)$value->value),
                        ),
                    );
                    break;
                case $value instanceof ArrayType:
                    $methodResult->addValidationRule(
                        $key,
                        array_values(
                            array_filter(
                                array_map(
                                    fn($subRule): ?array => property_exists($subRule, 'value') && is_scalar($subRule->value)
                                        ? Util::parseValidationRule((string)$subRule->value)
                                        : null,
                                    $value->value,
                                ),
                            ),
                        ),
                    );
                    break;
            }
        }
    }
}
