<?php
declare(strict_types=1);

namespace Crustum\Investigator\Visitor;

use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Debug\Debug;
use Crustum\Investigator\Resolver\NodeResolver;
use PhpParser\Node;
use PhpParser\NodeAbstract;
use PhpParser\NodeVisitorAbstract;

/**
 * Walks the parsed file, resolving every node with the node resolver.
 */
class TypeResolver extends NodeVisitorAbstract
{
    /**
     * @var \Crustum\Investigator\Analysis\Scope
     */
    protected Scope $scope;

    /**
     * @param \Crustum\Investigator\Resolver\NodeResolver $resolver Node resolver
     */
    public function __construct(
        protected NodeResolver $resolver,
    ) {
    }

    /**
     * Read the scope being built.
     *
     * @return \Crustum\Investigator\Analysis\Scope
     */
    public function scope(): Scope
    {
        return $this->scope;
    }

    /**
     * Replace the scope being built.
     *
     * @param \Crustum\Investigator\Analysis\Scope $scope Scope to continue with
     * @return void
     */
    public function setScope(Scope $scope): void
    {
        $this->scope = $scope;
    }

    /**
     * Start a fresh scope for a path.
     *
     * @param string $path Analyzed path
     * @return void
     */
    public function newScope(string $path): void
    {
        $this->scope = new Scope();
        $this->scope->setPath($path);
    }

    /**
     * Resolve an entered node, continuing with the returned scope.
     *
     * @param \PhpParser\Node $node Entered node
     * @return int|null
     */
    public function enterNode(Node $node): ?int
    {
        Debug::increaseDepth();

        if (Debug::$logLevel >= Debug::TRACE) {
            Debug::log('Entering Node: ' . $node->getType() . ' ' . $node->getStartLine());
        }

        if ($node instanceof NodeAbstract) {
            [, $scope] = $this->resolver->fromWithScope($node, $this->scope);

            $this->scope = $scope;
        }

        return null;
    }

    /**
     * Handle a left node, continuing with the returned scope.
     *
     * @param \PhpParser\Node $node Left node
     * @return int|null
     */
    public function leaveNode(Node $node): ?int
    {
        if ($node instanceof NodeAbstract) {
            $this->scope = $this->resolver->exitNode($node, $this->scope);
        }

        Debug::decreaseDepth();

        return null;
    }
}
