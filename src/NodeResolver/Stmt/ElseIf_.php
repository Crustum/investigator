<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\CapturesConditionalChangesTrait;
use PhpParser\Node;
use PhpParser\NodeAbstract;

/**
 * Resolves else if_ nodes to types.
 */
class ElseIf_ extends AbstractResolver
{
    use CapturesConditionalChangesTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\ElseIf_ $node Node to resolve.
     * @return void
     */
    public function resolve(Node\Stmt\ElseIf_ $node): void
    {
        $this->startCapturing($node);

        $this->scope->startConditionAnalysis();
        $this->from($node->cond);
        $this->scope->endConditionAnalysis();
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
