<?php
declare(strict_types=1);

namespace Crustum\Investigator\Test\Fixture;

/**
 * Exists so a test can register a global alias for it and check that a class
 * is still recognised through the alias, while a differently cased spelling of
 * the same name is not.
 */
class CaseProbe
{
}
