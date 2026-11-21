<?php
declare(strict_types=1);

namespace Crustum\Investigator\Parser;

use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Analyzed\ClassLikeResult;
use Crustum\Investigator\Analyzed\MethodResult;
use Crustum\Investigator\Resolver\NodeResolver;
use Crustum\Investigator\Support\Markers;
use Crustum\Investigator\Visitor\TypeResolver;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\Parser as PhpParserParser;
use PhpParser\PrettyPrinter\Standard;
use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;
use SplFileInfo;

/**
 * Parses PHP files into analyzed scopes.
 *
 * Resolving a node can analyze another file, which lands back here while this
 * traversal is still running. The traverser and both visitors carry the state
 * of the file they are walking, so each parse gets its own set rather than
 * having the nested file overwrite the outer file's imports halfway through.
 */
class Parser
{
    /**
     * @param \PhpParser\PrettyPrinter\Standard $prettyPrinter Pretty printer
     * @param \Crustum\Investigator\Resolver\NodeResolver $resolver Node resolver
     * @param \PhpParser\Parser $parser PHP parser
     * @param \PhpParser\NodeFinder $nodeFinder Node finder
     */
    public function __construct(
        protected Standard $prettyPrinter,
        protected NodeResolver $resolver,
        protected PhpParserParser $parser,
        protected NodeFinder $nodeFinder,
    ) {
    }

    /**
     * Parse code into analyzed scopes.
     *
     * @param \ReflectionClass<object>|\ReflectionFunction|\ReflectionMethod|\SplFileInfo|string $code Code or file reference
     * @param string $path Analyzed path
     * @return list<\Crustum\Investigator\Analysis\Scope>
     */
    public function parse(
        string|ReflectionClass|ReflectionFunction|ReflectionMethod|SplFileInfo $code,
        string $path,
    ): array {
        return [$this->flipScope($this->parseCode($code, $path))];
    }

    /**
     * Walk to the outermost scope.
     *
     * @param \Crustum\Investigator\Analysis\Scope $scope Inner scope
     * @return \Crustum\Investigator\Analysis\Scope
     */
    protected function flipScope(Scope $scope): Scope
    {
        while ($scope->parent() instanceof Scope) {
            $scope = $scope->parent();
        }

        return $scope;
    }

    /**
     * Parse a file into parser nodes.
     *
     * @param string $path File path
     * @return list<\PhpParser\Node\Stmt>|null
     */
    public function parseFile(string $path): ?array
    {
        $code = file_get_contents($path);

        if (!is_string($code)) {
            return null;
        }

        $nodes = $this->parser->parse($code);

        return $nodes === null ? null : array_values($nodes);
    }

    /**
     * Parse code into its outermost scope.
     *
     * @param \ReflectionClass<object>|\ReflectionFunction|\ReflectionMethod|\SplFileInfo|string $code Code or file reference
     * @param string $path Analyzed path
     * @return \Crustum\Investigator\Analysis\Scope
     */
    protected function parseCode(
        string|ReflectionClass|ReflectionFunction|ReflectionMethod|SplFileInfo $code,
        string $path,
    ): Scope {
        if ($code instanceof SplFileInfo) {
            $contents = file_get_contents($code->getPathname());
            $code = is_string($contents) ? $contents : '';
        } elseif (!is_string($code)) {
            $fileName = $code->getFileName();
            $contents = is_string($fileName) ? file_get_contents($fileName) : false;
            $code = is_string($contents) ? $contents : '';
        }

        $typeResolver = new TypeResolver($this->resolver);
        $typeResolver->newScope($path);
        $typeResolver->scope()->setIgnoreMarkerComments(Markers::markerComments($code));

        $traverser = new NodeTraverser();
        $traverser->addVisitor(new NameResolver(null, ['preserveOriginalNames' => true]));
        $traverser->addVisitor($typeResolver);

        $traverser->traverse($this->parser->parse($code));

        return $typeResolver->scope();
    }

    /**
     * Analyze one method of the file in the given scope.
     *
     * @param \ReflectionMethod $method Method to analyze
     * @param \Crustum\Investigator\Analysis\Scope $scope Current scope
     * @return \Crustum\Investigator\Analyzed\MethodResult|null
     */
    public function parseMethod(ReflectionMethod $method, Scope $scope): ?MethodResult
    {
        $result = $scope->result();
        $path = $method->getFileName();

        if (!$result instanceof ClassLikeResult || $path === false) {
            return null;
        }

        $nodes = $this->parseFile($path);
        $nodes = new NodeTraverser(new NameResolver(null, ['preserveOriginalNames' => true]))->traverse($nodes);

        $class = $this->nodeFinder->findFirst($nodes, fn(Node $node): bool => $node instanceof Node\Stmt\ClassLike
            && $node->namespacedName?->toString() === $method->getDeclaringClass()->getName());
        $node = $class instanceof Node\Stmt\ClassLike ? $class->getMethod($method->getName()) : null;

        if (!$node instanceof ClassMethod) {
            return null;
        }

        $typeResolver = new TypeResolver($this->resolver);
        $typeResolver->setScope($scope);
        new NodeTraverser($typeResolver)->traverse([$node]);

        return $result->getMethod($method->getName());
    }

    /**
     * Read the node finder.
     *
     * @return \PhpParser\NodeFinder
     */
    public function nodeFinder(): NodeFinder
    {
        return $this->nodeFinder;
    }

    /**
     * Read the pretty printer.
     *
     * @return \PhpParser\PrettyPrinter\Standard
     */
    public function printer(): Standard
    {
        return $this->prettyPrinter;
    }
}
