<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Stmt;

use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\ConstantResult;
use Crustum\Investigator\NodeResolver\AbstractResolver;
use PhpParser\Node;

/**
 * Resolves class const nodes to types.
 */
class ClassConst extends AbstractResolver
{
    /**
     * Resolve the node to a type.
     *
     * @param \PhpParser\Node\Stmt\ClassConst $node Node to resolve.
     * @return mixed
     */
    public function resolve(Node\Stmt\ClassConst $node): mixed
    {
        $result = $this->scope->result();

        foreach ($node->consts as $const) {
            $name = (string)$const->name;
            $type = $this->from($const->value);

            $this->scope->addConstant($name, $type);

            if ($result instanceof ClassLikeResult) {
                $result->addConstant(new ConstantResult(name: $name, type: $type));
            }
        }

        return null;
    }
}
