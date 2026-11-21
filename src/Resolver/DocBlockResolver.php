<?php
declare(strict_types=1);

namespace Crustum\Investigator\Resolver;

use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\DocBlockResolver\AbstractResolver;
use Crustum\Investigator\Reflector\Reflector;
use PhpParser\Node\Expr\CallLike;
use PHPStan\PhpDocParser\Ast\Node;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use RuntimeException;

/**
 * Resolves doc block nodes to types with the current scope and reflector.
 */
class DocBlockResolver
{
    /**
     * @var \PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode
     */
    protected PhpDocNode $parsed;

    /**
     * @var \PhpParser\Node\Expr\CallLike|null
     */
    protected ?CallLike $referenceNode = null;

    /**
     * @var array<string, mixed>
     */
    protected array $resolved = [];

    /**
     * @param \Crustum\Investigator\Reflector\Reflector $reflector Reflector
     */
    public function __construct(
        protected Reflector $reflector,
    ) {
    }

    /**
     * Hold a reference node for conditional resolutions.
     *
     * @param \PhpParser\Node\Expr\CallLike|null $node Reference node
     * @return static
     */
    public function setReferenceNode(?CallLike $node = null): self
    {
        $this->referenceNode = $node;

        return $this;
    }

    /**
     * Hold the parsed doc block being resolved.
     *
     * @param \PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode $parsed Parsed doc block
     * @return static
     */
    public function setParsed(PhpDocNode $parsed): self
    {
        $this->parsed = $parsed;

        return $this;
    }

    /**
     * Resolve a doc block node with the current scope.
     *
     * @param \PHPStan\PhpDocParser\Ast\Node $node Doc block node
     * @param \Crustum\Investigator\Analysis\Scope $scope Current scope
     * @return mixed
     */
    public function from(Node $node, Scope $scope): mixed
    {
        $className = $this->getClassName($node);

        if (!is_subclass_of($className, AbstractResolver::class)) {
            throw new RuntimeException('Unknown doc block resolver: ' . $className);
        }

        return new $className(
            $this,
            $this->parsed,
            $this->referenceNode,
            $scope,
            $this->reflector,
        )->resolve($node);
    }

    /**
     * Map a doc block node class to its resolver class name.
     *
     * Callers verify the mapped name with is_subclass_of() before
     * instantiating it.
     *
     * @param \PHPStan\PhpDocParser\Ast\Node $node Doc block node
     * @return string
     */
    protected function getClassName(Node $node): string
    {
        return $this->resolved[$node::class] ??= static::resolveClassName($node::class);
    }

    /**
     * Map a doc block node class name to its resolver class name.
     *
     * Callers verify the mapped name with is_subclass_of() before
     * instantiating it.
     *
     * @param class-string $className Node class name
     * @return string
     */
    protected static function resolveClassName(string $className): string
    {
        $suffix = substr($className, (int)strpos($className, 'Ast\\') + 4);

        return 'Crustum\\Investigator\\DocBlockResolver\\' . $suffix;
    }
}
