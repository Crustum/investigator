<?php
declare(strict_types=1);

namespace Crustum\Investigator\Support;

use PhpParser\NodeAbstract;

/**
 * A synthetic parser node carrying explicit line and token positions.
 */
class ShimmedNode extends NodeAbstract
{
    /**
     * @param int $line Start line
     * @param int $tokenPos Start token position
     * @param int $endLine End line
     * @param int $endTokenPos End token position
     * @param int|null $terminatedAt Line the state terminates at, if any
     */
    public function __construct(
        protected int $line,
        protected int $tokenPos,
        protected int $endLine,
        protected int $endTokenPos,
        protected ?int $terminatedAt = null,
    ) {
    }

    /**
     * Read the start line.
     *
     * @return int
     */
    public function getStartLine(): int
    {
        return $this->line;
    }

    /**
     * Read the start token position.
     *
     * @return int
     */
    public function getStartTokenPos(): int
    {
        return $this->tokenPos;
    }

    /**
     * Read the end line.
     *
     * @return int
     */
    public function getEndLine(): int
    {
        return $this->endLine;
    }

    /**
     * Read the end token position.
     *
     * @return int
     */
    public function getEndTokenPos(): int
    {
        return $this->endTokenPos;
    }

    /**
     * Read the node type name.
     *
     * @return string
     */
    public function getType(): string
    {
        return 'NodeAbstract';
    }

    /**
     * Read the sub node names.
     *
     * @return array<string>
     */
    public function getSubNodeNames(): array
    {
        return [];
    }

    /**
     * Read the line the state terminates at, if any.
     *
     * @return int|null
     */
    public function terminatedAt(): ?int
    {
        return $this->terminatedAt;
    }

    /**
     * Create an empty node at position zero.
     *
     * @return self
     */
    public static function empty(): self
    {
        return new self(0, 0, 0, 0);
    }
}
