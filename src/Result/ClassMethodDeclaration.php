<?php
declare(strict_types=1);

namespace Crustum\Investigator\Result;

/**
 * Class method declaration snapshot.
 */
class ClassMethodDeclaration extends AbstractResult
{
    /**
     * @param string $name Method name.
     * @param array<array-key, mixed> $parameters Declared parameters.
     * @param array<array-key, mixed> $returnTypes Declared return types.
     */
    public function __construct(
        public string $name,
        public array $parameters,
        public array $returnTypes,
    ) {
    }
}
