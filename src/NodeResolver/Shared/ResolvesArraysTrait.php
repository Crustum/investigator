<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Shared;

use PhpParser\Node;

/**
 * Resolves array dim-fetch chains to the base variable and key list.
 */
trait ResolvesArraysTrait
{
    /**
     * Walk an array dim-fetch chain to its base variable and collected keys.
     *
     * @param \PhpParser\Node\Expr\ArrayDimFetch $node Dim-fetch node to walk.
     * @return array{0: mixed, 1: list<mixed>}
     */
    protected function resolveArrayVarAndKeys(
        Node\Expr\ArrayDimFetch $node,
    ): array {
        $keys = [];
        $var = $node;

        while ($var instanceof Node\Expr\ArrayDimFetch) {
            $dim = $var->dim;

            if (!$dim instanceof Node\Expr) {
                break;
            }

            $result = $this->fromOutsideOfCondition($dim);

            if (! property_exists($result, 'value')) {
                break;
            }

            $keys[] = $result->value;
            $var = $var->var;
        }

        $keys = array_reverse($keys);

        return [$var, $keys];
    }
}
