<?php
declare(strict_types=1);

namespace Crustum\Investigator\Result;

use Cake\Utility\Hash;
use Crustum\Investigator\Debug\Debug;
use Crustum\Investigator\Support\ShimmedNode;
use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\IntType;
use Crustum\Investigator\Type\MixedType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type;
use Crustum\Investigator\Type\UnionType;
use InvalidArgumentException;
use PhpParser\NodeAbstract;
use Throwable;

/**
 * Tracks the recorded states of variables or properties within one tracker.
 */
class StateTrackerItem
{
    /**
     * @var array<string, list<\Crustum\Investigator\Result\VariableState>>
     */
    protected array $variables = [];

    /**
     * @var array<string, array<string, list<\Crustum\Investigator\Result\VariableState>>>
     */
    protected array $snapshots = [];

    /**
     * @var list<string>
     */
    protected array $activeSnapshots = [];

    /**
     * @var array<string, array{line: int, tokenPos: int}>
     */
    protected array $activeSnapshotPositions = [];

    /**
     * Record a state for a name at a node position.
     *
     * @param string $name Variable or property name
     * @param \Crustum\Investigator\Type\Contract\Type $type Recorded type
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @param bool $fromDocBlock Whether the type came from a doc block
     * @return \Crustum\Investigator\Result\VariableState
     */
    public function add(string $name, TypeContract $type, NodeAbstract $node, bool $fromDocBlock = false): VariableState
    {
        $variableState = VariableState::fromNode($type, $node, $fromDocBlock);

        if (property_exists($node, 'byRef')) {
            $variableState->byRef($node->byRef);
        }

        $this->updateSnapshotOrVariable($name, $variableState);

        return $variableState;
    }

    /**
     * Read the key of the active snapshot, if any.
     *
     * @return string|null
     */
    public function getActiveSnapshotKey(): ?string
    {
        return $this->activeSnapshots[count($this->activeSnapshots) - 1] ?? null;
    }

    /**
     * Read every recorded state keyed by name.
     *
     * @return array<string, list<\Crustum\Investigator\Result\VariableState>>
     */
    public function variables(): array
    {
        return $this->variables;
    }

    /**
     * Record a state for a name at explicit positions.
     *
     * @param string $name Variable or property name
     * @param \Crustum\Investigator\Type\Contract\Type $type Recorded type
     * @param int $line Start line
     * @param int $tokenPos Start token position
     * @param int $endLine End line
     * @param int $endTokenPos End token position
     * @param int|null $terminatedAt Line the state terminates at, if any
     * @return void
     */
    public function addManually(
        string $name,
        TypeContract $type,
        int $line,
        int $tokenPos,
        int $endLine,
        int $endTokenPos,
        ?int $terminatedAt = null,
    ): void {
        $this->add($name, $type, new ShimmedNode($line, $tokenPos, $endLine, $endTokenPos, $terminatedAt));
    }

    /**
     * Read the state attributes for a type at a node position.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Recorded type
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return \Crustum\Investigator\Result\VariableState
     */
    protected function getAttributes(TypeContract $type, NodeAbstract $node): VariableState
    {
        $state = VariableState::fromNode($type, $node);

        if ($node instanceof ShimmedNode && $node->terminatedAt() !== null) {
            $state->terminate($node->terminatedAt());
        }

        return $state;
    }

    /**
     * Narrow the recorded type of a name at a node position.
     *
     * @param string $name Variable or property name
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to narrow to
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return void
     */
    public function narrow(string $name, TypeContract $type, NodeAbstract $node): void
    {
        $currentType = $this->getAtLine($name, $node)?->type();

        if ($currentType instanceof TypeContract && Type::is($currentType, $type)) {
            return;
        }

        if ($currentType instanceof UnionType) {
            $newType = array_filter(
                $currentType->types,
                fn($t): bool => Type::is($t, $type::class),
            )[0] ?? Type::from($type);
        } else {
            $newType = Type::from($type);
        }

        $this->add($name, $newType, $node);
    }

    /**
     * Record a name as null at a node position.
     *
     * @param string $name Variable or property name
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return void
     */
    public function unset(string $name, NodeAbstract $node): void
    {
        $this->add($name, Type::null(), $node);
    }

    /**
     * Record an array key of a name as null.
     *
     * @param string $name Variable or property name
     * @param array<array-key, mixed>|string $key Array key path
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return void
     */
    public function unsetArrayKey(string $name, string|array $key, NodeAbstract $node): void
    {
        $this->updateArrayKey($name, $key, Type::null(), $node);
    }

    /**
     * Remove a type from a name at a node position.
     *
     * @param string $name Variable or property name
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to remove
     * @return void
     */
    public function removeType(string $name, NodeAbstract $node, TypeContract $type): void
    {
        $currentType = $this->getAtLine($name, $node)?->type();

        if ($currentType instanceof UnionType) {
            $newType = new UnionType(array_filter($currentType->types, fn($t): bool => !Type::isSame($t, $type)));
        } elseif (Type::isSame($currentType, $type)) {
            $newType = Type::mixed();
        } else {
            $newType = $currentType;
        }

        $this->add($name, $newType, $node);
    }

    /**
     * Remove an array key type from a name.
     *
     * @param string $name Variable or property name
     * @param array<array-key, mixed>|string $key Array key path
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to remove
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return void
     */
    public function removeArrayKeyType(string $name, string|array $key, TypeContract $type, NodeAbstract $node): void
    {
    }

    /**
     * Record an array key type of a name at a node position.
     *
     * @param string $name Variable or property name
     * @param array<array-key, mixed>|string $key Array key path
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to record
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return void
     */
    public function updateArrayKey(string $name, string|array $key, TypeContract $type, NodeAbstract $node): void
    {
        $lastValue = $this->getLastSnapshotValue($name) ?? $this->getAtLine($name, $node);
        $newType = $this->resolveArrayKeyType($lastValue, $key, $type);
        $changed = $this->getAttributes($newType, $node);

        $this->updateSnapshotOrVariable($name, $changed);
    }

    /**
     * Record a state against the active snapshot or the variables.
     *
     * @param string $name Variable or property name
     * @param \Crustum\Investigator\Result\VariableState $variableState State to record
     * @return void
     */
    protected function updateSnapshotOrVariable(string $name, VariableState $variableState): void
    {
        $activeSnapshot = $this->getActiveSnapshotKey();

        if ($activeSnapshot) {
            if (Debug::$logLevel >= Debug::TRACE) {
                Debug::log('Updating snapshot', [
                    'name' => $name,
                    'changes' => $variableState->toArray(),
                    'snapshot' => $activeSnapshot,
                ]);
            }

            $this->snapshots[$activeSnapshot][$name] ??= [];

            foreach ($this->snapshots[$activeSnapshot][$name] as $state) {
                if (VariableState::isSame($state, $variableState)) {
                    return;
                }
            }

            foreach ($this->snapshots[$activeSnapshot] as $varName => $states) {
                if ($varName === $name) {
                    continue;
                }

                foreach ($states as $state) {
                    if ($state->references($name)) {
                        $this->updateSnapshotOrVariable($varName, $variableState);
                    }
                }
            }

            $this->snapshots[$activeSnapshot][$name][] = $variableState;
        } else {
            if (Debug::$logLevel >= Debug::TRACE) {
                Debug::log('Updating variable', [
                    'name' => $name,
                    'changes' => $variableState,
                ]);
            }

            $this->variables[$name] ??= [];

            foreach ($this->variables[$name] as $state) {
                if (VariableState::isSame($state, $variableState)) {
                    return;
                }
            }

            $this->variables[$name][] = $variableState;
        }
    }

    /**
     * Read the newest snapshot state of a name, if any.
     *
     * @param string $name Variable or property name
     * @return \Crustum\Investigator\Result\VariableState|null
     */
    public function getLastSnapshotValue(string $name): ?VariableState
    {
        $activeSnapshot = $this->getActiveSnapshotKey();

        if (!$activeSnapshot) {
            return null;
        }

        $values = $this->snapshots[$activeSnapshot][$name] ?? [];

        return $values[count($values) - 1] ?? null;
    }

    /**
     * Read the newest recorded state of a name, if any.
     *
     * @param string $name Variable or property name
     * @return \Crustum\Investigator\Result\VariableState|null
     */
    public function getLastValue(string $name): ?VariableState
    {
        $variables = $this->variables[$name] ?? [];

        return $variables[count($variables) - 1] ?? null;
    }

    /**
     * Read the newest recorded type of a name, if any.
     *
     * @param string $name Variable or property name
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    public function get(string $name): ?TypeContract
    {
        return $this->getLastValue($name)?->type();
    }

    /**
     * Resolve the type of an array key path against the previous state.
     *
     * @param \Crustum\Investigator\Result\VariableState|null $lastValue Previous state
     * @param array<array-key, mixed>|string $key Array key path
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to record
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function resolveArrayKeyType(?VariableState $lastValue, string|array $key, TypeContract $type): TypeContract
    {
        $key = is_array($key) ? $key : [$key];
        $newArray = Hash::expand([implode('.', $key) => $type]);

        if (!$lastValue instanceof VariableState || $lastValue->type() instanceof MixedType) {
            return new ArrayType($newArray);
        }

        if ($lastValue->type() instanceof ArrayType) {
            return new ArrayType(array_merge($lastValue->type()->value, $newArray));
        }

        if ($lastValue->type() instanceof ArrayShapeType) {
            return $lastValue->type()->keyType;
        }

        if ($lastValue->type() instanceof UnionType) {
            $existingTypes = $lastValue->type()->types;

            try {
                return new UnionType(
                    array_map(fn($t) => $t instanceof ArrayType ? new ArrayType(array_merge($t->value, $newArray)) : $t, $existingTypes),
                );
            } catch (Throwable $e) {
                Debug::error($e, 'Merging union types');
            }
        }

        if ($lastValue->type() instanceof StringType) {
            return Type::string();
        }

        if ($lastValue->type() instanceof IntType) {
            return Type::int();
        }

        if ($lastValue->type() instanceof ClassType && $lastValue->type()->value === 'SplFixedArray') {
            return Type::int();
        }

        return Type::mixed();
    }

    /**
     * Read the state of a name visible at a node position.
     *
     * @param string $name Variable or property name
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return \Crustum\Investigator\Result\VariableState|null
     */
    public function getAtLine(string $name, NodeAbstract $node): ?VariableState
    {
        return $this->getAtLineFromSnapshot($name, $node)
            ?? $this->getAtLineFromVariables($name, $node);
    }

    /**
     * Read the snapshot state of a name visible at a node position.
     *
     * @param string $name Variable or property name
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return \Crustum\Investigator\Result\VariableState|null
     */
    protected function getAtLineFromSnapshot(string $name, NodeAbstract $node): ?VariableState
    {
        foreach (array_reverse($this->snapshots) as $snapshot) {
            $result = $this->findAtLine($snapshot[$name] ?? [], $node);

            if ($result instanceof VariableState) {
                return $result;
            }
        }

        return null;
    }

    /**
     * Read the recorded state of a name visible at a node position.
     *
     * @param string $name Variable or property name
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return \Crustum\Investigator\Result\VariableState|null
     */
    protected function getAtLineFromVariables(string $name, NodeAbstract $node): ?VariableState
    {
        return $this->findAtLine($this->variables[$name] ?? [], $node);
    }

    /**
     * Find the state visible at a node position.
     *
     * @param list<\Crustum\Investigator\Result\VariableState> $variables Candidate states
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return \Crustum\Investigator\Result\VariableState|null
     */
    protected function findAtLine(array $variables, NodeAbstract $node): ?VariableState
    {
        $lines = array_filter(
            $variables,
            fn($variable): bool => $variable->startLine() <= $node->getStartLine()
                && $variable->startTokenPos() <= $node->getStartTokenPos()
                && $variable->isTerminatedAfter($node->getStartLine()),
        );

        $result = end($lines);

        if ($result === false) {
            return null;
        }

        if ($result->startLine() !== $node->getStartLine()) {
            return $result;
        }

        $newResult = prev($lines);

        if ($newResult) {
            return $newResult;
        }

        return $result;
    }

    /**
     * Build the snapshot key of a node.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return string
     */
    protected function getSnapshotKey(NodeAbstract $node): string
    {
        return $node->getStartLine() . ':' . $node->getStartTokenPos();
    }

    /**
     * Start a snapshot at a node position.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return void
     */
    public function startSnapshot(NodeAbstract $node): void
    {
        $key = $this->getSnapshotKey($node);

        if (Debug::$logLevel >= Debug::TRACE) {
            Debug::log('Starting snapshot', [
                'key' => $key,
                'node' => $node::class,
            ]);
        }

        $this->snapshots[$key] = [];
        $this->activeSnapshots[] = $key;
        $this->activeSnapshotPositions[$key] = [
            'line' => $node->getStartLine(),
            'tokenPos' => $node->getStartTokenPos(),
        ];
    }

    /**
     * End the snapshot of a node and return what changed.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return array<string, list<\Crustum\Investigator\Result\VariableState>>
     */
    public function endSnapshot(NodeAbstract $node): array
    {
        $key = $this->getSnapshotKey($node);

        $changed = $this->snapshots[$key] ?? [];

        if (Debug::$logLevel >= Debug::TRACE) {
            Debug::log('Ending snapshot', [
                'key' => $key,
                'node' => $node::class,
                'changed' => $changed,
            ]);
        }

        array_pop($this->activeSnapshots);
        unset($this->snapshots[$key]);
        unset($this->activeSnapshotPositions[$key]);

        return $changed;
    }

    /**
     * Terminate the active snapshot at a node position.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return void
     */
    public function markSnapShotAsTerminated(NodeAbstract $node): void
    {
        $activeSnapshot = $this->getActiveSnapshotKey();

        if (!$activeSnapshot || !array_key_exists($activeSnapshot, $this->snapshots)) {
            return;
        }

        $position = $this->activeSnapshotPositions[$activeSnapshot] ?? null;

        if ($position === null) {
            return;
        }

        foreach ($this->snapshots[$activeSnapshot] as $changes) {
            foreach ($changes as $state) {
                $state->terminate($node->getEndLine());
            }
        }

        $this->endSnapshotAndCapture(new ShimmedNode($position['line'], $position['tokenPos'], 0, 0, $node->getStartLine()));
    }

    /**
     * End the snapshot of a node and merge what changed into the variables.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return void
     */
    public function endSnapshotAndCapture(NodeAbstract $node): void
    {
        $changed = [$this->endSnapshot($node)];

        $finalChanged = [];

        foreach ($changed as $changes) {
            foreach ($changes as $name => $changes) {
                $finalChanged[$name] ??= [];
                $finalChanged[$name] = array_merge($finalChanged[$name], $changes);
            }
        }

        foreach ($finalChanged as $name => $changes) {
            $this->addTypes($name, $node, $changes);
        }
    }

    /**
     * Merge snapshot changes of a name into the variables.
     *
     * @param string $name Variable or property name
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @param list<\Crustum\Investigator\Result\VariableState> $states Changed states
     * @return void
     */
    protected function addTypes(string $name, NodeAbstract $node, array $states): void
    {
        try {
            $previousValue = $this->getAtLine($name, $node);

            if ($previousValue instanceof VariableState) {
                array_unshift($states, $previousValue);
            }
        } catch (InvalidArgumentException $invalidArgumentException) {
            Debug::throw($invalidArgumentException);
        }

        $lastState = $states[count($states) - 1];
        $terminatedAt = $lastState->terminatedAt();

        $newState = $this->add(
            $name,
            Type::union(...array_map(fn($state) => $state->type(), $states)),
            $node,
        );

        if ($terminatedAt) {
            $newState->terminate($terminatedAt);
        }
    }
}
