<?php
declare(strict_types=1);

namespace TestApp\DTOs;

use JsonSerializable;

class ScalarJsonDTO implements JsonSerializable
{
    public function jsonSerialize(): string
    {
        return 'customer-123';
    }
}
