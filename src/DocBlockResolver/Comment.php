<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Comment;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves comment doc block nodes to types.
 */
class Comment extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Comment $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Comment $node): mixed
    {
        return null;
    }
}
