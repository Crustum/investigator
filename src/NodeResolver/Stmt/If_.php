<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\CapturesConditionalChangesTrait;
use PhpParser\Node;
use PhpParser\NodeAbstract;
use Throwable;

/**
 * Resolves if_ nodes to types.
 */
class If_ extends AbstractResolver
{
    use CapturesConditionalChangesTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\If_ $node Node to resolve.
     * @return void
     */
    public function resolve(Node\Stmt\If_ $node): void
    {
        try {
            $this->startCapturing($node);

            $this->scope->startConditionAnalysis();
            $this->from($node->cond);
            $this->scope->endConditionAnalysis();
        } catch (Throwable) {
            $this->scope->endConditionAnalysis();
        }
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\If_ $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Stmt\If_ $node): mixed
    {
        return null;
    }

    /**
     * On exit.
     *
     * @param \PhpParser\NodeAbstract $node Node to resolve.
     * @return void
     */
    public function onExit(NodeAbstract $node): void
    {
        $this->capture($node);
    }
}
