<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\PropertyResult;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\ResolvesIgnoreMarkersTrait;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Type;
use PhpParser\Comment\Doc;
use PhpParser\Node;

/**
 * Resolves property nodes to types.
 */
class Property extends AbstractResolver
{
    use ResolvesIgnoreMarkersTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Property $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\Property $node): mixed
    {
        foreach ($node->props as $prop) {
            $types = [];
            $docComment = $node->getDocComment();

            if ($docComment instanceof Doc) {
                $docType = $this->docBlockParser->parseVar($docComment->getText());

                if ($docType instanceof TypeContract) {
                    $types[] = $docType;
                }
            }

            if ($node->type) {
                $types[] = $this->from($node->type);
            }

            if ($types === [] && $prop->default) {
                $types[] = $this->from($prop->default);
            }

            $unionType = Type::union(...$types);

            $this->scope->state()->add(
                $prop,
                $unionType,
            );

            $result = $this->scope->result();

            if (! $result instanceof ClassLikeResult) {
                continue;
            }

            $result->addProperty(
                new PropertyResult(
                    name: $prop->name->name,
                    type: $unionType,
                    visibility: match (true) {
                        $node->isProtected() => 'protected',
                        $node->isPrivate() => 'private',
                        default => 'public',
                    },
                    fromDocBlock: $docComment instanceof Doc,
                    ignore: $this->ignoreMarker($node),
                ),
            );
        }

        return null;
    }
}
