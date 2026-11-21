<?php
declare(strict_types=1);

namespace Crustum\Investigator\Result;

/**
 * Analysis result for a single file.
 */
class Result
{
    /**
     * Resolved statements of the analyzed file.
     *
     * @var array<array-key, mixed>
     */
    protected array $statements = [];

    /**
     * @param string $path Analyzed file path.
     */
    public function __construct(
        protected string $path,
    ) {
    }
}
