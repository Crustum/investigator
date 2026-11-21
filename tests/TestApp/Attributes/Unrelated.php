<?php
declare(strict_types=1);

namespace TestApp\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_ALL)]
class Unrelated
{
}
