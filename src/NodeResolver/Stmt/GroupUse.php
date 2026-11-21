<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves group use nodes to types.
 */
class GroupUse extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\GroupUse $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\GroupUse $node): mixed
    {
        $prefix = $node->prefix->toString();

        foreach ($node->uses as $use) {
            $effectiveType = $use->type !== Node\Stmt\Use_::TYPE_UNKNOWN ? $use->type : $node->type;
            if ($effectiveType !== Node\Stmt\Use_::TYPE_NORMAL) {
                continue;
            }

            $short = $use->name->toString();
            $tail = strrchr('\\' . $short, '\\');
            $short = substr((string)$tail, 1);
            $this->scope->addUse(
                $prefix . '\\' . $use->name->toString(),
                $use->alias->name ?? $short,
            );
        }

        return null;
    }
}
