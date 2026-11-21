<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Name;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves fully qualified nodes to types.
 */
class FullyQualified extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Name\FullyQualified $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Name\FullyQualified $node): mixed
    {
        return $this->resolveName($node);
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Name\FullyQualified $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Name\FullyQualified $node): mixed
    {
        return $this->resolveName($node);
    }

    /**
     * Resolve name.
     *
     * @param \PhpParser\Node\Name\FullyQualified $node Node to resolve.
     * @return mixed
     */
    protected function resolveName(Node\Name\FullyQualified $node): mixed
    {
        $className = Util::resolveValidClass($node->toString(), $this->scope);

        if (! Util::isClassOrInterface($className) && $node->toString() !== $node->getAttribute('originalName')) {
            $className = $this->scope->resolveBuggyUse($node->getAttribute('originalName'));
        }

        return Type::from($className);
    }
}
