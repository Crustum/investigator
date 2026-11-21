<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Comment\Doc;
use PhpParser\Node;

/**
 * Resolves expression nodes to types.
 */
class Expression extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Expression $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Expression $node): mixed
    {
        if ($node->expr instanceof Node\Expr\Assign) {
            $comment = $node->getDocComment();

            if ($comment instanceof Doc) {
                $this->scope->setPendingDocBlock($comment);
            }
        }

        return null;
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Expression $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Stmt\Expression $node): mixed
    {
        return null;
    }
}
