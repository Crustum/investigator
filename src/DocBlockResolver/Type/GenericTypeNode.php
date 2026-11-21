<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\MultiType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\TemplateTagType;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves generic type doc block nodes to types.
 */
class GenericTypeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\GenericTypeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\GenericTypeNode $node): mixed
    {
        $genericTypes = array_map(
            fn($type): mixed => $this->resolveGeneric($this->from($type)),
            $node->genericTypes,
        );

        $typeName = $node->type instanceof Ast\Type\IdentifierTypeNode ? $node->type->name : null;

        switch ($typeName) {
            case 'array':
            case 'non-empty-array':
            case 'non-empty-list':
                $baseType = array_shift($genericTypes);

                $baseType ??= Type::mixed();

                return Type::arrayShape($baseType, Type::union(...$genericTypes));
            case 'list':
                return Type::arrayShape(Type::int(), Type::union(...$genericTypes));
            case 'class-string':
                return Type::union(...array_map(fn($t): mixed => $t === null ? null : $this->resolveClassStringType($t), $genericTypes));
            case 'array-key':
            case 'object':
                return Type::union(...$genericTypes);
            case 'iterable':
                return $this->handleIterableType($node, $genericTypes);
            case 'int':
            case 'positive-int':
            case 'negative-int':
            case 'non-negative-int':
            case 'non-positive-int':
                return Type::int();
            default:
                return $this->handleUnknownType($node);
        }
    }

    /**
     * Resolve generic.
     *
     * @param \Crustum\Investigator\Type\Contract\Type|null $type Type to resolve.
     * @return mixed
     */
    protected function resolveGeneric(?TypeContract $type): mixed
    {
        if (!$type instanceof TypeContract) {
            return Type::mixed();
        }

        if (! $type instanceof StringType) {
            return $type;
        }

        foreach ($this->scope->getTemplateTags() as $templateTag) {
            if ($templateTag->name === $type->value) {
                return $templateTag->bound;
            }
        }

        return $type;
    }

    /**
     * Resolve class string type.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to resolve.
     * @return mixed
     */
    protected function resolveClassStringType(TypeContract $type): mixed
    {
        if ($type instanceof MultiType) {
            return Type::intersection(...array_map($this->resolveClassStringType(...), $type->getTypes()));
        }

        if (! property_exists($type, 'value')) {
            return Type::mixed();
        }

        return new ClassType($this->scope->getUse($type->value));
    }

    /**
     * Handle iterable type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\GenericTypeNode $node Node to resolve.
     * @param array<mixed> $genericTypes Generic types.
     * @return mixed
     */
    protected function handleIterableType(Ast\Type\GenericTypeNode $node, array $genericTypes): mixed
    {
        $tags = [];

        foreach ($node->genericTypes as $index => $tag) {
            $templateTag = property_exists($tag, 'name') ? $this->scope->getTemplateTag($tag->name) : null;

            if ($templateTag instanceof TemplateTagType) {
                $tags[] = $templateTag;
            } else {
                $tags[] = $genericTypes[$index];
            }
        }

        return Type::arrayShape($tags[0] ?? Type::mixed(), $tags[1] ?? Type::mixed());
    }

    /**
     * Handle unknown type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\GenericTypeNode $node Node to resolve.
     * @return mixed
     */
    protected function handleUnknownType(Ast\Type\GenericTypeNode $node): mixed
    {
        if ($node->type instanceof Ast\Type\IdentifierTypeNode) {
            $type = $this->from($node->type);

            if ($type instanceof ClassType) {
                return $type->setGenericTypes(array_map($this->from(...), $node->genericTypes));
            }

            if ($type instanceof ArrayShapeType) {
                return $type;
            }

            return null;
        }

        return null;
    }
}
