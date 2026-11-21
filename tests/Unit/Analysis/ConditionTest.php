<?php
declare(strict_types=1);

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\Type\Type;
use PhpParser\Node\Expr\Variable;

it('preserves a non-union type when removing a different type', function (): void {
    $originalType = Type::string();

    $condition = Condition::from(new Variable('value'), $originalType)
        ->removeType(Type::int());

    expect($condition->type)->toBe($originalType);
});
