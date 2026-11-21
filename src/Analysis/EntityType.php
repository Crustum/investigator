<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analysis;

/**
 * The kind of a class-like declaration being analyzed.
 */
enum EntityType: string
{
    case CLASS_TYPE = 'class';
    case METHOD_TYPE = 'method';
    case INTERFACE_TYPE = 'interface';
    case TRAIT_TYPE = 'trait';
    case ENUM_TYPE = 'enum';
    case FUNCTION_TYPE = 'function';
    case CONSTANT_TYPE = 'constant';
}
