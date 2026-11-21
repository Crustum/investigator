<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Entity;
use Cake\ORM\Table;
use Crustum\Investigator\Analysis\EntityType;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\IgnoreMarker;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ParsesClassLikeDocBlockTrait;
use Crustum\Investigator\NodeResolver\Shared\ResolvesIgnoreMarkersTrait;
use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Trait\LazilyLoadsDependenciesTrait;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeAbstract;
use ReflectionClass;
use Throwable;

/**
 * Resolves class declarations to class-like results.
 *
 * Table subclasses merge model attributes on exit through the model analyzer;
 * resource subclasses resolve their data shape through the resource analyzer.
 */
class Class_ extends AbstractResolver
{
    use LazilyLoadsDependenciesTrait;
    use ParsesClassLikeDocBlockTrait;
    use ResolvesIgnoreMarkersTrait;

    /**
     * Resolve the node to a type.
     *
     * Anonymous classes have no name and no namespaced name, so they resolve
     * to nothing: their inner methods fall through to the ClassMethod resolver
     * where the `instanceof ClassLikeResult` parent guard drops them instead
     * of crashing.
     *
     * @param \PhpParser\Node\Stmt\Class_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Class_ $node): mixed
    {
        if (!$node->name instanceof Identifier) {
            return null;
        }

        $this->scope->setEntityName($node->namespacedName->name);
        $this->scope->setEntityType(EntityType::CLASS_TYPE);

        $this->parseImplements($node);
        $this->parseExtends($node);

        $result = new ClassLikeResult(
            name: $this->scope->entityName(),
            namespace: $this->scope->namespace(),
            extends: $this->scope->extends(),
            implements: $this->scope->implements(),
            uses: $this->scope->uses(),
            filePath: $this->scope->fullPath(),
            entityType: EntityType::CLASS_TYPE,
        );

        $marker = $this->ignoreMarker($node);

        if ($marker instanceof IgnoreMarker) {
            $result->flagAsIgnored($marker);
        }

        $this->scope->attachResult($result);

        $this->parseClassLikeDocBlock($node, $result);

        if ($this->extendsResource()) {
            try {
                $this->getResourceAnalyzer()->injectModelProperties($result->name(), $result, $this->scope);
            } catch (Throwable) {
            }
        }

        return null;
    }

    /**
     * Merge analyzer state back into the class result on exit.
     *
     * @param \PhpParser\NodeAbstract $node Node to resolve.
     * @return void
     */
    public function onExit(NodeAbstract $node): void
    {
        $result = $this->scope->result();

        if (! $result instanceof ClassLikeResult) {
            return;
        }

        if ($this->isModelLike($result->name())) {
            try {
                $this->getModelAnalyzer()->mergeIntoResult($result->name(), $result, $this->scope);
            } catch (Throwable) {
            }
        }

        if ($this->extendsResource()) {
            try {
                $this->getResourceAnalyzer()->resolveDataShape($result->name(), $result, $this->scope);
            } catch (Throwable) {
            }
        }
    }

    /**
     * Whether the analyzed class carries model metadata.
     *
     * Tables merge their schema and associations; entities merge the columns
     * and relations of their table plus their own virtuals.
     *
     * @param string $class Class name.
     * @return bool
     */
    protected function isModelLike(string $class): bool
    {
        return is_a($class, Table::class, true)
            || is_a($class, Entity::class, true)
            || is_a($class, EntityInterface::class, true);
    }

    /**
     * Whether the class extends a CakePHP API resource carrier.
     *
     * The Cake resource model is defined with the P5 resource analyzer;
     * until then no parent counts as a resource.
     *
     * @return bool
     */
    protected function extendsResource(): bool
    {
        return array_any($this->scope->extends(), fn(string $parent): bool => Util::isCakeResource($parent));
    }

    /**
     * Parse implements.
     *
     * @param \PhpParser\Node\Stmt\Class_ $node Node to resolve.
     * @return void
     */
    protected function parseImplements(Node\Stmt\Class_ $node): void
    {
        foreach ($node->implements as $interface) {
            $this->scope->addImplement($interface->toString());

            try {
                $reflection = $this->reflector->reflectClass($interface->toString());
            } catch (Throwable) {
                continue;
            }

            foreach ($reflection->getConstants() as $key => $value) {
                $this->scope->addConstant($key, Type::from($value));
            }
        }
    }

    /**
     * Parse extends.
     *
     * @param \PhpParser\Node\Stmt\Class_ $node Node to resolve.
     * @return void
     */
    protected function parseExtends(Node\Stmt\Class_ $node): void
    {
        if (!$node->extends instanceof Name) {
            return;
        }

        $extends = [$node->extends->toString()];

        try {
            $extendsClass = $this->reflector->reflectClass($node->extends->toString());

            do {
                $extendsClass = $extendsClass->getParentClass();

                if ($extendsClass) {
                    $extends[] = $extendsClass->getName();
                }
            } while ($extendsClass instanceof ReflectionClass);
        } catch (Throwable) {
        }

        foreach ($extends as $extend) {
            $this->scope->addExtend($extend);
        }
    }
}
