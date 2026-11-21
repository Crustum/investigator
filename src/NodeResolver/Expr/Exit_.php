<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves exit_ nodes to types.
 */
class Exit_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Exit_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Exit_ $node): mixed
    {
        $this->scope->state()->markSnapShotAsTerminated($node);

        $type = $this->from($node->expr);

        if ($type !== null) {
            $this->scope->addReturnType(Type::collapse($type), $node->getStartLine());
        }

        return null;
    }
}
