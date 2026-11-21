<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analysis;

use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Type;
use Crustum\Investigator\Type\UnionType;
use PhpParser\NodeAbstract;

/**
 * A condition narrowing a type along one branch of the analyzed code.
 */
class Condition
{
    /**
     * @var callable|null
     */
    protected $falseCallback;

    /**
     * @var callable|null
     */
    protected $trueCallback;

    /**
     * @var bool
     */
    protected bool $currentState = true;

    /**
     * @param \PhpParser\NodeAbstract $node Node carrying the condition
     * @param \Crustum\Investigator\Type\Contract\Type $type Narrowed type
     */
    public function __construct(
        public readonly NodeAbstract $node,
        public TypeContract $type,
    ) {
    }

    /**
     * Create a condition for a node and type.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the condition
     * @param \Crustum\Investigator\Type\Contract\Type $type Narrowed type
     * @return self
     */
    public static function from(NodeAbstract $node, TypeContract $type): self
    {
        return new self($node, $type);
    }

    /**
     * Run a callback when the condition does not hold.
     *
     * @param callable $callback Callback receiving the condition
     * @return static
     */
    public function whenFalse(callable $callback): self
    {
        $this->falseCallback = $callback;

        return $this;
    }

    /**
     * Run a callback when the condition holds.
     *
     * @param callable $callback Callback receiving the condition and type
     * @return static
     */
    public function whenTrue(callable $callback): self
    {
        $this->trueCallback = $callback;

        return $this;
    }

    /**
     * Flip the branch the condition applies.
     *
     * @return static
     */
    public function toggle(): self
    {
        $this->currentState = !$this->currentState;

        return $this;
    }

    /**
     * Apply the true branch.
     *
     * @return static
     */
    public function makeTrue(): self
    {
        $this->currentState = true;

        return $this;
    }

    /**
     * Apply the false branch.
     *
     * @return static
     */
    public function makeFalse(): self
    {
        $this->currentState = false;

        return $this;
    }

    /**
     * Whether any branch callback is registered.
     *
     * @return bool
     */
    public function hasConditions(): bool
    {
        return $this->trueCallback !== null || $this->falseCallback !== null;
    }

    /**
     * Narrow the type to the given one.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to narrow to
     * @return static
     */
    public function setType(TypeContract $type): self
    {
        if ($this->type instanceof UnionType) {
            $newType = array_filter(
                $this->type->types,
                fn($t): bool => Type::is($t, $type),
            )[0] ?? $type;
        } else {
            $newType = Type::is($this->type, $type) ? $this->type : $type;
        }

        $this->type = $newType;

        return $this;
    }

    /**
     * Remove a type from the narrowed union.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to remove
     * @return static
     */
    public function removeType(TypeContract $type): self
    {
        if ($this->type instanceof UnionType) {
            $newType = Type::union(...array_filter(
                $this->type->types,
                fn($t): bool => !Type::is($t, $type),
            ));
        } else {
            $newType = Type::is($this->type, $type) ? Type::mixed() : $this->type;
        }

        $this->type = $newType;

        return $this;
    }

    /**
     * Apply the active branch and return the narrowed type.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public function apply(): TypeContract
    {
        if ($this->currentState) {
            $this->applyTrue();
        } else {
            $this->applyFalse();
        }

        return $this->type;
    }

    /**
     * Run the true branch callback.
     *
     * @return void
     */
    protected function applyTrue(): void
    {
        if ($this->trueCallback) {
            ($this->trueCallback)($this, $this->type);
        }
    }

    /**
     * Run the false branch callback.
     *
     * @return void
     */
    protected function applyFalse(): void
    {
        if ($this->falseCallback) {
            ($this->falseCallback)($this, $this->type);
        }
    }
}
