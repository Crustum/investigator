<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves use_ nodes to types.
 */
class Use_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Use_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Use_ $node): mixed
    {
        if ($node->type !== Node\Stmt\Use_::TYPE_NORMAL) {
            return null;
        }

        foreach ($node->uses as $use) {
            $name = $use->name->name;
            $tail = strrchr('\\' . $name, '\\');
            $alias = $use->alias->name ?? substr((string)$tail, 1);
            $this->scope->addUse($name, $alias);
        }

        return null;
    }
}
