<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\PhpDoc;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\TemplateTagType;
use PHPStan\PhpDocParser\Ast;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;

/**
 * Resolves template tag value doc block nodes to types.
 */
class TemplateTagValueNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\PhpDoc\TemplateTagValueNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\PhpDoc\TemplateTagValueNode $node): mixed
    {
        return new TemplateTagType(
            $node->name,
            $node->bound instanceof TypeNode ? $this->from($node->bound) : null,
            $node->default instanceof TypeNode ? $this->from($node->default) : null,
            $node->lowerBound instanceof TypeNode ? $this->from($node->lowerBound) : null,
            $node->description,
        );
    }
}
