<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves namespace_ nodes to types.
 */
class Namespace_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Namespace_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Namespace_ $node): mixed
    {
        $this->scope->setNamespace($node->name->name);

        return null;
    }
}
