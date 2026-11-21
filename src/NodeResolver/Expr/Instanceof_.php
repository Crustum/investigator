<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\Analysis\Condition;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves instanceof_ nodes to types.
 */
class Instanceof_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Instanceof_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Instanceof_ $node): mixed
    {
        return Type::bool();
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Instanceof_ $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\Instanceof_ $node): mixed
    {
        if (! $node->class instanceof Node\Name) {
            return null;
        }

        $className = $node->class->toString();
        $fullClassName = $this->scope->getUse($className);

        return Condition::from($node->expr, new ClassType($fullClassName))
            ->whenTrue(fn(Condition $c): Condition => $c->setType(new ClassType($fullClassName)))
            ->whenFalse(fn(Condition $c): Condition => $c->removeType(new ClassType($fullClassName)))
            ->makeTrue();
    }
}
