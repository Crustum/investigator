<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Expr;

use Crustum\Investigator\NodeResolver\AbstractResolver;
use Crustum\Investigator\Type\Type;
use PhpParser\Node;

/**
 * Resolves class const fetch nodes to types.
 */
class ClassConstFetch extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\ClassConstFetch $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Expr\ClassConstFetch $node): mixed
    {
        $name = $node->name instanceof Node\Identifier ? $node->name->name : null;

        if ($name === 'class') {
            return $this->from($node->class);
        }

        if ($node->class instanceof Node\Name) {
            if (in_array($node->class->name, ['self', 'static'], true)) {
                return $name === null ? Type::mixed() : $this->scope->getConstant($name);
            }

            if ($node->class->name === 'parent') {
                if (empty($this->scope->extends())) {
                    return Type::mixed();
                }

                return $name === null
                    ? Type::mixed()
                    : $this->reflector->constantType($name, $this->scope->extends()[0], $node);
            }
        }

        if ($node->class instanceof Node\Expr\Variable) {
            $className = Type::stringValue($this->from($node->class));
        } elseif ($node->class instanceof Node\Name) {
            $className = $node->class->name;
        } else {
            $className = null;
        }

        if ($className === null || $name === null) {
            return Type::mixed();
        }

        $fqn = $this->scope->getUse($className);

        return $this->reflector->constantType($name, $fqn, $node);
    }

    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Expr\ClassConstFetch $node Node to resolve.
     * @return mixed
     */
    public function resolveForCondition(Node\Expr\ClassConstFetch $node): mixed
    {
        return $this->resolve($node);
    }
}
