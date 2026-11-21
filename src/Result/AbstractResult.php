<?php
declare(strict_types=1);

namespace Crustum\Investigator\Result;

/**
 * Base class for analysis result declarations.
 */
abstract class AbstractResult
{
    /**
     * First line of the declaration.
     *
     * @var int
     */
    protected int $startLine;

    /**
     * Last line of the declaration.
     *
     * @var int
     */
    protected int $endLine;
}
