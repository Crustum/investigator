<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analyzed;

use Crustum\Investigator\Trait\HasIgnoreMarkerTrait;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Entity\InertiaRender;
use Crustum\Investigator\Type\Type;

/**
 * The analyzed signature of a method: parameters, return types, validation rules.
 */
class MethodResult
{
    use HasIgnoreMarkerTrait;

    /**
     * @var array<string, \Crustum\Investigator\Type\Contract\Type>
     */
    protected array $parameters = [];

    /**
     * @var array<array{type: \Crustum\Investigator\Type\Contract\Type, lineNumber: int}>
     */
    protected array $returnTypes = [];

    /**
     * @var array<string, array<string, array<array-key, mixed>>>
     */
    protected array $validationRules = [];

    /**
     * @var list<string>
     */
    protected array $httpVerbs = [];

    /**
     * @var list<\Crustum\Investigator\Type\Entity\InertiaRender>
     */
    protected array $inertiaRenders = [];

    /**
     * @var bool
     */
    protected bool $httpVerbsRestrictive = false;

    /**
     * @var bool
     */
    protected bool $modelRelation = false;

    /**
     * @param string $name Method name
     */
    public function __construct(
        protected readonly string $name,
    ) {
    }

    /**
     * Read the method name.
     *
     * @return string
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Read the parameters keyed by name.
     *
     * @return array<string, \Crustum\Investigator\Type\Contract\Type>
     */
    public function parameters(): array
    {
        return $this->parameters;
    }

    /**
     * Read the validation rules keyed by field.
     *
     * @return array<string, array<string, array<array-key, mixed>>>
     */
    public function validationRules(): array
    {
        return $this->validationRules;
    }

    /**
     * Read the HTTP verbs recorded from `allowMethod` / `is` calls.
     *
     * Empty means unconstrained (defaults to GET at the router layer).
     *
     * @return list<string>
     */
    public function httpVerbs(): array
    {
        return $this->httpVerbs;
    }

    /**
     * Read the Inertia page renders recorded from `inertia()` calls.
     *
     * Statement-style calls (`$this->inertia('Page', [...])` with no
     * return) never reach the return type, so renders are recorded at
     * resolve time no matter the call position.
     *
     * @return list<\Crustum\Investigator\Type\Entity\InertiaRender>
     */
    public function inertiaRenders(): array
    {
        return $this->inertiaRenders;
    }

    /**
     * Record an Inertia page render, skipping exact duplicates.
     *
     * Nested resolution visits nodes twice, so identical renders would
     * otherwise accumulate.
     *
     * @param \Crustum\Investigator\Type\Entity\InertiaRender $render Page render
     * @return void
     */
    public function addInertiaRender(InertiaRender $render): void
    {
        foreach ($this->inertiaRenders as $existing) {
            if ($existing->view === $render->view && $existing->data->id() === $render->data->id()) {
                return;
            }
        }

        $this->inertiaRenders[] = $render;
    }

    /**
     * Whether `allowMethod` set a restrictive verb list.
     *
     * @return bool
     */
    public function hasRestrictiveHttpVerbs(): bool
    {
        return $this->httpVerbsRestrictive;
    }

    /**
     * Record HTTP verbs.
     *
     * Restrictive calls (`allowMethod`) replace the list, additive calls
     * (`is`) merge over the current list.
     *
     * @param list<string> $verbs Verbs in lowercase
     * @param bool $restrictive Whether to replace the list
     * @return void
     */
    public function addHttpVerbs(array $verbs, bool $restrictive = false): void
    {
        $verbs = array_values(array_unique(array_map(strtolower(...), $verbs)));
        if ($verbs === []) {
            return;
        }

        if ($restrictive) {
            $this->httpVerbs = $verbs;
            $this->httpVerbsRestrictive = true;

            return;
        }

        $this->httpVerbs = array_values(array_unique([...$this->httpVerbs, ...$verbs]));
    }

    /**
     * Read the union of all recorded return types.
     *
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    public function returnType(): TypeContract
    {
        return Type::union(...array_column($this->returnTypes, 'type'));
    }

    /**
     * Flag the method as an ORM relation.
     *
     * @return void
     */
    public function flagAsModelRelation(): void
    {
        $this->modelRelation = true;
    }

    /**
     * Whether the method is an ORM relation.
     *
     * @return bool
     */
    public function isModelRelation(): bool
    {
        return $this->modelRelation;
    }

    /**
     * Record validation rules for a field.
     *
     * Rules merge: a fluent chain (`requirePresence()->add()`) visits the
     * outer call before the inner one, and nested resolution visits nodes
     * twice, so replacing would lose rules. Duplicates are skipped.
     *
     * @param string $key Field name
     * @param array<array-key, mixed> $rules Rules for the field
     * @return void
     */
    public function addValidationRule(string $key, array $rules): void
    {
        $existing = $this->validationRules[$key] ?? [];

        foreach ($rules as $rule) {
            if (!in_array($rule, $existing, true)) {
                $existing[] = $rule;
            }
        }

        $this->validationRules[$key] = $existing;
    }

    /**
     * Record a return type seen at a line.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $type Resolved type
     * @param int $lineNumber Line where the type was seen
     * @return void
     */
    public function addReturnType(TypeContract $type, int $lineNumber): void
    {
        $this->returnTypes[] = [
            'type' => $type,
            'lineNumber' => $lineNumber,
        ];
    }

    /**
     * Read every recorded return type with its line number.
     *
     * @return array<array{type: \Crustum\Investigator\Type\Contract\Type, lineNumber: int}>
     */
    public function returnTypes(): array
    {
        return $this->returnTypes;
    }

    /**
     * Record a parameter type.
     *
     * @param string $name Parameter name
     * @param \Crustum\Investigator\Type\Contract\Type $type Resolved type
     * @return void
     */
    public function addParameter(string $name, TypeContract $type): void
    {
        $this->parameters[$name] = $type;
    }
}
