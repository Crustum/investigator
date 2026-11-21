<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Shared;

use PhpParser\NodeAbstract;

/**
 * Captures scope changes inside conditionals for later merging.
 */
trait CapturesConditionalChangesTrait
{
    /**
     * Start capturing.
     *
     * @param \PhpParser\NodeAbstract $node Node to resolve.
     * @return void
     */
    protected function startCapturing(NodeAbstract $node): void
    {
        $this->scope->state()->startSnapshot($node);
    }

    /**
     * Capture.
     *
     * @param \PhpParser\NodeAbstract $node Node to resolve.
     * @return void
     */
    protected function capture(NodeAbstract $node): void
    {
        $this->scope->state()->endSnapshotAndCapture($node);
    }
}
