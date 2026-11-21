<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Shared;

use BackedEnum;
use Cake\Http\ServerRequest;
use Cake\Utility\Inflector;
use Cake\Validation\Validator;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Trait\LazilyLoadsDependenciesTrait;
use Crustum\Investigator\Type\ArrayShapeType;
use Crustum\Investigator\Type\ArrayType;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Entity\InertiaRender;
use Crustum\Investigator\Type\Entity\ResourceResponse;
use Crustum\Investigator\Type\MixedType;
use Crustum\Investigator\Type\StringType;
use Crustum\Investigator\Type\Type;
use Crustum\Investigator\Type\UnionType;
use PhpParser\Node;
use ReflectionEnum;
use Throwable;
use UnitEnum;

/**
 * Resolves method calls on typed receivers to types.
 *
 * Request validation (`validate`) and the authenticated user (`user`) resolve
 * against the server request; resource conditionals (`when`, `mergeWhen`,
 * ...) resolve through the resource handling while the receiver carries a
 * resource type.
 */
trait ResolvesMethodCallsTrait
{
    use AddsValidationRulesTrait;
    use LazilyLoadsDependenciesTrait;
    use ResolvesResourceConditionalsTrait;

    /**
     * Resolve method call.
     *
     * @param \PhpParser\Node\Expr\MethodCall|\PhpParser\Node\Expr\NullsafeMethodCall $node Node to resolve.
     * @return mixed
     */
    protected function resolveMethodCall(Node\Expr\MethodCall|Node\Expr\NullsafeMethodCall $node): mixed
    {
        $methodName = $node->name instanceof Node\Identifier
            ? new StringType($node->name->name)
            : $this->from($node->name);

        if (
            $methodName instanceof StringType
            && $methodName->value !== null
            && isset($node->args[0])
            && $node->args[0] instanceof Node\Arg
            && in_array($methodName->value, ['allowMethod', 'is'], true)
            && $this->isRequestReceiver($node->var)
        ) {
            $this->recordHttpVerbs($node->args[0]->value, $methodName->value === 'allowMethod');
        }

        if (
            $methodName instanceof StringType
            && $methodName->value !== null
            && isset($node->args[0])
            && $node->args[0] instanceof Node\Arg
            && $this->isValidatorReceiver($node->var)
        ) {
            $this->recordValidatorRule($methodName->value, $node->args);
        }

        $var = $this->from($node->var);

        if ($var instanceof MixedType || ! $var instanceof ClassType) {
            return Type::mixed();
        }

        if (! Type::is($methodName, StringType::class) || $methodName->value === null) {
            if (
                $methodName instanceof ClassType
                && in_array($methodName->value, static::$conditionalMethods)
                && $this->isJsonResource($var)
            ) {
                return $this->resolveResourceConditional($var, $methodName->value, $node);
            }

            return Type::mixed();
        }

        if ($var->value === ServerRequest::class) {
            if ($methodName->value === 'validate' && isset($node->args[0]) && $node->args[0] instanceof Node\Arg) {
                $this->addValidationRules($node->args[0]->value);
            }

            if ($methodName->value === 'user') {
                $requestUserType = $this->getResolver()->requestUserType();

                if ($requestUserType !== null) {
                    return $requestUserType;
                }
            }
        }

        if (in_array($methodName->value, static::$conditionalMethods) && $this->isJsonResource($var)) {
            return $this->resolveResourceConditional($var, $methodName->value, $node);
        }

        if ($var instanceof ResourceResponse && $methodName->value === 'resolve') {
            return $var->payload();
        }

        if ($methodName->value === 'inertia') {
            return $this->resolveInertiaMethodCall($node);
        }

        $returned = Type::union(
            ...$this->reflector->methodReturnType(
                $var,
                $methodName->value,
                $node,
            ),
        );

        return $this->keepReceiver($var, $returned);
    }

    /**
     * Resolve an `inertia()` method call to a page render.
     *
     * The component and props travel as call arguments (the real controller
     * trait stores them as view vars and returns null; fixture helpers
     * mirror the same shape), so the render is built from the analyzed
     * arguments with no reflector fallback. Anything without a literal
     * component resolves to mixed: no page can be attributed to it.
     *
     * @param \PhpParser\Node\Expr\MethodCall|\PhpParser\Node\Expr\NullsafeMethodCall $node Node to resolve.
     * @return mixed
     */
    protected function resolveInertiaMethodCall(Node\Expr\MethodCall|Node\Expr\NullsafeMethodCall $node): mixed
    {
        $args = $node->getArgs();
        $first = $args[0] ?? null;
        if (!$first instanceof Node\Arg) {
            return Type::mixed();
        }

        $component = $this->from($first->value);
        if (!$component instanceof StringType || $component->value === null) {
            return Type::mixed();
        }

        $second = $args[1] ?? null;
        $props = $second instanceof Node\Arg ? $this->from($second->value) : null;

        if ($second instanceof Node\Arg) {
            $props = $this->reflector->preferReturnedLiteral($second->value, $props);
        }

        $render = new InertiaRender(
            $component->value,
            $props instanceof TypeContract ? $props : Type::arrayShape(Type::string(), Type::mixed()),
        );
        $this->recordInertiaRender($render);

        return $render;
    }

    /**
     * Record an Inertia page render on the enclosing method.
     *
     * @param \Crustum\Investigator\Type\Entity\InertiaRender $render Page render
     * @return void
     */
    protected function recordInertiaRender(InertiaRender $render): void
    {
        $scope = $this->scope;
        while ($scope !== null) {
            $methodResult = $scope->result();
            if ($methodResult instanceof MethodResult) {
                $methodResult->addInertiaRender($render);

                return;
            }

            $scope = $scope->parent();
        }
    }

    /**
     * Whether a call receiver is a validator builder.
     *
     * Accepts a typed `Validator` receiver, a `$validator` variable, and
     * chained validator calls (the receiver of `->add()` is the previous
     * `->requirePresence()` call, so the chain is walked to its root).
     *
     * @param \PhpParser\Node\Expr $receiver Receiver node
     * @return bool
     */
    protected function isValidatorReceiver(Node\Expr $receiver): bool
    {
        $resolved = $this->from($receiver);
        if ($resolved instanceof ClassType && $resolved->value === Validator::class) {
            return true;
        }

        $root = $this->receiverRoot($receiver);
        if ($root instanceof Node\Expr\Variable && $root->name === 'validator') {
            return true;
        }

        return ($root instanceof Node\Expr\PropertyFetch || $root instanceof Node\Expr\NullsafePropertyFetch)
            && $root->name instanceof Node\Identifier
            && $root->name->name === 'validator';
    }

    /**
     * Walk a fluent call chain to the node it started from.
     *
     * @param \PhpParser\Node\Expr $receiver Receiver node
     * @return \PhpParser\Node\Expr Root receiver
     */
    protected function receiverRoot(Node\Expr $receiver): Node\Expr
    {
        while ($receiver instanceof Node\Expr\MethodCall || $receiver instanceof Node\Expr\NullsafeMethodCall) {
            $receiver = $receiver->var;
        }

        return $receiver;
    }

    /**
     * Record a validator DSL call as a field rule.
     *
     * @param string $method Validator method name
     * @param array<array-key, mixed> $args Call arguments
     * @return void
     */
    protected function recordValidatorRule(string $method, array $args): void
    {
        $fieldArg = $args[0] ?? null;
        if (!$fieldArg instanceof Node\Arg) {
            return;
        }

        $fields = $this->stringsFromNode($fieldArg->value);
        if ($fields === []) {
            $resolved = $this->from($fieldArg->value);
            $fields = $this->stringsFromType($resolved);
        }

        $fields = array_values(array_filter($fields, static fn(string $field): bool => $field !== ''));
        if ($fields === []) {
            return;
        }

        $rule = $this->validatorRuleNameAndParams($method, $args);
        if ($rule === null) {
            return;
        }

        $scope = $this->scope;
        while ($scope !== null) {
            $methodResult = $scope->result();
            if ($methodResult instanceof MethodResult) {
                foreach ($fields as $field) {
                    $methodResult->addValidationRule($field, [$rule]);
                }

                return;
            }

            $scope = $scope->parent();
        }
    }

    /**
     * Read the rule name and parameters of a validator DSL call.
     *
     * Plain methods (`requirePresence`, `notEmptyString`) carry their own
     * name; `add($field, $rule, $options)` names the rule in its second
     * argument, with `inList` literal values read off the options array.
     *
     * @param string $method Validator method name
     * @param array<array-key, mixed> $args Call arguments
     * @return array{0: string, 1: list<string>}|null Rule name and parameters, null when unnamed
     */
    protected function validatorRuleNameAndParams(string $method, array $args): ?array
    {
        if (strtolower($method) !== 'add') {
            $params = [];
            foreach (array_slice($args, 1) as $arg) {
                if (!$arg instanceof Node\Arg) {
                    continue;
                }

                $literals = $this->stringsFromNode($arg->value);
                if ($literals !== []) {
                    foreach ($literals as $literal) {
                        $params[] = $literal;
                    }

                    continue;
                }

                $resolved = $this->from($arg->value);
                if ($resolved instanceof StringType && $resolved->value !== null) {
                    $params[] = $resolved->value;
                }
            }

            return [Inflector::camelize($method), $params];
        }

        $nameArg = $args[1] ?? null;
        if (!$nameArg instanceof Node\Arg) {
            return null;
        }

        $names = $this->stringsFromNode($nameArg->value);
        if ($names === []) {
            $resolved = $this->from($nameArg->value);
            if ($resolved instanceof StringType && $resolved->value !== null) {
                $names[] = $resolved->value;
            }
        }

        $name = $names[0] ?? null;
        if ($name === null || $name === '') {
            return null;
        }

        $params = [];
        if (strtolower($name) === 'inlist') {
            $optionsArg = $args[2] ?? null;
            $params = $optionsArg instanceof Node\Arg ? $this->inListValues($optionsArg->value) ?? [] : [];
        }

        if (strtolower($name) === 'enum') {
            $optionsArg = $args[2] ?? null;
            $class = $optionsArg instanceof Node\Arg ? $this->enumRuleClass($optionsArg->value) : null;
            $params = $class === null ? [] : [$class];
        }

        return [Inflector::camelize($name), $params];
    }

    /**
     * Read literal `inList` values off an `add()` options array.
     *
     * The `['rule' => ['inList', [...]]]` literal shape resolves directly;
     * enum value expressions (`Status::Active->value`,
     * `array_column(Status::cases(), 'value')`) resolve their string
     * backing values. Anything else leaves the values unknown.
     *
     * @param \PhpParser\Node\Expr $options Options argument
     * @return list<string>|null Literal values, null when not a literal list
     */
    protected function inListValues(Node\Expr $options): ?array
    {
        if (!$options instanceof Node\Expr\Array_) {
            return null;
        }

        foreach ($options->items as $item) {
            if (
                !$item->key instanceof Node\Scalar\String_
                || $item->key->value !== 'rule'
            ) {
                continue;
            }

            $rule = $item->value;
            if (!$rule instanceof Node\Expr\Array_ || !isset($rule->items[0], $rule->items[1])) {
                return null;
            }

            $head = $rule->items[0];
            $list = $rule->items[1];
            if (
                !$head->value instanceof Node\Scalar\String_
                || $head->value->value !== 'inList'
            ) {
                return null;
            }

            if ($list->value instanceof Node\Expr\Array_) {
                return $this->arrayListValues($list->value);
            }

            return $this->expressionListValues($list->value);
        }

        return null;
    }

    /**
     * Read literal values off an inList value list.
     *
     * Entries may be string literals or enum value expressions; anything
     * else leaves the values unknown.
     *
     * @param \PhpParser\Node\Expr\Array_ $list Value list
     * @return list<string>|null Literal values, null when not a literal list
     */
    protected function arrayListValues(Node\Expr\Array_ $list): ?array
    {
        $values = [];
        foreach ($list->items as $entry) {
            if ($entry->value instanceof Node\Scalar\String_) {
                $values[] = $entry->value->value;

                continue;
            }

            $resolved = $this->enumListValues($entry->value);
            if ($resolved === null) {
                $typed = $this->from($entry->value);
                $resolved = $typed instanceof StringType && $typed->value !== null
                    ? [$typed->value]
                    : null;
            }

            if ($resolved === null) {
                return null;
            }

            array_push($values, ...$resolved);
        }

        return $values;
    }

    /**
     * Read literal values off a whole-list inList expression.
     *
     * Accepts whole-enum reads (`array_column(Status::cases(), 'value')`)
     * and resolvable string arrays; anything else leaves the values unknown.
     *
     * @param \PhpParser\Node\Expr $node List expression
     * @return list<string>|null Literal values, null when unresolvable
     */
    protected function expressionListValues(Node\Expr $node): ?array
    {
        $resolved = $this->enumListValues($node);
        if ($resolved !== null) {
            return $resolved;
        }

        $typed = $this->from($node);
        if (!$typed instanceof ArrayType) {
            return null;
        }

        $values = [];
        foreach ($typed->value as $value) {
            if (!$value instanceof StringType || $value->value === null) {
                return null;
            }

            $values[] = $value->value;
        }

        return $values;
    }

    /**
     * Read the enum class off an `enum` rule options array.
     *
     * Accepts `['rule' => ['enum', Status::class]]` and FQCN strings;
     * anything else leaves the rule class unknown.
     *
     * @param \PhpParser\Node\Expr $options Options argument
     * @return class-string<\UnitEnum>|null Enum class, null when unresolvable
     */
    protected function enumRuleClass(Node\Expr $options): ?string
    {
        if (!$options instanceof Node\Expr\Array_) {
            return null;
        }

        foreach ($options->items as $item) {
            if (
                !$item->key instanceof Node\Scalar\String_
                || $item->key->value !== 'rule'
            ) {
                continue;
            }

            $rule = $item->value;
            if (!$rule instanceof Node\Expr\Array_ || !isset($rule->items[0], $rule->items[1])) {
                return null;
            }

            $head = $rule->items[0];
            $class = $rule->items[1];
            if (
                !$head->value instanceof Node\Scalar\String_
                || strtolower($head->value->value) !== 'enum'
            ) {
                return null;
            }

            $class = $class->value;
            if (
                $class instanceof Node\Expr\ClassConstFetch
                && $class->class instanceof Node\Name
                && $class->name instanceof Node\Identifier
                && $class->name->name === 'class'
            ) {
                $name = $this->scope->getUse($class->class->name);
            } elseif ($class instanceof Node\Scalar\String_) {
                $name = $class->value;
            } else {
                return null;
            }

            return is_a($name, UnitEnum::class, true) ? $name : null;
        }

        return null;
    }

    /**
     * Read backing values off enum value expressions.
     *
     * Accepts per-case fetches (`Status::Active->value`) and whole-enum
     * reads (`array_column(Status::cases(), 'value')`). Only string
     * backing values resolve; anything else leaves the list unknown.
     *
     * @param \PhpParser\Node\Expr $node List entry
     * @return list<string>|null Backing values, null when not an enum value expression
     */
    protected function enumListValues(Node\Expr $node): ?array
    {
        if (
            $node instanceof Node\Expr\PropertyFetch
            && $node->name instanceof Node\Identifier
            && $node->name->name === 'value'
            && $node->var instanceof Node\Expr\ClassConstFetch
        ) {
            $value = $this->enumCaseValue($node->var);

            return is_string($value) ? [$value] : null;
        }

        if (
            $node instanceof Node\Expr\FuncCall
            && $node->name instanceof Node\Name
            && strtolower($node->name->toString()) === 'array_column'
            && isset($node->args[0], $node->args[1])
            && $node->args[0] instanceof Node\Arg
            && $node->args[1] instanceof Node\Arg
            && $node->args[1]->value instanceof Node\Scalar\String_
            && $node->args[1]->value->value === 'value'
            && $node->args[0]->value instanceof Node\Expr\StaticCall
        ) {
            return $this->enumCaseList($node->args[0]->value);
        }

        return null;
    }

    /**
     * Read one enum case backing value off a `Status::Active` fetch.
     *
     * @param \PhpParser\Node\Expr\ClassConstFetch $fetch Case fetch
     * @return mixed Backing value, null when unresolvable
     */
    protected function enumCaseValue(Node\Expr\ClassConstFetch $fetch): mixed
    {
        if (!$fetch->class instanceof Node\Name || !$fetch->name instanceof Node\Identifier) {
            return null;
        }

        $class = $this->scope->getUse($fetch->class->name);
        if ($class === '' || !enum_exists($class)) {
            return null;
        }

        try {
            $reflection = new ReflectionEnum($class);
        } catch (Throwable) {
            return null;
        }

        if (!$reflection->hasConstant($fetch->name->name)) {
            return null;
        }

        $case = $reflection->getConstant($fetch->name->name);

        return $case instanceof BackedEnum ? $case->value : null;
    }

    /**
     * Read every string backing value off a `Status::cases()` call.
     *
     * @param \PhpParser\Node\Expr\StaticCall $call Cases call
     * @return list<string>|null Backing values, null when unresolvable
     */
    protected function enumCaseList(Node\Expr\StaticCall $call): ?array
    {
        if (
            !$call->class instanceof Node\Name
            || !$call->name instanceof Node\Identifier
            || $call->name->name !== 'cases'
        ) {
            return null;
        }

        $class = $this->scope->getUse($call->class->name);
        if ($class === '' || !enum_exists($class)) {
            return null;
        }

        try {
            $cases = $class::cases();
        } catch (Throwable) {
            return null;
        }

        $values = [];
        foreach ($cases as $case) {
            if (!$case instanceof BackedEnum || !is_string($case->value)) {
                return null;
            }

            $values[] = $case->value;
        }

        return $values;
    }

    /**
     * Whether a call receiver is the request object.
     *
     * Accepts a typed `ServerRequest` receiver, a `$request` variable, and
     * `$this->request` property fetches (the Cake controller spelling).
     *
     * @param \PhpParser\Node\Expr $receiver Receiver node
     * @return bool
     */
    protected function isRequestReceiver(Node\Expr $receiver): bool
    {
        $resolved = $this->from($receiver);
        if ($resolved instanceof ClassType && $resolved->value === ServerRequest::class) {
            return true;
        }

        if (
            ($receiver instanceof Node\Expr\MethodCall || $receiver instanceof Node\Expr\NullsafeMethodCall)
            && $receiver->name instanceof Node\Identifier
            && $receiver->name->name === 'getRequest'
        ) {
            return $resolved instanceof MixedType
                || ($resolved instanceof ClassType && $resolved->value === ServerRequest::class);
        }

        $root = $this->receiverRoot($receiver);
        if ($root instanceof Node\Expr\Variable && $root->name === 'request') {
            return true;
        }

        return ($root instanceof Node\Expr\PropertyFetch || $root instanceof Node\Expr\NullsafePropertyFetch)
        && $root->name instanceof Node\Identifier
        && $root->name->name === 'request';
    }

    /**
     * Record HTTP verbs from `allowMethod` / `is` arguments.
     *
     * @param \PhpParser\Node\Expr $verbsArg Verbs argument node
     * @param bool $restrictive Whether to replace the verb list
     * @return void
     */
    protected function recordHttpVerbs(Node\Expr $verbsArg, bool $restrictive): void
    {
        $verbs = $this->verbsFromNode($verbsArg);
        if ($verbs === []) {
            $resolved = $this->from($verbsArg);
            $verbs = $this->verbsFromType($resolved);
        }

        $verbs = array_values(array_filter($verbs, static fn(string $verb): bool => $verb !== ''));
        if ($verbs === []) {
            return;
        }

        $scope = $this->scope;
        while ($scope !== null) {
            $methodResult = $scope->result();
            if ($methodResult instanceof MethodResult) {
                $methodResult->addHttpVerbs($verbs, $restrictive);

                return;
            }

            $scope = $scope->parent();
        }
    }

    /**
     * Read verb strings from a type.
     *
     * Verbs are lowercase by convention; field names and rule names use
     * the case-preserving `stringsFromType()` instead.
     *
     * @param mixed $resolved Resolved type
     * @return list<string>
     */
    protected function verbsFromType(mixed $resolved): array
    {
        return array_map(strtolower(...), $this->stringsFromType($resolved));
    }

    /**
     * Read verb strings syntactically from string/array literals.
     *
     * @param \PhpParser\Node\Expr $node Verbs argument node
     * @return list<string>
     */
    protected function verbsFromNode(Node\Expr $node): array
    {
        return array_map(strtolower(...), $this->stringsFromNode($node));
    }

    /**
     * Read literal strings from a type without changing case.
     *
     * @param mixed $resolved Resolved type
     * @return list<string>
     */
    protected function stringsFromType(mixed $resolved): array
    {
        $strings = [];
        if ($resolved instanceof StringType && $resolved->value !== null) {
            $strings[] = $resolved->value;
        } elseif ($resolved instanceof ArrayType) {
            foreach ($resolved->value as $item) {
                if ($item instanceof StringType && $item->value !== null) {
                    $strings[] = $item->value;
                }
            }
        } elseif ($resolved instanceof UnionType) {
            foreach ($resolved->getTypes() as $inner) {
                foreach ($this->stringsFromType($inner) as $string) {
                    $strings[] = $string;
                }
            }
        } elseif ($resolved instanceof ArrayShapeType) {
            foreach ($this->stringsFromType($resolved->valueType) as $string) {
                $strings[] = $string;
            }
        }

        return $strings;
    }

    /**
     * Read literal strings syntactically from string/array literals.
     *
     * @param \PhpParser\Node\Expr $node Argument node
     * @return list<string>
     */
    protected function stringsFromNode(Node\Expr $node): array
    {
        if ($node instanceof Node\Scalar\String_) {
            return [$node->value];
        }

        if ($node instanceof Node\Expr\Array_) {
            $strings = [];
            foreach ($node->items as $item) {
                if ($item->value instanceof Node\Scalar\String_) {
                    $strings[] = $item->value->value;
                }
            }

            return $strings;
        }

        return [];
    }

    /**
     * A fluent method hands back the object it was called on. Reflection only
     * reports which class that is, so a receiver carrying more than a class
     * name, such as a resource response and the shape it produces, would come
     * back as a bare class and lose the shape.
     */
    protected function keepReceiver(ClassType $var, TypeContract $returned): TypeContract
    {
        if ($var::class === ClassType::class || $returned::class !== ClassType::class) {
            return $returned;
        }

        if ($returned->resolved() !== $var->resolved()) {
            return $returned;
        }

        return $returned->isNullable() && ! $var->isNullable()
            ? (clone $var)->nullable()
            : $var;
    }
}
