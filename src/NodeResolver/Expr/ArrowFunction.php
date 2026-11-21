<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves arrow function nodes to types.
 */
class ArrowFunction extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\ArrowFunction $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\ArrowFunction $node): mixed
    {
        foreach ($node->params as $param) {
            $types = [];

            if ($param->default) {
                $types[] = $this->from($param->default);
            }

            if ($param->type) {
                $types[] = $this->from($param->type);
            }

            if ($types === []) {
                $types[] = Type::mixed();
            }

            $this->scope->state()->add($param, Type::union(...$types));
        }

        $returnTypes = [$this->from($node->expr)];

        if ($node->returnType) {
            $returnTypes[] = $this->from($node->returnType);
        }

        return Type::union(...$returnTypes);
    }

    /**
     * Scope.
     *
     * @return \Crustum\Investigator\Analysis\Scope
     */
    public function scope(): Scope
    {
        return $this->scope->newChildScope();
    }

    /**
     * Exit scope.
     *
     * @return \Crustum\Investigator\Analysis\Scope
     */
    public function exitScope(): Scope
    {
        return $this->scope->parent();
    }
}
