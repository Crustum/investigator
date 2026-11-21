<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analysis;

use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Debug\Debug;
use Crustum\Investigator\Result\StateTracker;
use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type;
use Crustum\Investigator\Type\TemplateTagType;
use Crustum\Investigator\Type\Type as InvestigatorType;
use Exception;
use PhpParser\Comment\Doc;
use function Cake\Collection\collection;

/**
 * The state collected while reading a single file.
 *
 * Tracks imports, the current class-like and method, template tags, recorded
 * conditions, validation rules, and the variable state behind them. Child
 * scopes inherit the declaration context but track their own variables.
 */
class Scope
{
    /**
     * @var string|null
     */
    protected ?string $entityName = null;

    /**
     * @var string|null
     */
    protected ?string $methodName = null;

    /**
     * @var \Crustum\Investigator\Result\StateTracker
     */
    protected StateTracker $stateTracker;

    /**
     * @var \Crustum\Investigator\Analyzed\ClassLikeResult|\Crustum\Investigator\Analyzed\MethodResult|null
     */
    protected ClassLikeResult|MethodResult|null $result = null;

    /**
     * @var array<string, string>
     */
    protected array $uses = [];

    /**
     * @var string|null
     */
    protected ?string $namespace = null;

    /**
     * @var list<string>
     */
    protected array $traits = [];

    /**
     * @var array<string, \Crustum\Investigator\Type\Contract\Type|null>
     */
    protected array $constants = [];

    /**
     * @var bool
     */
    protected bool $analyzingCondition = false;

    /**
     * @var bool
     */
    protected bool $analyzingConditionPaused = false;

    /**
     * @var list<array{type: \Crustum\Investigator\Type\Contract\Type, lineNumber: int}>
     */
    protected array $returnTypes = [];

    /**
     * @var array<string, array<string, array<array-key, mixed>>>
     */
    protected array $validationRules = [];

    /**
     * @var string
     */
    protected string $path;

    /**
     * @var \Crustum\Investigator\Analysis\EntityType
     */
    protected EntityType $entityType;

    /**
     * @var list<string>
     */
    protected array $cases = [];

    /**
     * @var \PhpParser\Comment\Doc|null
     */
    protected ?Doc $pendingDocBlock = null;

    /**
     * @var list<string>
     */
    protected array $extends = [];

    /**
     * @var list<string>
     */
    protected array $implements = [];

    /**
     * @var array<string, \Crustum\Investigator\Type\Contract\Type>
     */
    protected array $parameters = [];

    /**
     * Macro resolutions recorded while reading the file, keyed by class and name.
     *
     * @var array<string, array<string, \Crustum\Investigator\Type\Contract\Type>>
     */
    protected array $macros = [];

    /**
     * @var array<\Crustum\Investigator\Type\TemplateTagType>
     */
    protected array $templateTags = [];

    /**
     * @var \Crustum\Investigator\Type\ClassType|null
     */
    protected ?ClassType $receiverType = null;

    /**
     * @var list<array{pos: int, line: int}>|null
     */
    protected ?array $ignoreMarkerComments = null;

    /**
     * @param static|null $parent Parent scope, if nested
     */
    public function __construct(protected ?Scope $parent = null)
    {
        $this->stateTracker = new StateTracker();
    }

    /**
     * Record a macro resolution on the root scope.
     *
     * @param string $class Class name
     * @param string $name Macro name
     * @param \Crustum\Investigator\Type\Contract\Type $resolution Resolved type
     * @return void
     */
    public function addMacro(string $class, string $name, Type $resolution): void
    {
        $scope = $this;

        while ($scope->parent instanceof Scope) {
            $scope = $scope->parent;
        }

        $scope->addClassMacro($class, $name, $resolution);
    }

    /**
     * Record a macro resolution on this scope.
     *
     * @param string $class Class name
     * @param string $name Macro name
     * @param \Crustum\Investigator\Type\Contract\Type $resolution Resolved type
     * @return void
     */
    public function addClassMacro(string $class, string $name, Type $resolution): void
    {
        $this->macros[$class] ??= [];
        $this->macros[$class][$name] = $resolution;
    }

    /**
     * Read every recorded macro resolution.
     *
     * @return array<string, array<string, \Crustum\Investigator\Type\Contract\Type>>
     */
    public function macros(): array
    {
        return $this->macros;
    }

    /**
     * Read a recorded macro resolution.
     *
     * @param string $class Class name
     * @param string $name Macro name
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    public function macro(string $class, string $name): ?Type
    {
        return $this->macros[$class][$name] ?? null;
    }

    /**
     * Attach the analyzed result of the current declaration.
     *
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult|\Crustum\Investigator\Analyzed\MethodResult $result Result to attach
     * @return void
     */
    public function attachResult(ClassLikeResult|MethodResult $result): void
    {
        $this->result = $result;
    }

    /**
     * Read the attached result.
     *
     * @return \Crustum\Investigator\Analyzed\ClassLikeResult|\Crustum\Investigator\Analyzed\MethodResult|null
     */
    public function result(): ClassLikeResult|MethodResult|null
    {
        return $this->result;
    }

    /**
     * Read the extended names, falling back to the parent scope.
     *
     * @return list<string>
     */
    public function extends(): array
    {
        if ($this->extends === [] && $this->parent instanceof Scope) {
            return $this->parent->extends();
        }

        return $this->extends;
    }

    /**
     * Read the implemented names.
     *
     * @return list<string>
     */
    public function implements(): array
    {
        return $this->implements;
    }

    /**
     * Read the used trait names.
     *
     * @return list<string>
     */
    public function traits(): array
    {
        return $this->traits;
    }

    /**
     * Record an extended name.
     *
     * @param string $extend Class name
     * @return void
     */
    public function addExtend(string $extend): void
    {
        $this->extends[] = $extend;
    }

    /**
     * Record an implemented name.
     *
     * @param string $implement Interface name
     * @return void
     */
    public function addImplement(string $implement): void
    {
        $this->implements[] = $implement;
    }

    /**
     * Record the analyzed file path.
     *
     * @param string $path File path
     * @return void
     */
    public function setPath(string $path): void
    {
        $this->path = $path;
    }

    /**
     * Read the entity type of the current declaration.
     *
     * @return \Crustum\Investigator\Analysis\EntityType|null
     */
    public function entityType(): ?EntityType
    {
        return $this->entityType;
    }

    /**
     * Read the constants and cases recorded.
     *
     * @return array<string, \Crustum\Investigator\Type\Contract\Type|null>
     */
    public function constants(): array
    {
        return $this->constants;
    }

    /**
     * Read the full analyzed file path.
     *
     * @return string|null
     */
    public function fullPath(): ?string
    {
        if (!isset($this->path)) {
            if ($this->parent) {
                return $this->parent->fullPath();
            }

            return null;
        }

        return $this->path;
    }

    /**
     * Record the ignore marker comments of the file.
     *
     * @param list<array{pos: int, line: int}> $comments Comments with byte offsets
     * @return void
     */
    public function setIgnoreMarkerComments(array $comments): void
    {
        $this->ignoreMarkerComments = $comments;
    }

    /**
     * Read the ignore marker comments of the file.
     *
     * @return list<array{pos: int, line: int}>
     */
    public function ignoreMarkerComments(): array
    {
        return $this->ignoreMarkerComments ?? $this->parent?->ignoreMarkerComments() ?? [];
    }

    /**
     * Read the analyzed file path with the home directory shortened.
     *
     * @return string|null
     */
    public function path(): ?string
    {
        if (isset($this->path)) {
            return str_replace($_ENV['HOME'] ?? '', '~', $this->path);
        }

        if ($this->parent) {
            return $this->parent->path();
        }

        return null;
    }

    /**
     * Record a constant type.
     *
     * @param string $constant Constant name
     * @param \Crustum\Investigator\Type\Contract\Type $type Resolved type
     * @return void
     */
    public function addConstant(string $constant, Type $type): void
    {
        $this->constants[$constant] = $type;
    }

    /**
     * Record validation rules for a field.
     *
     * @param string $key Field name
     * @param array<string, array<array-key, mixed>> $rules Rules for the field
     * @return void
     */
    public function addValidationRule(string $key, array $rules): void
    {
        $this->validationRules[$key] = $rules;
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
     * Read a constant type, falling back to the parent scope.
     *
     * @param string $constant Constant name
     * @return \Crustum\Investigator\Type\Contract\Type
     * @throws \Exception When the constant is recorded without a type
     */
    public function getConstant(string $constant): ?Type
    {
        if (!array_key_exists($constant, $this->constants)) {
            if ($this->parent) {
                return $this->parent->getConstant($constant);
            }

            return InvestigatorType::mixed();
        }

        return $this->constants[$constant] ?? throw new Exception('Constant ' . $constant . ' not found');
    }

    /**
     * Hold a doc block for the next declaration.
     *
     * @param \PhpParser\Comment\Doc $docBlock Doc block node
     * @return void
     */
    public function setPendingDocBlock(Doc $docBlock): void
    {
        $this->pendingDocBlock = $docBlock;
    }

    /**
     * Take the held doc block, if any.
     *
     * @return \PhpParser\Comment\Doc|null
     */
    public function getPendingDocBlock(): ?Doc
    {
        $block = $this->pendingDocBlock;
        $this->pendingDocBlock = null;

        return $block;
    }

    /**
     * Record a return type seen at a line.
     *
     * @param \Crustum\Investigator\Type\Contract\Type $returnType Resolved type
     * @param int $lineNumber Line where the type was seen
     * @return void
     */
    public function addReturnType(Type $returnType, int $lineNumber): void
    {
        $this->returnTypes[] = [
            'type' => $returnType,
            'lineNumber' => $lineNumber,
        ];
    }

    /**
     * Read every recorded return type with its line number.
     *
     * @return list<array{type: \Crustum\Investigator\Type\Contract\Type, lineNumber: int}>
     */
    public function returnTypes(): array
    {
        return $this->returnTypes;
    }

    /**
     * Record the entity type of the current declaration.
     *
     * @param \Crustum\Investigator\Analysis\EntityType $entityType Entity type
     * @return void
     */
    public function setEntityType(EntityType $entityType): void
    {
        $this->entityType = $entityType;
    }

    /**
     * Record the name of the analyzed class-like and seed its state.
     *
     * @param string $entityName Class-like name
     * @param bool $quietly Whether to skip the debug line
     * @return void
     */
    public function setEntityName(string $entityName, bool $quietly = false): void
    {
        $this->entityName = $entityName;
        $this->stateTracker->setThis($entityName);

        if (!$quietly) {
            Debug::log('Scope: ' . $entityName, level: Debug::VERBOSE);
        }
    }

    /**
     * Record the current namespace.
     *
     * @param string $namespace Namespace name
     * @return void
     */
    public function setNamespace(string $namespace): void
    {
        $this->namespace = $namespace;
    }

    /**
     * Read the parent scope.
     *
     * @return static|null
     */
    public function parent(): ?self
    {
        return $this->parent;
    }

    /**
     * Create a child scope inheriting the declaration context.
     *
     * @return self
     */
    public function newChildScope(): self
    {
        $instance = new self($this);

        if ($this->entityName) {
            $instance->setEntityName($this->entityName, true);
        }

        if ($this->methodName) {
            $instance->setMethodName($this->methodName, true);
        }

        if ($this->namespace) {
            $instance->setNamespace($this->namespace);
        }

        foreach ($this->state()->properties()->variables() as $name => $properties) {
            foreach ($properties as $property) {
                $instance->state()->properties()->addManually(
                    $name,
                    $property->type(),
                    $property->startLine(),
                    $property->startTokenPos(),
                    $property->endLine(),
                    $property->endTokenPos(),
                    $property->terminatedAt(),
                );
            }
        }

        foreach ($this->state()->variables()->variables() as $name => $properties) {
            foreach ($properties as $property) {
                $instance->state()->variables()->addManually(
                    $name,
                    $property->type(),
                    $property->startLine(),
                    $property->startTokenPos(),
                    $property->endLine(),
                    $property->endTokenPos(),
                    $property->terminatedAt(),
                );
            }
        }

        return $instance;
    }

    /**
     * Record a used trait name.
     *
     * @param string $trait Trait name
     * @return void
     */
    public function addTrait(string $trait): void
    {
        $this->traits[] = $trait;
    }

    /**
     * Record a parameter type.
     *
     * @param string $name Parameter name
     * @param \Crustum\Investigator\Type\Contract\Type $type Resolved type
     * @return void
     */
    public function addParameter(string $name, Type $type): void
    {
        $this->parameters[$name] = $type;
    }

    /**
     * Read the parameter types keyed by name.
     *
     * @return array<string, \Crustum\Investigator\Type\Contract\Type>
     */
    public function parameters(): array
    {
        return $this->parameters;
    }

    /**
     * Record an import.
     *
     * @param string $use Imported name
     * @param string|null $alias Alias, if any
     * @return void
     */
    public function addUse(string $use, ?string $alias = null): void
    {
        $this->uses[$alias ?? $use] = $use;
    }

    /**
     * Read the imports keyed by alias.
     *
     * @return array<string, string>
     */
    public function uses(): array
    {
        return $this->uses;
    }

    /**
     * Resolve a name as written to the name it points at in scope.
     *
     * @param string $candidate Name as written
     * @return string Resolved name
     */
    public function getUse(string $candidate): string
    {
        if (in_array($candidate, ['static', 'self'], true)) {
            return $this->entityName;
        }

        if (str_starts_with($candidate, '\\')) {
            return $candidate;
        }

        if (isset($this->uses[$candidate])) {
            return $this->uses[$candidate];
        }

        if ($this->namespace && Util::isClassOrInterface($this->namespace . '\\' . $candidate)) {
            return $this->namespace . '\\' . $candidate;
        }

        foreach ($this->uses as $alias => $use) {
            if (str_ends_with($alias, '\\' . $candidate)) {
                return $use;
            }
        }

        if ($this->parent) {
            return $this->parent->getUse($candidate);
        }

        if (Util::isClassOrInterface($candidate)) {
            return $candidate;
        }

        return $candidate;
    }

    /**
     * Resolve the base of a possibly misspelled qualified name.
     *
     * @param string $candidate Name as written
     * @return string Resolved name
     */
    public function resolveBuggyUse(string $candidate): string
    {
        if ($this->parent) {
            return $this->parent->resolveBuggyUse($candidate);
        }

        $parts = explode('\\', $candidate);
        $base = array_shift($parts);

        foreach ($this->uses as $alias => $use) {
            if ($alias === $base || str_ends_with($alias, '\\' . $base)) {
                return implode('\\', [$use, ...$parts]);
            }
        }

        return $candidate;
    }

    /**
     * Record the name of the analyzed method.
     *
     * @param string $methodName Method name
     * @param bool $quietly Whether to skip the debug line
     * @return void
     */
    public function setMethodName(string $methodName, bool $quietly = false): void
    {
        $this->methodName = $methodName;

        if (!$quietly) {
            Debug::log("Scope: {$this->entityName}::{$methodName}", level: Debug::VERBOSE);
        }
    }

    /**
     * Read the current namespace.
     *
     * @return string|null
     */
    public function namespace(): ?string
    {
        return $this->namespace;
    }

    /**
     * Record a case type.
     *
     * @param string $case Case name
     * @param \Crustum\Investigator\Type\Contract\Type|null $type Resolved type
     * @return void
     */
    public function addCase(string $case, ?Type $type): void
    {
        $this->constants[$case] = $type;
    }

    /**
     * Read the name of the analyzed class-like.
     *
     * @return string|null
     */
    public function entityName(): ?string
    {
        return $this->entityName;
    }

    /**
     * Read the name of the analyzed method.
     *
     * @return string|null
     */
    public function methodName(): ?string
    {
        return $this->methodName;
    }

    /**
     * Read the variable state tracker.
     *
     * @return \Crustum\Investigator\Result\StateTracker
     */
    public function state(): StateTracker
    {
        return $this->stateTracker;
    }

    /**
     * Read the scope of a method by name.
     *
     * @param string $methodName Method name
     * @return static
     * @throws \Exception Always, until child scopes are tracked
     */
    public function methodScope(string $methodName): Scope
    {
        throw new Exception('We hit method scope, lets figure out what to do about it');
    }

    /**
     * Start recording condition analysis.
     *
     * @param bool $quiet Whether to skip the debug line
     * @return void
     */
    public function startConditionAnalysis(bool $quiet = false): void
    {
        if (!$quiet && Debug::$logLevel >= Debug::TRACE) {
            Debug::log('Starting condition analysis: ' . $this->path());
        }

        $this->analyzingCondition = true;
    }

    /**
     * Stop recording condition analysis.
     *
     * @param bool $quiet Whether to skip the debug line
     * @return void
     */
    public function endConditionAnalysis(bool $quiet = false): void
    {
        if (!$quiet && Debug::$logLevel >= Debug::TRACE) {
            Debug::log('Ending condition analysis: ' . $this->path());
        }

        $this->analyzingCondition = false;
    }

    /**
     * Pause the recorded condition analysis.
     *
     * @return void
     */
    public function pauseConditionAnalysis(): void
    {
        if ($this->analyzingConditionPaused || !$this->analyzingCondition) {
            return;
        }

        if (Debug::$logLevel >= Debug::TRACE) {
            Debug::log('Pausing condition analysis: ' . $this->path());
        }

        $this->analyzingConditionPaused = true;
        $this->endConditionAnalysis(true);
    }

    /**
     * Resume the paused condition analysis.
     *
     * @return void
     */
    public function resumeConditionAnalysis(): void
    {
        if (!$this->analyzingConditionPaused) {
            return;
        }

        if (Debug::$logLevel >= Debug::TRACE) {
            Debug::log('Resuming condition analysis: ' . $this->path());
        }

        $this->analyzingConditionPaused = false;
        $this->startConditionAnalysis(true);
    }

    /**
     * Whether condition analysis is paused.
     *
     * @return bool
     */
    public function analyzingConditionPaused(): bool
    {
        return $this->analyzingConditionPaused;
    }

    /**
     * Whether the scope is recording condition analysis.
     *
     * @return bool
     */
    public function isAnalyzingCondition(): bool
    {
        return $this->analyzingCondition;
    }

    /**
     * Record the template tags in scope.
     *
     * @param array<\Crustum\Investigator\Type\TemplateTagType> $templateTags Template tags
     * @return void
     */
    public function setTemplateTags(array $templateTags): void
    {
        $this->templateTags = $templateTags;
    }

    /**
     * Read the template tags in scope, falling back to the parent scope.
     *
     * @return array<\Crustum\Investigator\Type\TemplateTagType>
     */
    public function getTemplateTags(): array
    {
        if (count($this->templateTags) > 0) {
            return $this->templateTags;
        }

        if ($this->parent) {
            return $this->parent->getTemplateTags();
        }

        return [];
    }

    /**
     * Read a template tag by name, falling back to the parent scope.
     *
     * @param string $name Tag name
     * @return \Crustum\Investigator\Type\TemplateTagType|null
     */
    public function getTemplateTag(string $name): ?TemplateTagType
    {
        $tag = collection($this->templateTags)
            ->filter(fn(TemplateTagType $tag): bool => $tag->name === $name)
            ->first();

        if ($tag !== null) {
            return $tag;
        }

        return $this->parent?->getTemplateTag($name);
    }

    /**
     * Record the type the current call is received on.
     *
     * @param \Crustum\Investigator\Type\ClassType $type Receiver type
     * @return void
     */
    public function setReceiverType(ClassType $type): void
    {
        $this->receiverType = $type;
    }

    /**
     * Read the type the current call is received on.
     *
     * @return \Crustum\Investigator\Type\ClassType|null
     */
    public function getReceiverType(): ?ClassType
    {
        return $this->receiverType;
    }
}
