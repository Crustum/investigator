<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves name nodes to types.
 */
class Name extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Name $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Name $node): mixed
    {
        if (in_array($node->name, ['self', 'static'], true)) {
            return Type::from($this->scope->entityName());
        }

        if ($node->name === 'parent') {
            if (empty($this->scope->extends())) {
                return Type::mixed();
            }

            return Type::from($this->scope->extends()[0]);
        }

        return Type::from($this->scope->getUse($node->name));
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Name $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Name $node): mixed
    {
        return $this->resolve($node);
    }
}
