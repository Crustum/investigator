<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves closure nodes to types.
 */
class Closure extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Closure $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Closure $node): mixed
    {
        foreach ($node->stmts as $stmt) {
            $this->from($stmt);
        }

        $returnTypes = $this->scope->returnTypes();

        if ($node->returnType) {
            $returnTypes[] = $this->from($node->returnType);
        }

        return Type::callable([], Type::union(...array_column($returnTypes, 'type')));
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
