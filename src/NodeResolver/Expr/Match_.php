<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\CapturesConditionalChangesTrait;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves match_ nodes to types.
 */
class Match_ extends AbstractResolver
{
    use CapturesConditionalChangesTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\Match_ $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\Match_ $node): mixed
    {
        $this->scope->startConditionAnalysis();
        $this->from($node->cond);
        $this->scope->endConditionAnalysis();

        $armTypes = [];

        foreach ($node->arms as $arm) {
            foreach ($arm->conds ?? [] as $cond) {
                $this->scope->startConditionAnalysis();
                $this->from($cond);
                $this->scope->endConditionAnalysis();
            }

            $this->startCapturing($arm);
            $armTypes[] = $this->from($arm->body);
            $this->capture($arm);
        }

        return Type::union(...$armTypes);
    }
}
