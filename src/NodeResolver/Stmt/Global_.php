<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Contract\Type;
use PhpParser\Node;

/**
 * Resolves global_ nodes to types.
 */
class Global_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Global_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Global_ $node): mixed
    {
        foreach ($node->vars as $var) {
            if (! $var instanceof Node\Expr\Variable || ! is_string($var->name)) {
                continue;
            }

            $scope = $this->scope;

            while ($scope instanceof Scope && ! $scope->state()->variables()->get($var->name)) {
                $scope = $scope->parent();
            }

            $type = $scope?->state()->variables()->get($var->name);

            if ($type instanceof Type) {
                $this->scope->state()->add($var, $type);
            }
        }

        return null;
    }
}
