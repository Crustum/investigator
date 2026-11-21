<?php
declare(strict_types=1);

namespace Crustum\Investigator\Result;

use Crustum\Investigator\Support\ShimmedNode;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use PhpParser\Node;
use PhpParser\NodeAbstract;

/**
 * Tracks the variable and property states of one analyzed scope.
 */
class StateTracker
{
    /**
     * @var \Crustum\Investigator\Result\StateTrackerItem
     */
    protected StateTrackerItem $variableTracker;

    /**
     * @var \Crustum\Investigator\Result\StateTrackerItem
     */
    protected StateTrackerItem $propertyTracker;

    /**
     * Create a tracker with empty variable and property states.
     */
    public function __construct()
    {
        $this->variableTracker = new StateTrackerItem();
        $this->propertyTracker = new StateTrackerItem();
    }

    /**
     * Read the variable states.
     *
     * @return \Crustum\Investigator\Result\StateTrackerItem
     */
    public function variables(): StateTrackerItem
    {
        return $this->variableTracker;
    }

    /**
     * Read the property states.
     *
     * @return \Crustum\Investigator\Result\StateTrackerItem
     */
    public function properties(): StateTrackerItem
    {
        return $this->propertyTracker;
    }

    /**
     * Start a snapshot at a node position.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return void
     */
    public function startSnapshot(NodeAbstract $node): void
    {
        $this->variableTracker->startSnapshot($node);
        $this->propertyTracker->startSnapshot($node);
    }

    /**
     * End the snapshot of a node.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return void
     */
    public function endSnapshot(NodeAbstract $node): void
    {
        $this->variableTracker->endSnapshot($node);
        $this->propertyTracker->endSnapshot($node);
    }

    /**
     * End the snapshot of a node and merge what changed.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return void
     */
    public function endSnapshotAndCapture(NodeAbstract $node): void
    {
        $this->variableTracker->endSnapshotAndCapture($node);
        $this->propertyTracker->endSnapshotAndCapture($node);
    }

    /**
     * Terminate the active snapshot at a node position.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return void
     */
    public function markSnapShotAsTerminated(NodeAbstract $node): void
    {
        $this->variableTracker->markSnapShotAsTerminated($node);
        $this->propertyTracker->markSnapShotAsTerminated($node);
    }

    /**
     * Record a doc block property type.
     *
     * @param string $name Property name
     * @param \Crustum\Investigator\Type\Contract\Type $type Recorded type
     * @return \Crustum\Investigator\Result\VariableState
     */
    public function addDocBlockProperty(string $name, TypeContract $type): VariableState
    {
        return $this->propertyTracker->add($name, $type, ShimmedNode::empty(), true);
    }

    /**
     * Record a state for a node.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @param \Crustum\Investigator\Type\Contract\Type $type Recorded type
     * @return \Crustum\Investigator\Result\VariableState
     */
    public function add(NodeAbstract $node, TypeContract $type): VariableState
    {
        return $this->route(
            $node,
            fn(NodeAbstract $node): VariableState => $this->variableTracker->add($this->variableKey($node), $type, $node),
            fn(NodeAbstract $node): VariableState => $this->propertyTracker->add($this->propertyKey($node), $type, $node),
        );
    }

    /**
     * Record a state assigned by reference for a node.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @param \Crustum\Investigator\Type\Contract\Type $type Recorded type
     * @return \Crustum\Investigator\Result\VariableState
     */
    public function addByReference(NodeAbstract $node, TypeContract $type): VariableState
    {
        return $this->route(
            $node,
            fn(NodeAbstract $node): VariableState => $this->variableTracker->add($this->variableKey($node), $type, $node),
            fn(NodeAbstract $node): VariableState => $this->propertyTracker->add($this->propertyKey($node), $type, $node),
        );
    }

    /**
     * Read the recorded type of a node, if any.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    public function get(NodeAbstract $node): ?TypeContract
    {
        return $this->route(
            $node,
            fn(NodeAbstract $node): ?TypeContract => $this->variableTracker->get($this->variableKey($node)),
            fn(NodeAbstract $node): ?TypeContract => $this->propertyTracker->get($this->propertyKey($node)),
        );
    }

    /**
     * Record an array key type for a node.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @param array<array-key, mixed>|string $key Array key path
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to record
     * @param \PhpParser\NodeAbstract|null $referenceNode Reference position, if different
     * @return void
     */
    public function updateArrayKey(NodeAbstract $node, string|array $key, TypeContract $type, ?NodeAbstract $referenceNode = null): void
    {
        $this->route(
            $node,
            fn(NodeAbstract $node) => $this->variableTracker->updateArrayKey($this->variableKey($node), $key, $type, $referenceNode ?? $node),
            fn(NodeAbstract $node) => $this->propertyTracker->updateArrayKey($this->propertyKey($node), $key, $type, $referenceNode ?? $node),
        );
    }

    /**
     * Record an array key of a node as null.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @param array<array-key, mixed>|string $key Array key path
     * @param \PhpParser\NodeAbstract|null $referenceNode Reference position, if different
     * @return void
     */
    public function unsetArrayKey(NodeAbstract $node, string|array $key, ?NodeAbstract $referenceNode = null): void
    {
        $this->route(
            $node,
            fn(NodeAbstract $node) => $this->variableTracker->unsetArrayKey($this->variableKey($node), $key, $referenceNode ?? $node),
            fn(NodeAbstract $node) => $this->propertyTracker->unsetArrayKey($this->propertyKey($node), $key, $referenceNode ?? $node),
        );
    }

    /**
     * Remove an array key type for a node.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @param array<array-key, mixed>|string $key Array key path
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to remove
     * @param \PhpParser\NodeAbstract|null $referenceNode Reference position, if different
     * @return void
     */
    public function removeArrayKeyType(NodeAbstract $node, string|array $key, TypeContract $type, ?NodeAbstract $referenceNode = null): void
    {
        $this->route(
            $node,
            fn(NodeAbstract $node) => $this->variableTracker->removeArrayKeyType($this->variableKey($node), $key, $type, $referenceNode ?? $node),
            fn(NodeAbstract $node) => $this->propertyTracker->removeArrayKeyType($this->propertyKey($node), $key, $type, $referenceNode ?? $node),
        );
    }

    /**
     * Remove a type for a node.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to remove
     * @return void
     */
    public function removeType(NodeAbstract $node, TypeContract $type): void
    {
        $this->route(
            $node,
            fn(NodeAbstract $node) => $this->variableTracker->removeType($this->variableKey($node), $node, $type),
            fn(NodeAbstract $node) => $this->propertyTracker->removeType($this->propertyKey($node), $node, $type),
        );
    }

    /**
     * Read the state of a node visible at its own position.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @return \Crustum\Investigator\Result\VariableState|null
     */
    public function getAtLine(NodeAbstract $node): ?VariableState
    {
        return $this->route(
            $node,
            fn(NodeAbstract $node): ?VariableState => $this->variableTracker->getAtLine($this->variableKey($node), $node),
            fn(NodeAbstract $node): ?VariableState => $this->propertyTracker->getAtLine($this->propertyKey($node), $node),
        );
    }

    /**
     * Narrow the recorded type of a node.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @param \Crustum\Investigator\Type\Contract\Type $type Type to narrow to
     * @param \PhpParser\NodeAbstract|null $referenceNode Reference position, if different
     * @return void
     */
    public function narrow(NodeAbstract $node, TypeContract $type, ?NodeAbstract $referenceNode = null): void
    {
        $this->route(
            $node,
            fn(NodeAbstract $node) => $this->variableTracker->narrow($this->variableKey($node), $type, $referenceNode ?? $node),
            fn(NodeAbstract $node) => $this->propertyTracker->narrow($this->propertyKey($node), $type, $referenceNode ?? $node),
        );
    }

    /**
     * Record a node as null.
     *
     * @param \PhpParser\NodeAbstract $node Node carrying the position
     * @param \PhpParser\NodeAbstract|null $referenceNode Reference position, if different
     * @return void
     */
    public function unset(NodeAbstract $node, ?NodeAbstract $referenceNode = null): void
    {
        $this->route(
            $node,
            fn(NodeAbstract $node) => $this->variableTracker->unset($this->variableKey($node), $referenceNode ?? $node),
            fn(NodeAbstract $node) => $this->propertyTracker->unset($this->propertyKey($node), $referenceNode ?? $node),
        );
    }

    /**
     * Whether a node carries a trackable variable or property.
     *
     * @param \PhpParser\NodeAbstract $node Node to check
     * @return bool
     */
    public function canHandle(NodeAbstract $node): bool
    {
        if ($node instanceof Node\Expr\FuncCall) {
            return $node->name instanceof Node\Expr\Variable || $node->name instanceof Node\Expr\PropertyFetch;
        }

        return $node instanceof Node\Expr\Variable ||
            $node instanceof Node\StaticVar ||
            $node instanceof Node\Arg ||
            $node instanceof Node\Param ||
            $node instanceof Node\Expr\PropertyFetch ||
            $node instanceof Node\PropertyItem ||
            $node instanceof Node\Expr\StaticPropertyFetch;
    }

    /**
     * Read the tracker key of a variable-like node.
     *
     * Names that cannot be read statically share the empty key, matching the
     * coercion the analysis this ports produced for them.
     *
     * @param \PhpParser\NodeAbstract $node Node to read
     * @return string
     */
    protected function variableKey(NodeAbstract $node): string
    {
        if ($node instanceof Node\Arg) {
            return $node->name->name ?? '';
        }

        if ($node instanceof Node\Expr\Variable && is_string($node->name)) {
            return $node->name;
        }

        if ($node instanceof Node\Param && $node->var instanceof Node\Expr\Variable && is_string($node->var->name)) {
            return $node->var->name;
        }

        if ($node instanceof Node\StaticVar && is_string($node->var->name)) {
            return $node->var->name;
        }

        return '';
    }

    /**
     * Read the tracker key of a property-like node.
     *
     * @param \PhpParser\NodeAbstract $node Node to read
     * @return string
     */
    protected function propertyKey(NodeAbstract $node): string
    {
        if (
            $node instanceof Node\Expr\PropertyFetch
            || $node instanceof Node\PropertyItem
            || $node instanceof Node\Expr\StaticPropertyFetch
        ) {
            $name = $node->name;

            if ($name instanceof Node\Identifier) {
                return $name->name;
            }
        }

        return '';
    }

    /**
     * Route a node to the variable or property tracker.
     *
     * @param \PhpParser\NodeAbstract $node Node to route
     * @param callable(\PhpParser\NodeAbstract): mixed $onVariable Variable handler
     * @param callable(\PhpParser\NodeAbstract): mixed $onProperty Property handler
     * @return mixed
     */
    protected function route(NodeAbstract $node, callable $onVariable, callable $onProperty): mixed
    {
        switch (true) {
            case $node instanceof Node\Expr\Variable:
            case $node instanceof Node\Arg:
            case $node instanceof Node\StaticVar:
            case $node instanceof Node\Param:
                return $onVariable($node);
            case $node instanceof Node\Expr\PropertyFetch:
            case $node instanceof Node\PropertyItem:
            case $node instanceof Node\Expr\StaticPropertyFetch:
                return $onProperty($node);
            case $node instanceof Node\Expr\FuncCall:
                if ($node->name instanceof Node\Expr\Variable) {
                    return $onVariable($node->name);
                }

                if ($node->name instanceof Node\Expr\PropertyFetch) {
                    return $onProperty($node->name);
                }

                return null;
            default:
                return null;
        }
    }

    /**
     * Seed the tracker with the analyzed class name as `$this`.
     *
     * @param string $className Class name
     * @return void
     */
    public function setThis(string $className): void
    {
        $this->variables()->add('this', new ClassType($className), new class extends NodeAbstract
        {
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
        });
    }
}
