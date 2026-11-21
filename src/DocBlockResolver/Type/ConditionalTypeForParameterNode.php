<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Trait\LazilyLoadsDependenciesTrait;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Type;
use PhpParser\Node\Expr\CallLike;
use PHPStan\PhpDocParser\Ast;
use function Cake\Collection\collection;

/**
 * Resolves conditional type for parameter doc block nodes to types.
 */
class ConditionalTypeForParameterNode extends AbstractResolver
{
    use LazilyLoadsDependenciesTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\ConditionalTypeForParameterNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\ConditionalTypeForParameterNode $node): mixed
    {
        $arg = $this->getArgForConditional($node);

        $argType = $arg ? $this->getNodeResolver()->from($arg->value, $this->scope) : Type::null();

        $targetType = $this->from($node->targetType);

        if ($targetType === 'class-string' && $argType instanceof ClassType && Util::isClassOrInterface($argType->value)) {
            return $node->negated ? $this->from($node->else) : $this->from($node->if);
        }

        if (Type::isSame($argType, $targetType) && ! $node->negated) {
            return $this->from($node->if);
        }

        return $this->from($node->else);
    }

    /**
     * Get arg for conditional.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\ConditionalTypeForParameterNode $node Node to resolve.
     * @return mixed
     */
    protected function getArgForConditional(Ast\Type\ConditionalTypeForParameterNode $node): mixed
    {
        if (!$this->referenceNode instanceof CallLike) {
            return null;
        }

        $paramName = ltrim($node->parameterName, '$');

        /** @var \Cake\Collection\CollectionInterface<int, \PhpParser\Node\Arg|\PhpParser\Node\VariadicPlaceholder> $candidates */
        $candidates = collection($this->referenceNode->getArgs())->filter(
            fn($arg): bool => $arg->name?->name === $paramName,
        );
        $arg = $candidates->first();

        if ($arg) {
            return $arg;
        }

        foreach ($this->parsed->getParamTagValues() as $index => $arg) {
            if ($arg->parameterName === $node->parameterName) {
                return $this->referenceNode->getArgs()[$index] ?? null;
            }
        }

        return null;
    }
}
