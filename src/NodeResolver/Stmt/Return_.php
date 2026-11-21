<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Result\VariableState;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;
use PhpParser\Node\Expr;

/**
 * Resolves return_ nodes to types.
 */
class Return_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Return_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Return_ $node): mixed
    {
        $this->scope->state()->markSnapShotAsTerminated($node);

        $type = match (true) {
            $node->expr instanceof Expr => $this->from($node->expr),
            default => Type::void(),
        };

        if ($type instanceof VariableState) {
            $type = $type->type();
        }

        $this->scope->addReturnType(Type::collapse($type ?? Type::mixed()), $node->getStartLine());

        return null;
    }
}
