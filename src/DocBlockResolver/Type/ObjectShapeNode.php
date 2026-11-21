<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves object shape doc block nodes to types.
 */
class ObjectShapeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\ObjectShapeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\ObjectShapeNode $node): mixed
    {
        $items = [];

        foreach ($node->items as $item) {
            [$key, $value] = $this->resolveItem($item);

            if ($key === null) {
                $items[] = $value;
            } else {
                $items[$key->value] = $value;
            }
        }

        return Type::array($items);
    }

    /**
     * Resolve item.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\ObjectShapeItemNode $item Item to resolve.
     * @return mixed
     */
    protected function resolveItem(Ast\Type\ObjectShapeItemNode $item): mixed
    {
        $key = $this->from($item->keyName);
        $value = $this->from($item->valueType);

        if ($item->optional) {
            $value = $key ? $key->optional() : $value->optional();
        }

        return [$key, $value];
    }
}
