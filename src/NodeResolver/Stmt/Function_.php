<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\Analysis\EntityType;
use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves function_ nodes to types.
 */
class Function_ extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Function_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Function_ $node): mixed
    {
        $this->scope->setEntityName($node->namespacedName->name);
        $this->scope->setEntityType(EntityType::FUNCTION_TYPE);

        return null;
    }

    /**
     * Scope.
     *
     * @return \Crustum\Investigator\Analysis\Scope
     */
    public function scope(): Scope
    {
        return $this->scope->newChildScope();
    }
}
