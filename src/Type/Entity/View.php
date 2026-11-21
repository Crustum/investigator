<?php
declare(strict_types=1);

namespace Crustum\Investigator\Type\Entity;

use Cake\View\View as CakeView;
use Crustum\Investigator\Type\ClassType;
use Crustum\Investigator\Type\Contract\Type as TypeContract;

/**
 * The analyzed type of a view render.
 */
class View extends ClassType implements TypeContract
{
    /**
     * @param string $view View name
     * @param \Crustum\Investigator\Type\Contract\Type $data View data type
     */
    public function __construct(
        public readonly string $view,
        public readonly TypeContract $data,
    ) {
        parent::__construct(CakeView::class);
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
