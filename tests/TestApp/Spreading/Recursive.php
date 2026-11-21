<?php
declare(strict_types=1);

namespace TestApp\Spreading;

class Recursive
{
    public function ancestors(int $depth): array
    {
        if ($depth === 0) {
            return [];
        }

        return array_merge(['ancestor'], $this->ancestors($depth - 1));
    }
}
