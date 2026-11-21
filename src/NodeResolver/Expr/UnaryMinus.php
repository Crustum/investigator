<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Contract\MultiType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\FloatType;
use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves unary minus nodes to types.
 */
class UnaryMinus extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\UnaryMinus $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\UnaryMinus $node): mixed
    {
        $result = $this->from($node->expr);

        if ($result instanceof MultiType) {
            return Type::union(...array_map(
                $this->negate(...),
                $result->getTypes(),
            ));
        }

        return $this->negate($result);
    }

    /**
     * Negate.
     *
     * @param \Crustum\Investigator\Type\Contract\Type|null $type Type to resolve.
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    protected function negate(?TypeContract $type): ?TypeContract
    {
        if ($type instanceof IntType && $type->value !== null) {
            return Type::int($type->value * -1);
        }

        if ($type instanceof FloatType && $type->value !== null) {
            return Type::float($type->value * -1);
        }

        return $type;
    }
}
