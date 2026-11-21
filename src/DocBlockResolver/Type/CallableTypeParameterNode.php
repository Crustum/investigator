<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\TemplateTagType;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves callable type parameter doc block nodes to types.
 */
class CallableTypeParameterNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\CallableTypeParameterNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\CallableTypeParameterNode $node): mixed
    {
        if (! property_exists($node->type, 'name')) {
            return Type::callable([], $this->from($node->type));
        }

        $templateTag = $this->scope->getTemplateTag($node->type->name);

        if ($templateTag instanceof TemplateTagType) {
            return $templateTag;
        }

        return Type::callable([], $this->from($node->type));
    }
}
