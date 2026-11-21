<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type;

use Crustum\Investigator\Type\Contract\CollapsibleType;
use Crustum\Investigator\Type\Contract\MultiType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use function Cake\Collection\collection;

/**
 * A resolved union of member types.
 */
class UnionType extends AbstractType implements CollapsibleType, MultiType, TypeContract
{
    /**
     * @param array<array-key, \Crustum\Investigator\Type\Contract\Type> $types Member types
     */
    public function __construct(public readonly array $types = [])
    {
    }

    /**
     * Read the member types.
     *
     * @return array<\Crustum\Investigator\Type\Contract\Type>
     */
    public function getTypes(): array
    {
        return $this->types;
    }

    /**
     * Collapse the union by merging compatible members.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public function collapse(): TypeContract
    {
        $groups = [];

        foreach ($this->types as $type) {
            $groups[$type::class] ??= [];
            $groups[$type::class][] = $type;
        }

        /** @var \Cake\Collection\CollectionInterface<string, \Crustum\Investigator\Type\Contract\Type> $collapsed */
        $collapsed = collection($groups)->map(
            fn(array $types, string $class): TypeContract => $this->collapseType($types, $class),
        );

        return Type::union(...$collapsed->toList());
    }

    /**
     * Collapse one group of members sharing a class.
     *
     * @param array<array-key, \Crustum\Investigator\Type\Contract\Type> $types Group members
     * @param string $class Member class
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function collapseType(array $types, string $class): TypeContract
    {
        if ($class === ArrayType::class) {
            return $this->collapseArrayType($types);
        }

        return Type::union(...$types);
    }

    /**
     * Collapse a group of array members by shared keys.
     *
     * @param array<array-key, \Crustum\Investigator\Type\Contract\Type> $types Array members
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function collapseArrayType(array $types): TypeContract
    {
        $arrays = [];

        foreach ($types as $type) {
            if ($type instanceof ArrayType) {
                $arrays[] = $type;
            }
        }

        /** @var \Cake\Collection\CollectionInterface<int, list<array-key>> $dataKeys */
        $dataKeys = collection($arrays)->map(fn(ArrayType $type): array => array_keys($type->value));

        $keyLists = $dataKeys->toList();
        $requiredKeys = $keyLists === [] ? [] : array_values(array_intersect(...$keyLists));

        $newData = [];

        foreach ($arrays as $type) {
            foreach ($type->value as $key => $value) {
                if (!$value instanceof TypeContract) {
                    continue;
                }

                $value = (clone $value)->required(in_array($key, $requiredKeys));

                $newData[$key] ??= [];
                $newData[$key][] = $value;
            }
        }

        foreach ($newData as $key => $value) {
            $newData[$key] = Type::union(...$value);
        }

        return Type::array($newData);
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return (string)json_encode($this->types);
    }
}
