<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ResolvesIgnoreMarkersTrait;
use Crustum\Investigator\Result\VariableState;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\BoolType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\FloatType;
use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\NullType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Expr;

/**
 * Resolves array_ nodes to types.
 */
class Array_ extends AbstractResolver
{
    use ResolvesIgnoreMarkersTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Array_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Array_ $node): mixed
    {
        if ($this->isListArray($node)) {
            return $this->resolveListArray($node);
        }

        return $this->resolveKeyedArray($node);
    }

    /**
     * Is list array.
     *
     * @param \PhpParser\Node\Expr\Array_ $node Node to resolve.
     * @return bool
     */
    protected function isListArray(Node\Expr\Array_ $node): bool
    {
        foreach ($node->items as $item) {
            if ($item->unpack) {
                $spreadValue = $this->reflector->preferReturnedLiteral($item->value, $this->from($item->value));

                if ($spreadValue instanceof ArrayType && ! $spreadValue->isList()) {
                    return false;
                }

                continue;
            }

            if ($item->key !== null) {
                return false;
            }
        }

        return true;
    }

    /**
     * Resolve list array.
     *
     * @param \PhpParser\Node\Expr\Array_ $node Node to resolve.
     * @return mixed
     */
    protected function resolveListArray(Node\Expr\Array_ $node): mixed
    {
        $result = [];
        $ignored = $this->ignoredArrayItems($node);

        foreach ($node->items as $index => $item) {
            if (isset($ignored[$index])) {
                continue;
            }

            if ($item->unpack) {
                $spreadValue = $this->reflector->preferReturnedLiteral($item->value, $this->from($item->value));

                if ($spreadValue instanceof ArrayType) {
                    foreach ($spreadValue->value as $value) {
                        $result[] = $value;
                    }
                }

                continue;
            }

            $result[] = $this->resolveItemValue($item);
        }

        return Type::array($result);
    }

    /**
     * Resolve keyed array.
     *
     * @param \PhpParser\Node\Expr\Array_ $node Node to resolve.
     * @return mixed
     */
    protected function resolveKeyedArray(Node\Expr\Array_ $node): mixed
    {
        $result = [];
        $ignored = $this->ignoredArrayItems($node);

        foreach ($node->items as $index => $item) {
            if (isset($ignored[$index])) {
                continue;
            }

            if ($item->unpack) {
                $spreadValue = $this->reflector->preferReturnedLiteral($item->value, $this->from($item->value));

                if ($spreadValue instanceof ArrayType) {
                    foreach ($spreadValue->value as $key => $value) {
                        $result[$key] = $value;
                    }
                }

                continue;
            }

            $value = $this->resolveItemValue($item);
            $key = $this->resolveArrayKey($item);

            if ($key === null) {
                $result[] = $value;

                continue;
            }

            $result[$key] = $value;
        }

        return Type::array($result);
    }

    /**
     * Resolve item value.
     *
     * @param \PhpParser\Node\ArrayItem $item Item.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function resolveItemValue(Node\ArrayItem $item): TypeContract
    {
        $comment = $item->getDocComment();

        if ($comment instanceof Doc) {
            $type = $this->docBlockParser->parseVar($comment->getText());

            if ($type instanceof TypeContract) {
                return $type;
            }
        }

        $type = $this->from($item->value);

        return match (true) {
            $type instanceof VariableState => $type->type(),
            $type instanceof TypeContract => $type,
            default => Type::mixed(),
        };
    }

    /**
     * Resolve an array item key to an int|string, or null when it is implicit or unresolvable.
     *
     * A null return appends the value instead of using null as an offset,
     * which is deprecated as of PHP 8.5.
     *
     * @param \PhpParser\Node\ArrayItem $item Item.
     * @return string|int|null
     */
    protected function resolveArrayKey(Node\ArrayItem $item): int|string|null
    {
        $key = $item->key;

        if (!$key instanceof Expr) {
            return null;
        }

        if ($key instanceof Node\Scalar\String_) {
            return $key->value;
        }

        if ($key instanceof Node\Scalar\Int_) {
            return $key->value;
        }

        if ($key instanceof Node\Scalar\Float_) {
            return (int)$key->value;
        }

        if ($key instanceof Node\Expr\ConstFetch) {
            $name = strtolower($key->name->toString());

            if ($name === 'null') {
                return '';
            }

            if ($name === 'true') {
                return 1;
            }

            if ($name === 'false') {
                return 0;
            }
        }

        $resolved = $this->from($key);

        if ($resolved instanceof VariableState) {
            $resolved = $resolved->type();
        }

        if ($resolved instanceof IntType && $resolved->value !== null) {
            return $resolved->value;
        }

        if ($resolved instanceof StringType && $resolved->value !== null) {
            return $resolved->value;
        }

        if ($resolved instanceof BoolType && $resolved->value !== null) {
            return $resolved->value ? 1 : 0;
        }

        if ($resolved instanceof FloatType && $resolved->value !== null) {
            return (int)$resolved->value;
        }

        if ($resolved instanceof NullType) {
            return '';
        }

        return null;
    }
}
