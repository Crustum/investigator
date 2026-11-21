<?php
declare(strict_types=1);

namespace Crustum\Investigator\DocBlockResolver;

use Crustum\Investigator\Analysis\Resolver as AnalysisResolver;
use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Investigator\Debug\Debug;
use Crustum\Investigator\Parser\DocBlockParser;
use Crustum\Investigator\Parser\Parser;
use Crustum\Investigator\Reflector\Reflector;
use Crustum\Investigator\Resolver\DocBlockResolver;
use Crustum\Investigator\Resolver\NodeResolver;
use PhpParser\Node\Expr\CallLike;
use PHPStan\PhpDocParser\Ast\Node;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;

/**
 * Base class for doc block node resolvers.
 *
 * @method mixed resolve(\PHPStan\PhpDocParser\Ast\Node $node)
 */
abstract class AbstractResolver
{
    /**
     * @var \Crustum\Investigator\Parser\DocBlockParser|null
     */
    protected ?DocBlockParser $docBlockParser = null;

    /**
     * @var \Crustum\Investigator\Resolver\NodeResolver|null
     */
    protected ?NodeResolver $nodeResolver = null;

    /**
     * @var \Crustum\Investigator\Parser\Parser|null
     */
    protected ?Parser $parser = null;

    /**
     * @var \Crustum\Investigator\Analyzer\Analyzer|null
     */
    protected ?Analyzer $analyzer = null;

    /**
     * @var \Crustum\Investigator\Analysis\Resolver|null
     */
    protected ?AnalysisResolver $appResolver = null;

    /**
     * @param \Crustum\Investigator\Resolver\DocBlockResolver $typeResolver Doc block resolver
     * @param \PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode $parsed Parsed doc block
     * @param \PhpParser\Node\Expr\CallLike|null $referenceNode Reference node
     * @param \Crustum\Investigator\Analysis\Scope $scope Current scope
     * @param \Crustum\Investigator\Reflector\Reflector $reflector Reflector
     */
    public function __construct(
        public DocBlockResolver $typeResolver,
        protected PhpDocNode $parsed,
        protected ?CallLike $referenceNode,
        protected Scope $scope,
        protected Reflector $reflector,
    ) {
    }

    /**
     * Resolve a doc block node with the current scope and parsed doc block.
     *
     * @param \PHPStan\PhpDocParser\Ast\Node $node Doc block node
     * @return mixed
     */
    protected function from(Node $node): mixed
    {
        if (Debug::$logLevel >= Debug::TRACE) {
            Debug::log('Resolving DocBlock: ' . $node::class);
        }

        return $this->typeResolver
            ->setParsed($this->parsed)
            ->setReferenceNode($this->referenceNode)
            ->from($node, $this->scope);
    }
}
