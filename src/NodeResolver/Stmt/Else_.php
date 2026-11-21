<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\NodeResolver\Shared\CapturesConditionalChangesTrait;
use PhpParser\Node;
use PhpParser\NodeAbstract;

/**
 * Resolves else_ nodes to types.
 */
class Else_ extends AbstractResolver
{
    use CapturesConditionalChangesTrait;

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\Else_ $node Node to resolve.
     * @return void
     */
    public function resolve(Node\Stmt\Else_ $node): void
    {
        $this->startCapturing($node);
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
