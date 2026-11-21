<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Contract\MultiType;
use Crustum\Investigator\Type\StringType;
use PhpParser\Node;
use PhpParser\Node\Expr;

/**
 * Resolves unset_ nodes to types.
 */
class Unset_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Unset_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Unset_ $node): mixed
    {
        foreach ($node->vars as $var) {
            if (! $var instanceof Node\Expr\ArrayDimFetch) {
                $this->scope->state()->unset($var, $node);

                continue;
            }

            if (!$var->dim instanceof Expr) {
                continue;
            }

            $dim = $this->from($var->dim);

            if ($dim instanceof MultiType) {
                $dim = array_filter($dim->getTypes(), fn($type): bool => $type instanceof StringType && $type->value !== null)[0] ?? null;

                if ($dim === null) {
                    continue;
                }
            }

            if (! property_exists($dim, 'value') || $dim->value === null) {
                continue;
            }

            $this->scope->state()->unsetArrayKey($var->var, $dim->value, $node);
        }

        return null;
    }
}
