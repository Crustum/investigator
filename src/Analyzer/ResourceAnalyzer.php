<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analyzer;

use Cake\Datasource\EntityInterface;
use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Entity\ResourceResponse;
use Crustum\Investigator\Type\Type;
use Throwable;

/**
 * Builds API response shapes from Cake entities.
 *
 * Cake has no JsonResource base class: any serializable entity counts as an
 * API resource carrier, and its serialized shape is the entity's model
 * attributes plus relations (the same surface JsonView encodes). There is no
 * resource construction pattern (`::make()`, `::collection()`, response
 * wrapping, conditional `when()` branches), so the static-call and
 * instantiation guards stay dormant and this analyzer is used directly.
 */
class ResourceAnalyzer
{
    /**
     * @param \Crustum\Investigator\Analyzer\Analyzer $analyzer Analyzer.
     * @param \Crustum\Investigator\Analyzer\ModelAnalyzer $modelAnalyzer Model analyzer.
     */
    public function __construct(
        protected Analyzer $analyzer,
        protected ModelAnalyzer $modelAnalyzer,
    ) {
    }

    /**
     * Merge entity model properties into a resource result.
     *
     * Entities carry their own model properties through the model analyzer,
     * so this only fills in what file analysis did not declare.
     *
     * @param string $resource Entity class name.
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $result Class result.
     * @param \Crustum\Investigator\Analysis\Scope $scope Scope.
     * @return void
     */
    public function injectModelProperties(string $resource, ClassLikeResult $result, Scope $scope): void
    {
        try {
            $this->modelAnalyzer->mergeIntoResult($resource, $result, $scope);
        } catch (Throwable) {
        }
    }

    /**
     * Resolve the API data shape of an entity into its result.
     *
     * @param string $resource Entity class name.
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $result Class result.
     * @param \Crustum\Investigator\Analysis\Scope $scope Scope.
     * @return void
     */
    public function resolveDataShape(string $resource, ClassLikeResult $result, Scope $scope): void
    {
        $this->injectModelProperties($resource, $result, $scope);
    }

    /**
     * Build a ResourceResponse for an entity class.
     *
     * Returns null when the class is not a serializable entity.
     *
     * @param string $entityClass Entity class name.
     * @param bool $isCollection Whether the response carries a collection.
     * @return \Crustum\Investigator\Type\Entity\ResourceResponse|null
     */
    public function buildResourceResponse(string $entityClass, bool $isCollection = false): ?ResourceResponse
    {
        if (! is_subclass_of($entityClass, EntityInterface::class)) {
            return null;
        }

        try {
            $analyzed = $this->analyzer->analyzeClass($entityClass)->result();
        } catch (Throwable) {
            return null;
        }

        if (! $analyzed instanceof ClassLikeResult) {
            return null;
        }

        $data = $this->entityShape($analyzed);

        if (! $data instanceof TypeContract) {
            return null;
        }

        return new ResourceResponse($entityClass, $data, $isCollection, null);
    }

    /**
     * Read the serializable shape of an analyzed entity.
     *
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $analyzed Analyzed entity.
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    protected function entityShape(ClassLikeResult $analyzed): ?TypeContract
    {
        $shape = [];

        foreach ($analyzed->properties() as $name => $property) {
            if (! $property->modelAttribute && ! $property->modelRelation) {
                continue;
            }

            if ($property->type === null) {
                return null;
            }

            $shape[$name] = $property->type;
        }

        if ($shape === []) {
            return null;
        }

        return Type::array($shape);
    }
}
