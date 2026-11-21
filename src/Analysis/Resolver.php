<?php
declare(strict_types=1);

namespace Crustum\Investigator\Analysis;

use Cake\Core\Configure;
use Crustum\Investigator\Support\Util;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Type;

/**
 * Resolves framework-provided types that cannot be read off the analyzed code.
 *
 * The authentication guard's user provider cannot be introspected here.
 * CakePHP wires identity through the authentication plugin instead, so the
 * entity class is configured explicitly and resolved the same way.
 */
class Resolver
{
    /**
     * @var \Crustum\Investigator\Type\Contract\Type|null
     */
    protected ?TypeContract $requestUserType = null;

    /**
     * Read the request user type.
     *
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    public function requestUserType(): ?TypeContract
    {
        return $this->requestUserType ??= $this->resolveRequestUserType();
    }

    /**
     * Resolve the configured user entity to a nullable type.
     *
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    protected function resolveRequestUserType(): ?TypeContract
    {
        $entity = Configure::read('Investigator.userEntity');

        if (!is_string($entity) || $entity === '' || !Util::isClassOrInterface($entity)) {
            return null;
        }

        return Type::from($entity)->nullable();
    }
}
