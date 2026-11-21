<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Shared;

use Crustum\Investigator\Type\Contract\Type as TypeContract;
use PhpParser\Node;
use PhpParser\Node\Expr;

/**
 * Resolves closure and arrow function return types without entering them.
 */
trait ResolvesClosureReturnTypesTrait
{
    /**
     * Resolve closure return type.
     *
     * @param \PhpParser\Node\Expr $expr Expr.
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    protected function resolveClosureReturnType(Node\Expr $expr): ?TypeContract
    {
        if ($expr instanceof Node\Expr\ArrowFunction) {
            if ($expr->returnType) {
                return $this->from($expr->returnType);
            }

            return $this->from($expr->expr);
        }

        if ($expr instanceof Node\Expr\Closure) {
            if ($expr->returnType) {
                return $this->from($expr->returnType);
            }

            foreach ($expr->stmts as $stmt) {
                if ($stmt instanceof Node\Stmt\Return_ && $stmt->expr instanceof Expr) {
                    return $this->from($stmt->expr);
                }
            }
        }

        return null;
    }
}
