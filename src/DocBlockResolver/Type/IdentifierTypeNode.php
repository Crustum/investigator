<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver\Type;

use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Type;
use PHPStan\PhpDocParser\Ast;

/**
 * Resolves identifier type doc block nodes to types.
 */
class IdentifierTypeNode extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PHPStan\PhpDocParser\Ast\Type\IdentifierTypeNode $node Node to resolve.
     * @return mixed
     */
    public function resolve(Ast\Type\IdentifierTypeNode $node): mixed
    {
        $name = $node->name;

        foreach ($this->scope->getTemplateTags() as $templateTag) {
            if ($templateTag->name === $name) {
                return $templateTag->bound;
            }
        }

        return $this->pseudoType($name) ?? Type::from($this->scope->getUse($name));
    }

    /**
     * Resolve a pseudo-type name to the type it describes.
     *
     * Type::from() reads any name it doesn't know as a string literal, which
     * would turn PHPDoc pseudo-types into the literal of their own name. A
     * class name can't contain a hyphen, so a hyphenated name that is not
     * modelled here resolves to mixed.
     *
     * @param string $name Type name.
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    protected function pseudoType(string $name): ?TypeContract
    {
        return match ($name) {
            'array-key' => Type::union(Type::int(), Type::string()),
            'positive-int',
            'negative-int',
            'non-positive-int',
            'non-negative-int',
            'non-zero-int' => Type::int(),
            'non-empty-string',
            'non-falsy-string',
            'truthy-string',
            'numeric-string',
            'literal-string',
            'non-empty-literal-string',
            'lowercase-string',
            'non-empty-lowercase-string',
            'uppercase-string',
            'non-empty-uppercase-string',
            'callable-string',
            'class-string',
            'interface-string',
            'trait-string',
            'enum-string' => Type::string(),
            'double' => Type::float(),
            'boolean' => Type::bool(),
            'number' => Type::number(),
            'numeric' => Type::union(Type::int(), Type::float(), Type::string()),
            'scalar' => Type::union(Type::int(), Type::float(), Type::string(), Type::bool()),
            'list', 'non-empty-list' => Type::arrayShape(Type::int(), Type::mixed()),
            'non-empty-array' => Type::from('array'),
            'never', 'never-return', 'never-returns', 'no-return' => Type::never(),
            default => str_contains($name, '-') ? Type::mixed() : null,
        };
    }
}
