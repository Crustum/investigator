<?php
declare(strict_types=1);

namespace TestApp\Enum;

/**
 * String-backed status for validator coverage.
 */
enum Status: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
