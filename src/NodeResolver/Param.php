<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use Cake\Form\Form;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Trait\LazilyLoadsDependenciesTrait;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves parameter nodes to types.
 *
 * Parameters typed as form subclasses import the form's `rules()` validation
 * rules into the calling scope.
 */
class Param extends AbstractResolver
{
    use LazilyLoadsDependenciesTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Param $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Param $node): mixed
    {
        $type = $this->resolveType($node);

        if ($node->variadic) {
            $type = Type::arrayShape(Type::int(), $type);
        }

        $methodResult = $this->scope->result();

        if ($methodResult instanceof MethodResult && $node->var instanceof Node\Expr\Variable && is_string($node->var->name)) {
            $methodResult->addParameter($node->var->name, $type);
        }

        $this->scope->state()->add(
            $node,
            $type,
        );

        if ($type instanceof ClassType && is_subclass_of($type->value, Form::class)) {
            $fileName = $this->reflector->reflectClass($type->value)->getFileName();

            if (is_string($fileName)) {
                $scopeResult = $this->getAnalyzer()->analyze($fileName)->analyzed()?->result();
                $validationRules = [];
                if ($scopeResult instanceof ClassLikeResult) {
                    foreach (['rules', 'validationDefault'] as $rulesMethod) {
                        foreach ($scopeResult->getMethod($rulesMethod)?->validationRules() ?? [] as $key => $rules) {
                            $validationRules[$key] = array_merge($validationRules[$key] ?? [], (array)$rules);
                        }
                    }
                }

                $methodResult = $this->scope->result();

                if ($methodResult instanceof MethodResult) {
                    foreach ($validationRules as $key => $rules) {
                        $methodResult->addValidationRule($key, $rules);
                    }
                }
            }
        }

        return null;
    }

    /**
     * Resolve type.
     *
     * @param \PhpParser\Node\Param $node Node to resolve.
     * @return mixed
     */
    protected function resolveType(Node\Param $node): mixed
    {
        $results = [];

        if ($this->scope->entityName() && $this->scope->methodName()) {
            $result = $this->reflector->paramType($node, $this->scope->entityName(), $this->scope->methodName());

            if ($result instanceof TypeContract) {
                $results[] = $result;
            }
        }

        if ($node->type) {
            $results[] = $this->from($node->type);
        }

        if ($results === []) {
            return Type::mixed();
        }

        return Type::union(...$results);
    }
}
