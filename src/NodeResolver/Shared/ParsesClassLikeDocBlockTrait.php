<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver\Shared;

use Crustum\Investigator\Analysis\EntityType;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Analyzed\PropertyResult;
use PhpParser\Comment\Doc;
use PhpParser\Node;

/**
 * Parses class-like doc blocks into the class result.
 */
trait ParsesClassLikeDocBlockTrait
{
    /**
     * Parse class like doc block.
     *
     * @param \PhpParser\Node\Stmt\ClassLike $node Node to resolve.
     * @param \Crustum\Investigator\Analyzed\ClassLikeResult $result Analysis result.
     * @return void
     */
    protected function parseClassLikeDocBlock(Node\Stmt\ClassLike $node, ClassLikeResult $result): void
    {
        $docComment = $node->getDocComment();

        if (!$docComment instanceof Doc) {
            return;
        }

        $properties = $this->docBlockParser->parseProperties($docComment->getText());

        foreach ($properties as $name => $details) {
            $this->scope->state()->addDocBlockProperty($name, $details['type']);
            $result->addProperty(new PropertyResult(
                name: $name,
                type: $details['type'],
                fromDocBlock: true,
                readOnly: $details['readOnly'],
                writeOnly: $details['writeOnly'],
            ));
        }

        $methods = $this->docBlockParser->parseMethods($docComment->getText());

        foreach ($methods as $name => $type) {
            $scope = $this->scope->newChildScope();
            $scope->setMethodName($name);
            $scope->setEntityType(EntityType::METHOD_TYPE);
            $scope->addReturnType($type, 0);

            $methodResult = new MethodResult(
                name: $scope->methodName(),
            );

            foreach ($scope->parameters() as $name => $type) {
                $methodResult->addParameter($name, $type);
            }

            foreach ($scope->returnTypes() as $returnType) {
                $methodResult->addReturnType($returnType['type'], $returnType['lineNumber']);
            }

            $result->addMethod($methodResult);
        }
    }
}
