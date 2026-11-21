<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves const_ nodes to types.
 */
class Const_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Const_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Const_ $node): mixed
    {
        foreach ($node->consts as $const) {
            $this->scope->addConstant($const->name->name, $this->from($const->value));
        }

        return null;
    }
}
