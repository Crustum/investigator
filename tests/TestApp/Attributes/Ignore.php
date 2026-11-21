<?php
declare(strict_types=1);

namespace TestApp\Attributes;

use Attribute;
use Crustum\Investigator\Contract\Ignored;

#[Attribute(Attribute::TARGET_ALL)]
class Ignore implements Ignored
{
}
