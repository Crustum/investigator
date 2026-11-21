<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analyzer;

use Cake\Datasource\EntityInterface;
use Cake\ORM\Association;
use Cake\ORM\Table;
use Cake\Utility\Inflector;
use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\IgnoreMarker;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Analyzed\PropertyResult;
use Crustum\Investigator\Reflector\Reflector;
use Crustum\Investigator\Support\Markers;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Type;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use Throwable;

/**
 * Merges Cake Table schema, associations, and Entity virtuals into analysis results.
 *
 * Cake has no Eloquent-style model inspector: columns come from the table
 * schema over the test connection, relations from table associations, and
 * computed attributes from the entity's `_get*()` virtuals gated on `$_virtual`.
 */
class ModelAnalyzer
{
    /**
     * @param \Crustum\Investigator\Reflector\Reflector $reflector Reflector.
     * @param \Crustum\Investigator\Analyzer\Analyzer $analyzer Analyzer.
     * @param \Crustum\Investigator\Analyzer\ArrayableResolver $arrayableResolver Arrayable resolver.
     */
    public function __construct(
        protected Reflector $reflector,
        protected Analyzer $analyzer,
        protected ArrayableResolver $arrayableResolver,
    ) {
    }

    /**
     * Merge table and entity metadata into an analyzed class result.
     *
     * Never throws: model metadata must not break file analysis when the
     * database or the counterpart class is unavailable.
     *
     * @param string $class Analyzed class name.
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $result Class result.
     * @param \Crustum\Investigator\Analysis\Scope $scope Scope.
     * @return void
     */
    public function mergeIntoResult(string $class, ClassLikeResult $result, Scope $scope): void
    {
        try {
            $this->merge($class, $result, $scope);
        } catch (Throwable) {
        }
    }

    /**
     * Merge table and entity metadata into an analyzed class result.
     *
     * @param string $class Analyzed class name.
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $result Class result.
     * @param \Crustum\Investigator\Analysis\Scope $scope Scope.
     * @return void
     */
    protected function merge(string $class, ClassLikeResult $result, Scope $scope): void
    {
        $this->reflector->setScope($scope);

        $table = $this->tableFor($class);

        if (!$table instanceof Table) {
            return;
        }

        $entity = $this->entityFor($class, $table);

        foreach ($this->columnAttributes($table) as $attribute) {
            $type = $this->annotatedType($result, $attribute['name']);

            if (!$type instanceof TypeContract) {
                $type = $this->resolveColumnType($attribute);

                if ($attribute['nullable']) {
                    $type->nullable(true);
                }
            }

            $this->addAttribute($result, $scope, $attribute['name'], $type, $class);
        }

        foreach ($table->associations() as $association) {
            $this->addRelation($result, $scope, $class, $association);
        }

        if ($entity !== null) {
            $this->addVirtuals($entity, $result, $scope);
        }
    }

    /**
     * Resolve the table behind an analyzed class.
     *
     * @param string $class Analyzed class name.
     * @return \Cake\ORM\Table|null
     */
    protected function tableFor(string $class): ?Table
    {
        if (is_subclass_of($class, Table::class)) {
            return $this->instantiateTable($class);
        }

        if (! is_subclass_of($class, EntityInterface::class)) {
            return null;
        }

        $position = strrpos($class, '\\Entity\\');

        if ($position === false) {
            return null;
        }

        $tableClass = substr($class, 0, $position)
            . '\\Table\\'
            . Inflector::pluralize(substr($class, $position + strlen('\\Entity\\')))
            . 'Table';

        if (! class_exists($tableClass)) {
            return null;
        }

        return $this->instantiateTable($tableClass);
    }

    /**
     * Instantiate a table behind analysis guards.
     *
     * @param string $tableClass Table class name.
     * @return \Cake\ORM\Table|null
     */
    protected function instantiateTable(string $tableClass): ?Table
    {
        try {
            $table = new $tableClass();
        } catch (Throwable) {
            return null;
        }

        return $table instanceof Table ? $table : null;
    }

    /**
     * Resolve the entity behind an analyzed class.
     *
     * @param string $class Analyzed class name.
     * @param \Cake\ORM\Table $table Table.
     * @return class-string|null
     */
    protected function entityFor(string $class, Table $table): ?string
    {
        if (is_subclass_of($class, EntityInterface::class)) {
            return $class;
        }

        try {
            $entity = $table->getEntityClass();
        } catch (Throwable) {
            return null;
        }

        return is_subclass_of($entity, EntityInterface::class) ? $entity : null;
    }

    /**
     * Read column attributes from the table schema.
     *
     * @param \Cake\ORM\Table $table Table.
     * @return list<array{name: string, type: string, nullable: bool}>
     */
    protected function columnAttributes(Table $table): array
    {
        try {
            $schema = $table->getSchema();
        } catch (Throwable) {
            return [];
        }

        $attributes = [];

        foreach ($schema->columns() as $column) {
            $attributes[] = [
                'name' => $column,
                'type' => (string)$schema->getColumnType($column),
                'nullable' => $schema->isNullable($column),
            ];
        }

        return $attributes;
    }

    /**
     * Add a column attribute as a model attribute property.
     *
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $result Class result.
     * @param \Crustum\Investigator\Analysis\Scope $scope Scope.
     * @param string $name Attribute name.
     * @param \Crustum\Investigator\Type\Contract\Type $type Attribute type.
     * @param string $class Analyzed class name.
     * @return void
     */
    protected function addAttribute(
        ClassLikeResult $result,
        Scope $scope,
        string $name,
        TypeContract $type,
        string $class,
    ): void {
        $result->addProperty(new PropertyResult(
            $name,
            $type,
            modelAttribute: true,
            ignore: $this->inheritedMarker($class, $result, $name),
        ));
        $scope->state()->properties()->addManually($name, $type, 0, 0, 0, 0);
    }

    /**
     * Add a table association as a model relation property.
     *
     * A singular relation has nothing to return when the related record is
     * missing, whatever the foreign key allows, so it stays nullable.
     *
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $result Class result.
     * @param \Crustum\Investigator\Analysis\Scope $scope Scope.
     * @param string $class Analyzed class name.
     * @param \Cake\ORM\Association $association Association.
     * @return void
     */
    protected function addRelation(
        ClassLikeResult $result,
        Scope $scope,
        string $class,
        Association $association,
    ): void {
        try {
            $related = $association->getTarget()->getEntityClass();
            $name = $association->getProperty();
            $isCollection = $association->type() !== Association::MANY_TO_ONE
                && $association->type() !== Association::ONE_TO_ONE;
        } catch (Throwable) {
            return;
        }

        if ($isCollection) {
            $type = Type::arrayShape(Type::int(), new ClassType($related));
        } else {
            $type = new ClassType($related)->nullable();
        }

        $result->addProperty(new PropertyResult(
            $name,
            $type,
            modelRelation: true,
            ignore: $this->inheritedMarker($class, $result, $name),
        ));
        $scope->state()->properties()->addManually($name, $type, 0, 0, 0, 0);
    }

    /**
     * Add entity virtuals as computed attribute properties.
     *
     * @param class-string $entity Entity class name.
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $result Class result.
     * @param \Crustum\Investigator\Analysis\Scope $scope Scope.
     * @return void
     */
    protected function addVirtuals(string $entity, ClassLikeResult $result, Scope $scope): void
    {
        $reflection = new ReflectionClass($entity);

        $virtuals = $reflection->getDefaultProperties()['_virtual'] ?? [];

        if (! is_array($virtuals)) {
            return;
        }

        foreach ($virtuals as $name) {
            if (! is_string($name) || $result->hasProperty($name)) {
                continue;
            }

            $getter = '_get' . Inflector::camelize($name);
            $type = $this->virtualType($entity, $result, $reflection, $getter);

            if (!$type instanceof TypeContract) {
                continue;
            }

            $result->addProperty(new PropertyResult(
                $name,
                $type,
                modelAttribute: true,
                ignore: $this->inheritedMarker($entity, $result, $name, [$getter]),
            ));
            $scope->state()->properties()->addManually($name, $type, 0, 0, 0, 0);
        }
    }

    /**
     * Resolve a virtual getter return type, following inherited accessors.
     *
     * A declared return type beats anything inferred from the getter body,
     * the way an Attribute generic beats the closure body.
     *
     * @param class-string $entity Entity class name.
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $result Class result.
     * @param \ReflectionClass<object> $reflection Entity reflection.
     * @param string $getter Virtual getter name.
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    protected function virtualType(
        string $entity,
        ClassLikeResult $result,
        ReflectionClass $reflection,
        string $getter,
    ): ?TypeContract {
        if (! $reflection->hasMethod($getter)) {
            return null;
        }

        $declared = $this->declaredReturnType($reflection->getMethod($getter));

        if ($declared instanceof TypeContract) {
            return $this->arrayableResolver->resolve($declared) ?? $declared;
        }

        $analyzedMethod = $result->getMethod($getter)
            ?? $this->reflector->analyzedMethod($reflection->getMethod($getter));

        if (!$analyzedMethod instanceof MethodResult) {
            return null;
        }

        $type = $analyzedMethod->returnType();

        return $this->arrayableResolver->resolve($type) ?? $type;
    }

    /**
     * Read a virtual getter native return type through reflection.
     *
     * @param \ReflectionMethod $method Virtual getter.
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    protected function declaredReturnType(ReflectionMethod $method): ?TypeContract
    {
        $returnType = $method->getReturnType();

        if (! $returnType instanceof ReflectionNamedType) {
            return null;
        }

        $name = strtolower($returnType->getName());

        if (in_array($name, ['self', 'static', 'parent'], true)) {
            return null;
        }

        $builtin = [
            'array', 'callable', 'iterable', 'void', 'mixed', 'float',
            'int', 'integer', 'string', 'bool', 'null', 'true', 'false', 'object',
        ];

        $type = in_array($name, $builtin, true)
            ? Type::from($name)
            : new ClassType($returnType->getName());

        return $returnType->allowsNull() ? $type->nullable() : $type;
    }

    /**
     * Attributes and relations are named by the table, not by the file, so a
     * marker put on the accessor or the relation method has to be carried
     * across to the member it produces.
     *
     * @param string $model Entity or table class name.
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $result Class result.
     * @param string $name Member name.
     * @param list<string> $extraMethods Additional method names to check.
     * @return \Crustum\Investigator\Analyzed\IgnoreMarker|null
     */
    protected function inheritedMarker(
        string $model,
        ClassLikeResult $result,
        string $name,
        array $extraMethods = [],
    ): ?IgnoreMarker {
        if ($result->property($name)?->ignoreMarker() instanceof IgnoreMarker) {
            return $result->property($name)->ignoreMarker();
        }

        $methods = [
            $name,
            Inflector::camelize($name),
            '_get' . Inflector::camelize($name),
            ...$extraMethods,
        ];

        foreach ($methods as $method) {
            if ($result->method($method)?->ignoreMarker() instanceof IgnoreMarker) {
                return $result->method($method)->ignoreMarker();
            }
        }

        return $this->reflectedMarker($model, $name, $methods);
    }

    /**
     * The analyzed result only holds what the model's own file declares, so a
     * marker on a member reached through a trait or a parent class is only
     * visible through reflection.
     *
     * @param string $model Entity or table class name.
     * @param string $name Member name.
     * @param list<string> $methods Method names to check.
     * @return \Crustum\Investigator\Analyzed\IgnoreMarker|null
     */
    protected function reflectedMarker(string $model, string $name, array $methods): ?IgnoreMarker
    {
        if (! class_exists($model)) {
            return null;
        }

        $reflection = new ReflectionClass($model);

        foreach ($methods as $method) {
            if (! $reflection->hasMethod($method)) {
                continue;
            }

            $marker = Markers::fromReflection($reflection->getMethod($method));

            if ($marker instanceof IgnoreMarker) {
                return $marker;
            }
        }

        return $reflection->hasProperty($name)
            ? Markers::fromReflection($reflection->getProperty($name))
            : null;
    }

    /**
     * An annotation is a deliberate statement about the attribute, so it beats
     * anything inferred from the schema. Its nullability is part of that
     * statement, so the column's nullability is not applied over it.
     *
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $result Class result.
     * @param string $name Attribute name.
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    protected function annotatedType(ClassLikeResult $result, string $name): ?TypeContract
    {
        if (! $result->hasProperty($name)) {
            return null;
        }

        $property = $result->getProperty($name);

        if (! $property->fromDocBlock || $property->visibility !== 'public') {
            return null;
        }

        return $property->type;
    }

    /**
     * Resolve a Cake schema column type.
     *
     * @param array{name: string, type: string, nullable: bool} $attribute Column attribute.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function resolveColumnType(array $attribute): TypeContract
    {
        if ($attribute['type'] === 'json') {
            return $this->resolveCast('array');
        }

        return $this->resolveNonCast($attribute['type']);
    }

    /**
     * Resolve a Cake schema type name.
     *
     * @param string $attributeType Schema type name.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function resolveNonCast(string $attributeType): TypeContract
    {
        $typeMapping = [
            [
                ['boolean', 'bool'],
                Type::bool(),
            ],
            [
                ['integer', 'biginteger', 'smallinteger', 'int', 'float', 'decimal'],
                Type::int(),
            ],
            [
                [
                    'string',
                    'char',
                    'text',
                    'uuid',
                    'datetime',
                    'date',
                    'time',
                    'timestamp',
                ],
                Type::string(),
            ],
        ];

        foreach ($typeMapping as $data) {
            foreach ($data[0] as $test) {
                if ($test === $attributeType) {
                    return $data[1];
                }
            }
        }

        return Type::from($attributeType);
    }

    /**
     * Resolve a decoded-JSON cast shape.
     *
     * Decoding yields either a list or a keyed map. Picking one is a guess
     * that types half of all usage wrongly, so both are offered and the
     * consumer narrows. An annotation on the model beats this entirely.
     *
     * @param string $cast Cast name.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function resolveCast(string $cast): TypeContract
    {
        $result = match ($cast) {
            'array', 'json', 'collection' => Type::union(
                Type::arrayShape(Type::int(), Type::mixed()),
                Type::arrayShape(Type::mixed(), Type::mixed()),
            ),
            'object' => Type::arrayShape(Type::mixed(), Type::mixed()),
            default => null,
        };

        if ($result instanceof TypeContract) {
            return $result;
        }

        if (! class_exists($cast)) {
            return $this->resolveNonCast($cast);
        }

        return $this->resolveClassCast($cast);
    }

    /**
     * Resolve a class-name cast through its array shape.
     *
     * @param string $cast Cast class name.
     * @return \Crustum\Investigator\Type\Contract\Type
     */
    protected function resolveClassCast(string $cast): TypeContract
    {
        if (! class_exists($cast)) {
            return Type::string($cast);
        }

        $analyzed = $this->analyzer->analyzeClass($cast)->result();

        if (! $analyzed instanceof ClassLikeResult) {
            return Type::string($cast);
        }

        if ($analyzed->implements(EntityInterface::class) && $analyzed->hasMethod('toArray')) {
            return $analyzed->getMethod('toArray')->returnType();
        }

        return Type::string($cast);
    }
}
