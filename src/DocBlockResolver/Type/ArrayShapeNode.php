<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves array shape doc block nodes to types.
 */
class ArrayShapeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\ArrayShapeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\ArrayShapeNode $node): mixed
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
     * @param \PHPStan\PhpDocParser\Ast\Type\ArrayShapeItemNode $item Item to resolve.
     * @return mixed
     */
    protected function resolveItem(Ast\Type\ArrayShapeItemNode $item): mixed
    {
        $key = $item->keyName ? $this->from($item->keyName) : null;
        $value = $this->from($item->valueType);

        if ($item->optional) {
            $value = $key ? $key->optional() : $value->optional();
        }

        return [$key, $value];
    }
}
