<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves for_ nodes to types.
 */
class For_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\For_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\For_ $node): mixed
    {
        foreach ($node->init as $init) {
            $this->from($init);
        }

        return null;
    }
}
