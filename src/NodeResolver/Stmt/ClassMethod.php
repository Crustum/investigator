<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Cake\Form\Form;
use Crustum\Investigator\Analysis\EntityType;
use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\IgnoreMarker;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Analyzed\PropertyResult;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ResolvesIgnoreMarkersTrait;
use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\StringType;
use PhpParser\Node;

/**
 * Resolves class method nodes to types.
 */
class ClassMethod extends AbstractResolver
{
    use ResolvesIgnoreMarkersTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\ClassMethod $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\ClassMethod $node): mixed
    {
        $this->scope->setMethodName($node->name->name);
        $this->scope->setEntityType(EntityType::METHOD_TYPE);

        $result = new MethodResult(
            name: $this->scope->methodName(),
        );

        $marker = $this->ignoreMarker($node);

        if ($marker instanceof IgnoreMarker) {
            $result->flagAsIgnored($marker);
        }

        $this->scope->attachResult($result);

        if ($node->returnType) {
            $returnTypes = $this->from($node->returnType);

            if ($returnTypes !== null) {
                $this->scope->addReturnType($returnTypes, $node->getStartLine());
            }
        }

        if ($node->name == '__construct') {
            foreach ($node->params as $param) {
                if (! $param->isPromoted()) {
                    continue;
                }

                $parentResult = $this->scope->parent()->result();

                if (! $parentResult instanceof ClassLikeResult || ! $param->var instanceof Node\Expr\Variable || ! is_string($param->var->name)) {
                    continue;
                }

                $parentResult->addProperty(
                    new PropertyResult(
                        name: $param->var->name,
                        type: $this->from($param->type),
                        visibility: match (true) {
                            $param->isProtected() => 'protected',
                            $param->isPrivate() => 'private',
                            default => 'public',
                        },
                        ignore: $this->ignoreMarker($param),
                    ),
                );
            }
        }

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

    /**
     * Exit scope.
     *
     * @return \Crustum\Investigator\Analysis\Scope
     */
    public function exitScope(): Scope
    {
        $methodResult = $this->scope->result();

        if ($methodResult instanceof MethodResult) {
            foreach ($this->scope->parameters() as $name => $type) {
                $methodResult->addParameter($name, $type);
            }

            $isFormRules = in_array(Form::class, $this->scope->parent()->extends()) && $this->scope->methodName() === 'rules';

            foreach ($this->scope->returnTypes() as $returnType) {
                $methodResult->addReturnType($returnType['type'], $returnType['lineNumber']);

                if ($isFormRules && $returnType['type'] instanceof ArrayType) {
                    foreach ($returnType['type']->value as $key => $value) {
                        if ($value instanceof StringType) {
                            $methodResult->addValidationRule(
                                $key,
                                array_map(
                                    Util::parseValidationRule(...),
                                    explode('|', (string)$value->value),
                                ),
                            );
                        } elseif ($value instanceof ArrayType) {
                            $methodResult->addValidationRule(
                                $key,
                                array_values(array_filter(array_map($this->parseSubRule(...), $value->value))),
                            );
                        }
                    }
                }
            }
        }

        $parentResult = $this->scope->parent()?->result();
        $scopeResult = $this->scope->result();

        if ($parentResult instanceof ClassLikeResult && $scopeResult instanceof MethodResult) {
            $parentResult->addMethod($scopeResult);
        }

        return $this->scope->parent();
    }

    /**
     * Parse a sub rule to a name-plus-parameters pair.
     *
     * Class based rules are not supported yet.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $subRule Sub rule.
     * @return mixed
     */
    protected function parseSubRule(TypeContract $subRule): mixed
    {
        if ($subRule instanceof StringType && $subRule->value !== null) {
            return Util::parseValidationRule($subRule->value);
        }

        return null;
    }
}
