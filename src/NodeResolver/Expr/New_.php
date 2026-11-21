<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Trait\LazilyLoadsDependenciesTrait;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;
use Throwable;

/**
 * Resolves object instantiations to class types.
 */
class New_ extends AbstractResolver
{
    use LazilyLoadsDependenciesTrait;

    /**
     * Resolve the node to a type.
     *
     * Resource instantiations resolve to resource responses while the class
     * counts as a CakePHP API resource.
     *
     * @param \PhpParser\Node\Expr\New_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\New_ $node): mixed
    {
        $type = $this->from($node->class);

        if (! is_object($type) || ! property_exists($type, 'value') || $type->value === null) {
            return Type::mixed();
        }

        $classType = new ClassType($this->scope->getUse($type->value));

        $classType->setConstructorArguments(array_map(
            fn($arg): mixed => $arg instanceof Node\Arg ? $this->from($arg->value) : Type::mixed(),
            $node->args,
        ));

        $resolved = $classType->resolved();

        if (class_exists($resolved) && Util::isCakeResource($resolved)) {
            try {
                $resourceResponse = $this->getResourceAnalyzer()->buildResourceResponse($resolved);

                if ($resourceResponse) {
                    return $resourceResponse;
                }
            } catch (Throwable) {
            }
        }

        return $classType;
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\New_ $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\New_ $node): mixed
    {
        return $this->resolve($node);
    }
}
