<?php
declare(strict_types=1);

namespace Crustum\Investigator\Result;

/**
 * Class declaration snapshot.
 */
class ClassDeclaration extends AbstractResult
{
    /**
     * @param string $name Class name.
     * @param array<array-key, mixed> $extends Extended classes.
     * @param array<array-key, mixed> $implements Implemented interfaces.
     * @param array<array-key, mixed> $properties Declared properties.
     * @param array<array-key, mixed> $methods Declared methods.
     * @param array<array-key, mixed> $constants Declared constants.
     */
    public function __construct(
        public string $name,
        public array $extends,
        public array $implements,
        public array $properties,
        public array $methods,
        public array $constants,
    ) {
    }
}
