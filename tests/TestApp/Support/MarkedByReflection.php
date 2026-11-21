<?php
declare(strict_types=1);

namespace TestApp\Support;

use TestApp\Attributes\ConditionalIgnore;
use TestApp\Attributes\Ignore;
use TestApp\Attributes\Unrelated;

class MarkedByReflection
{
    #[Ignore]
    public string $marked = 'value';

    #[Unrelated]
    public string $unrelated = 'value';

    public string $plain = 'value';

    /**
     * @ignore
     */
    public string $taggedInDocBlock = 'value';

    #[Ignore(true)]
    public string $argumentOnPlainMarker = 'value';

    #[ConditionalIgnore(unless: 'features.fake')]
    public string $keptWhileFake = 'value';

    #[ConditionalIgnore(when: 'features.retired')]
    public string $hiddenWhileRetired = 'value';

    #[Ignore]
    public function markedMethod(): string
    {
        return 'value';
    }
}
