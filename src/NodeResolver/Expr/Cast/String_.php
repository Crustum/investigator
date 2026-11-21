<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\Cast;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\UnionType;
use PhpParser\Node;

/**
 * Resolves string_ nodes to types.
 */
class String_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Cast\String_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Cast\String_ $node): mixed
    {
        $type = $this->from($node->expr);

        if ($type instanceof UnionType) {
            $stringTypes = array_filter(
                $type->types,
                fn($t): bool => $t instanceof StringType,
            );

            if (count($stringTypes) === 1) {
                return array_values($stringTypes)[0];
            }
        }

        return new StringType();
    }
}
