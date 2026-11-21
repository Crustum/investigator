<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Trait\LazilyLoadsDependenciesTrait;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves include_ nodes to types.
 */
class Include_ extends AbstractResolver
{
    use LazilyLoadsDependenciesTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Include_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Include_ $node): mixed
    {
        $result = $this->from($node->expr);

        if (! Type::is($result, StringType::class)) {
            return Type::mixed();
        }

        if (is_null($result->value) || ! file_exists($result->value)) {
            return Type::mixed();
        }

        $analyzer = $this->getAnalyzer()->analyze($result->value);
        $types = array_map(fn(array $return): TypeContract => $return['type'], $analyzer->analyzed()->returnTypes());

        return Type::union(...$types);
    }
}
