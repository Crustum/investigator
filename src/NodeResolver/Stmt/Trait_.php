<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\Analysis\EntityType;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\IgnoreMarker;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ResolvesIgnoreMarkersTrait;
use PhpParser\Node;

/**
 * Resolves trait_ nodes to types.
 */
class Trait_ extends AbstractResolver
{
    use ResolvesIgnoreMarkersTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Trait_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Trait_ $node): mixed
    {
        $this->scope->setEntityName($node->namespacedName->name);
        $this->scope->setEntityType(EntityType::TRAIT_TYPE);

        $result = new ClassLikeResult(
            name: $this->scope->entityName(),
            namespace: $this->scope->namespace(),
            extends: [],
            implements: [],
            uses: $this->scope->uses(),
            filePath: $this->scope->fullPath(),
            entityType: EntityType::TRAIT_TYPE,
        );

        $marker = $this->ignoreMarker($node);

        if ($marker instanceof IgnoreMarker) {
            $result->flagAsIgnored($marker);
        }

        $this->scope->attachResult($result);

        return null;
    }
}
