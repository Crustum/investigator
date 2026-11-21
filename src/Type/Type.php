<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Result\VariableState;
use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Type\Contract\CollapsibleType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Throwable;

/**
 * Factory and algebra for resolved types.
 */
class Type
{
    /**
     * Create a mixed type.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function mixed(): TypeContract
    {
        return new MixedType();
    }

    /**
     * Create an array type from values, unwrapping recorded states.
     *
     * @param array<array-key, mixed> $value Array values
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function array(array $value): TypeContract
    {
        return new ArrayType(array_map(
            fn($v) => $v instanceof VariableState ? $v->type() : $v,
            $value,
        ));
    }

    /**
     * Collapse a collapsible type, passing other types through.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to collapse
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function collapse(TypeContract $type): TypeContract
    {
        if ($type instanceof CollapsibleType) {
            return $type->collapse();
        }

        return $type;
    }

    /**
     * Whether a type is one of the given classes or instances.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to check
     * @param \Crustum\Investigator\Type\Contract\Type|string ...$classes Class names or instances
     * @return bool
     */
    public static function is(TypeContract $type, string|TypeContract ...$classes): bool
    {
        foreach ($classes as $class) {
            if ($class instanceof TypeContract) {
                if ($type instanceof $class) {
                    return true;
                }
            } elseif ($type instanceof $class) {
                return true;
            }
        }

        return false;
    }

    /**
     * Create a string type, or a class type when the value names one.
     *
     * @param string|null $value String value
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function string(?string $value = null): TypeContract
    {
        try {
            if ($value !== null && Util::isClassOrInterface($value)) {
                return new ClassType($value);
            }
        } catch (Throwable) {
            return new StringType($value);
        }

        return new StringType($value);
    }

    /**
     * Read the value of a string or class type.
     *
     * @param \Crustum\Investigator\Type\Contract\Type|null $type Type to read
     * @return string|null
     */
    public static function stringValue(?TypeContract $type): ?string
    {
        if ($type instanceof StringType || $type instanceof ClassType) {
            return $type->value;
        }

        return null;
    }

    /**
     * Whether two types describe the same type.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type1 First type
     * @param \Crustum\Investigator\Type\Contract\Type $type2 Second type
     * @return bool
     */
    public static function isSame(TypeContract $type1, TypeContract $type2): bool
    {
        return $type1->toString() === $type2->toString();
    }

    /**
     * Create an integer type.
     *
     * @param int|null $value Integer value
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function int(?int $value = null): TypeContract
    {
        return new IntType($value);
    }

    /**
     * Create an object type.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function object(): TypeContract
    {
        return new ObjectType();
    }

    /**
     * Create a number type.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function number(): TypeContract
    {
        return new NumberType();
    }

    /**
     * Create a boolean type.
     *
     * @param bool|null $bool Boolean value
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function bool(?bool $bool = null): TypeContract
    {
        return new BoolType($bool);
    }

    /**
     * Create a callable type.
     *
     * @param array<array-key, mixed> $parameters Parameter types
     * @param \Crustum\Investigator\Type\Contract\Type|null $returnType Return type
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function callable(array $parameters, ?TypeContract $returnType = null): TypeContract
    {
        return new CallableType($parameters, $returnType);
    }

    /**
     * Create an array shape type.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $keyType Key type
     * @param \Crustum\Investigator\Type\Contract\Type $itemType Item type
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function arrayShape(TypeContract $keyType, TypeContract $itemType): TypeContract
    {
        return new ArrayShapeType($keyType, $itemType);
    }

    /**
     * Create a null type.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function null(): TypeContract
    {
        return new NullType();
    }

    /**
     * Create a never type.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function never(): TypeContract
    {
        return new NeverType();
    }

    /**
     * Create a float type.
     *
     * @param float|null $value Float value
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function float(?float $value = null): TypeContract
    {
        return new FloatType($value);
    }

    /**
     * Create a void type.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function void(): TypeContract
    {
        return new VoidType();
    }

    /**
     * Create a type from a plain PHP value.
     *
     * @param mixed $value Plain value
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function from(mixed $value): TypeContract
    {
        if ($value instanceof TypeContract) {
            return $value;
        }

        if ($value === null) {
            return self::null();
        }

        if (is_int($value)) {
            return self::int($value);
        }

        if (is_float($value)) {
            return self::float($value);
        }

        if (is_bool($value)) {
            return self::bool($value);
        }

        if ($value === 'callable') {
            return self::callable([]);
        }

        if (is_array($value)) {
            return self::array($value);
        }

        if (is_string($value)) {
            $result = match ($value) {
                'array' => self::array([]),
                'true' => self::bool(true),
                'false' => self::bool(false),
                'object', 'iterable' => self::arrayShape(self::mixed(), self::mixed()),
                'void' => self::void(),
                'mixed' => self::mixed(),
                'float' => self::float(),
                'int', 'integer' => self::int(),
                'string' => self::string(),
                'bool' => self::bool(),
                'null' => self::null(),
                default => null,
            };

            return $result ?? self::string($value);
        }

        return self::mixed();
    }

    /**
     * Flatten nested unions, dropping empty members and unwrapping variable states.
     *
     * @param array<array-key, \Crustum\Investigator\Type\Contract\Type|\Crustum\Investigator\Result\VariableState|null> $args Types to flatten
     * @param list<\Crustum\Investigator\Type\Contract\Type> $types Flattened types
     * @return void
     */
    protected static function flattenUnion(array $args, array &$types): void
    {
        foreach ($args as $type) {
            if ($type instanceof UnionType) {
                self::flattenUnion($type->types, $types);

                continue;
            }

            if (!$type) {
                continue;
            }

            $types[] = $type instanceof VariableState ? $type->type() : $type;
        }
    }

    /**
     * Create a union of the given members.
     *
     * Null is carried by marking the other members nullable. The members belong
     * to whoever passed them in, and one of them may be the type recorded for
     * a property or a return, so they are copied before the flag is set rather
     * than marked in place. With a single member there is nothing to
     * de-duplicate or compare, so stringification is skipped.
     *
     * @param \Crustum\Investigator\Type\Contract\Type|\Crustum\Investigator\Result\VariableState|null ...$args Union members
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function union(TypeContract|VariableState|null ...$args): TypeContract
    {
        $types = [];

        self::flattenUnion($args, $types);

        if ($types === []) {
            return self::mixed();
        }

        if (count($types) === 1) {
            return $types[0] instanceof MixedType || $types[0] instanceof NullType
                ? self::mixed()
                : $types[0];
        }

        $unique = [];
        $seen = [];
        $hasNull = false;

        foreach ($types as $type) {
            $key = $type->toString();

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $unique[] = $type;
            $hasNull = $hasNull || $type instanceof NullType;
        }

        if ($hasNull) {
            $nullable = [];

            foreach ($unique as $type) {
                if (!$type instanceof NullType) {
                    $nullable[] = $type->isNullable() ? $type : (clone $type)->nullable();
                }
            }

            $unique = $nullable;
        }

        $remaining = [];

        foreach ($unique as $type) {
            if ($type instanceof MixedType) {
                continue;
            }

            foreach ($unique as $other) {
                if ($type !== $other && $other->isMoreSpecificThan($type)) {
                    continue 2;
                }
            }

            $remaining[] = $type;
        }

        return match (count($remaining)) {
            0 => self::mixed(),
            1 => $remaining[0],
            default => new UnionType($remaining),
        };
    }

    /**
     * Create an intersection of the given members.
     *
     * @param \Crustum\Investigator\Type\Contract\Type ...$args Intersection members
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public static function intersection(TypeContract ...$args): TypeContract
    {
        if (count($args) === 1) {
            return $args[0];
        }

        return new IntersectionType($args);
    }
}
