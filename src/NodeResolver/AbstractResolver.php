<?php
declare(strict_types=1);

namespace Crustum\Investigator\NodeResolver;

use Crustum\Investigator\Analysis\Resolver as AnalysisResolver;
use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Investigator\Debug\Debug;
use Crustum\Investigator\Parser\DocBlockParser;
use Crustum\Investigator\Parser\Parser;
use Crustum\Investigator\Reflector\Reflector;
use Crustum\Investigator\Resolver\NodeResolver;
use PhpParser\NodeAbstract;

/**
 * Base class for node resolvers.
 *
 * Every resolver implements resolve(), but each one narrows the parameter to
 * the node type it handles, so the base class cannot declare it without
 * breaking parameter contravariance.
 *
 * @method mixed resolve(\PhpParser\NodeAbstract $node)
 */
abstract class AbstractResolver
{
    /**
     * @var \Crustum\Investigator\Analysis\Scope
     */
    protected Scope $scope;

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
     * @param \Crustum\Investigator\Resolver\NodeResolver $nodeResolver Node resolver
     * @param \Crustum\Investigator\Parser\DocBlockParser $docBlockParser Doc block parser
     * @param \Crustum\Investigator\Reflector\Reflector $reflector Reflector
     */
    public function __construct(
        protected NodeResolver $nodeResolver,
        protected DocBlockParser $docBlockParser,
        protected Reflector $reflector,
    ) {
    }

    /**
     * Attach the scope in progress, propagating it to shared collaborators.
     *
     * @param \Crustum\Investigator\Analysis\Scope $scope Current scope
     * @return void
     */
    public function setScope(Scope $scope): void
    {
        $this->scope = $scope;
        $this->reflector->setScope($scope);
        $this->docBlockParser->setScope($scope);
    }

    /**
     * Handle a node exit.
     *
     * @param \PhpParser\NodeAbstract $node Exited node
     * @return void
     */
    public function onExit(NodeAbstract $node): void
    {
    }

    /**
     * Read the scope after a node exit.
     *
     * @return \Crustum\Investigator\Analysis\Scope
     */
    public function exitScope(): Scope
    {
        return $this->scope;
    }

    /**
     * Resolve a parser node with the current scope.
     *
     * @param \PhpParser\NodeAbstract $node Node to resolve
     * @return mixed
     */
    protected function from(NodeAbstract $node): mixed
    {
        if (Debug::$logLevel >= Debug::TRACE) {
            Debug::log('Analyzing Node: ' . $node->getType());
        }

        return $this->nodeResolver->from($node, $this->scope);
    }

    /**
     * Resolve a parser node with condition analysis paused.
     *
     * @param \PhpParser\NodeAbstract $node Node to resolve
     * @return mixed
     */
    protected function fromOutsideOfCondition(NodeAbstract $node): mixed
    {
        $this->scope->pauseConditionAnalysis();
        $result = $this->from($node);
        $this->scope->resumeConditionAnalysis();

        return $result;
    }

    /**
     * Read the scope in progress.
     *
     * @return \Crustum\Investigator\Analysis\Scope
     */
    public function scope(): Scope
    {
        return $this->scope;
    }
}
