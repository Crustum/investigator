<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type\Entity;

use Crustum\InertiaCakephp\Page\Page;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * The analyzed type of an Inertia page render.
 */
class InertiaRender extends ClassType implements TypeContract
{
    /**
     * @param string $view View name
     * @param \Crustum\Investigator\Type\Contract\Type $data Page data type
     */
    public function __construct(
        public readonly string $view,
        public readonly TypeContract $data,
    ) {
        parent::__construct(Page::class);
    }

    /**
     * Read the identifying value of the type.
     *
     * @return string
     */
    public function id(): string
    {
        return $this->view . '::' . $this->data->id();
    }
}
