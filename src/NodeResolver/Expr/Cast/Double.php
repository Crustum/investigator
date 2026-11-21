<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr\Cast;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves double nodes to types.
 */
class Double extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Cast\Double $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Cast\Double $node): mixed
    {
        return Type::float();
    }
}
