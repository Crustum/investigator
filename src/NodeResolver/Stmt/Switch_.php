<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\CapturesConditionalChangesTrait;
use PhpParser\Node;

/**
 * Resolves switch_ nodes to types.
 */
class Switch_ extends AbstractResolver
{
    use CapturesConditionalChangesTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Switch_ $node Node to resolve.
     * @return void
     */
    public function resolve(Node\Stmt\Switch_ $node): void
    {
        $this->scope->startConditionAnalysis();
        $this->from($node->cond);
        $this->scope->endConditionAnalysis();

        $currentConditions = [];

        foreach ($node->cases as $case) {
            if ($case->cond !== null) {
                $this->scope->startConditionAnalysis();
                $currentConditions[] = $this->from($case->cond);
                $this->scope->endConditionAnalysis();
            }

            if (count($case->stmts) === 0) {
                continue;
            }

            $this->startCapturing($case);

            foreach ($case->stmts as $stmt) {
                $this->from($stmt);
            }

            $this->capture($case);
        }
    }
}
