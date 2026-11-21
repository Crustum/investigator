<?php
declare(strict_types=1);

namespace Crustum\Investigator\Result;

use Crustum\Investigator\Type\Contract\Type;
use PhpParser\NodeAbstract;

/**
 * A type recorded at a position in the analyzed code.
 */
class VariableState
{
    /**
     * @var bool
     */
    protected bool $nonTerminable = false;

    /**
     * @var string|null
     */
    protected ?string $references = null;

    /**
     * @var bool
     */
    protected bool $byRef = false;

    /**
     * @param \Crustum\Investigator\Type\Contract\Type $type Recorded type
     * @param int $startLine Start line
     * @param int $startTokenPos Start token position
     * @param int $endLine End line
     * @param int $endTokenPos End token position
     * @param int|null $terminatedAt Line the state terminates at, if any
     * @param bool $fromDocBlock Whether the type came from a doc block
     */
    public function __construct(
        protected Type $type,
        protected int $startLine,
        protected int $startTokenPos,
        protected int $endLine,
        protected int $endTokenPos,
        protected ?int $terminatedAt = null,
        protected bool $fromDocBlock = false,
    ) {
    }

    /**
     * Whether two states share a position.
     *
     * @param self $a First state
     * @param self $b Second state
     * @return bool
     */
    public static function isSame(self $a, self $b): bool
    {
        return $a->startLine() === $b->startLine()
            && $a->startTokenPos() === $b->startTokenPos()
            && $a->endLine() === $b->endLine()
            && $a->endTokenPos() === $b->endTokenPos();
    }

    /**
     * Create a state for a parser node.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Recorded type
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @param bool $fromDocBlock Whether the type came from a doc block
     * @return self
     */
    public static function fromNode(Type $type, NodeAbstract $node, bool $fromDocBlock = false): self
    {
        return new self(
            $type,
            $node->getStartLine(),
            $node->getStartTokenPos(),
            $node->getEndLine(),
            $node->getEndTokenPos(),
            null,
            $fromDocBlock,
        );
    }

    /**
     * Flag the state as assigned by reference.
     *
     * @param bool $byRef Whether the state is by reference
     * @return static
     */
    public function byRef(bool $byRef = true): self
    {
        $this->byRef = $byRef;

        return $this;
    }

    /**
     * Record the variable this state references.
     *
     * @param string $referenceVar Referenced variable name
     * @return void
     */
    public function addReference(string $referenceVar): void
    {
        $this->references = $referenceVar;
    }

    /**
     * Whether the state references a variable.
     *
     * @param string $toCheck Variable name to check
     * @return bool
     */
    public function references(string $toCheck): bool
    {
        return $this->references === $toCheck;
    }

    /**
     * Flag the state as never terminating.
     *
     * @return static
     */
    public function markNonTerminable(): self
    {
        $this->terminatedAt = null;
        $this->nonTerminable = true;

        return $this;
    }

    /**
     * Terminate the state at a line.
     *
     * @param int $line Terminating line
     * @return static
     */
    public function terminate(int $line): self
    {
        if ($this->nonTerminable) {
            return $this;
        }

        $this->terminatedAt = $line;

        return $this;
    }

    /**
     * Read the recorded type.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public function type(): Type
    {
        return $this->type;
    }

    /**
     * Read the start line.
     *
     * @return int
     */
    public function startLine(): int
    {
        return $this->startLine;
    }

    /**
     * Read the end line.
     *
     * @return int
     */
    public function endLine(): int
    {
        return $this->endLine;
    }

    /**
     * Read the start token position.
     *
     * @return int
     */
    public function startTokenPos(): int
    {
        return $this->startTokenPos;
    }

    /**
     * Read the end token position.
     *
     * @return int
     */
    public function endTokenPos(): int
    {
        return $this->endTokenPos;
    }

    /**
     * Read the terminating line, if any.
     *
     * @return int|null
     */
    public function terminatedAt(): ?int
    {
        return $this->terminatedAt;
    }

    /**
     * Whether the type came from a doc block.
     *
     * @return bool
     */
    public function isFromDocBlock(): bool
    {
        return $this->fromDocBlock;
    }

    /**
     * Whether the state is still valid after a line.
     *
     * @param int $line Line number to check
     * @return bool
     */
    public function isTerminatedAfter(int $line): bool
    {
        if ($this->terminatedAt === null) {
            return true;
        }

        return $this->terminatedAt >= $line;
    }

    /**
     * Describe the state as an array.
     *
     * @return array{type: \Crustum\Investigator\Type\Contract\Type, startLine: int, startTokenPos: int, endLine: int, endTokenPos: int, terminatedAt: int|null}
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'startLine' => $this->startLine,
            'startTokenPos' => $this->startTokenPos,
            'endLine' => $this->endLine,
            'endTokenPos' => $this->endTokenPos,
            'terminatedAt' => $this->terminatedAt,
        ];
    }
}
