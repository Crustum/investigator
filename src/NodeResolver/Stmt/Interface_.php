<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\Analysis\EntityType;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\IgnoreMarker;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ParsesClassLikeDocBlockTrait;
use Crustum\Investigator\NodeResolver\Shared\ResolvesIgnoreMarkersTrait;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;
use Throwable;

/**
 * Resolves interface_ nodes to types.
 */
class Interface_ extends AbstractResolver
{
    use ParsesClassLikeDocBlockTrait;
    use ResolvesIgnoreMarkersTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Interface_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Interface_ $node): mixed
    {
        $this->scope->setEntityName($node->namespacedName->name);
        $this->scope->setEntityType(EntityType::INTERFACE_TYPE);

        $this->parseExtends($node);

        $result = new ClassLikeResult(
            name: $this->scope->entityName(),
            namespace: $this->scope->namespace(),
            extends: $this->scope->extends(),
            implements: $this->scope->implements(),
            uses: $this->scope->uses(),
            filePath: $this->scope->fullPath(),
            entityType: EntityType::INTERFACE_TYPE,
        );

        $marker = $this->ignoreMarker($node);

        if ($marker instanceof IgnoreMarker) {
            $result->flagAsIgnored($marker);
        }

        $this->scope->attachResult($result);

        $this->parseClassLikeDocBlock($node, $result);

        return null;
    }

    /**
     * Parse extends.
     *
     * @param \PhpParser\Node\Stmt\Interface_ $node Node to resolve.
     * @return void
     */
    protected function parseExtends(Node\Stmt\Interface_ $node): void
    {
        foreach ($node->extends as $extend) {
            $this->scope->addExtend($extend->toString());

            try {
                $reflection = $this->reflector->reflectClass($extend->toString());
            } catch (Throwable) {
                continue;
            }

            foreach ($reflection->getInterfaceNames() as $name) {
                $this->scope->addExtend($name);
            }

            foreach ($reflection->getConstants() as $key => $value) {
                $this->scope->addConstant($key, Type::from($value));
            }
        }
    }
}
