<?php
declare(strict_types=1);

namespace Crustum\Investigator\Parser;

use Crustum\Investigator\Analysis\Scope;
use Crustum\Investigator\Resolver\DocBlockResolver;
use Crustum\Investigator\Type\Contract\Type as TypeContract;
use Crustum\Investigator\Type\Type;
use PhpParser\Node\Expr\CallLike;
use PHPStan\PhpDocParser\Ast\PhpDoc\MixinTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\UsesTagValueNode;
use PHPStan\PhpDocParser\Lexer\Lexer;
use PHPStan\PhpDocParser\Parser\ConstExprParser;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPStan\PhpDocParser\Parser\TokenIterator;
use PHPStan\PhpDocParser\Parser\TypeParser;
use PHPStan\PhpDocParser\ParserConfig;
use function Cake\Collection\collection;

/**
 * Parses doc blocks and resolves their tags to types with the current scope.
 */
class DocBlockParser
{
    /**
     * @var \PhpParser\Node\Expr\CallLike|null
     */
    protected ?CallLike $node = null;

    /**
     * @var \PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode
     */
    protected PhpDocNode $parsed;

    /**
     * @var \PHPStan\PhpDocParser\Lexer\Lexer
     */
    protected Lexer $lexer;

    /**
     * @var \PHPStan\PhpDocParser\Parser\PhpDocParser
     */
    protected PhpDocParser $phpDocParser;

    /**
     * @var \Crustum\Investigator\Analysis\Scope
     */
    protected Scope $scope;

    /**
     * @var array<string, \PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode>
     */
    protected array $cached = [];

    /**
     * @param \Crustum\Investigator\Resolver\DocBlockResolver $typeResolver Doc block resolver
     */
    public function __construct(
        protected DocBlockResolver $typeResolver,
    ) {
        $config = new ParserConfig(usedAttributes: []);
        $constExprParser = new ConstExprParser($config);
        $typeParser = new TypeParser($config, $constExprParser);

        $this->lexer = new Lexer($config);
        $this->phpDocParser = new PhpDocParser($config, $typeParser, $constExprParser);
    }

    /**
     * Attach the scope resolutions run against.
     *
     * @param \Crustum\Investigator\Analysis\Scope $scope Current scope
     * @return void
     */
    public function setScope(Scope $scope): void
    {
        $this->scope = $scope;
    }

    /**
     * Resolve the return tags of a doc block.
     *
     * @param string $docBlock Doc block text
     * @param \PhpParser\Node\Expr\CallLike|null $node Reference node
     * @return list<mixed>
     */
    public function parseReturn(string $docBlock, ?CallLike $node = null): array
    {
        $this->node = $node;
        $this->parse($docBlock);

        $returnTypeValues = $this->parsed->getReturnTagValues();

        /** @var list<mixed> $resolved */
        $resolved = array_values(array_map($this->resolve(...), $returnTypeValues));

        return $resolved;
    }

    /**
     * Resolve the var tags of a doc block to a single type.
     *
     * @param string $docBlock Doc block text
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    public function parseVar(string $docBlock): ?TypeContract
    {
        $this->parse($docBlock);

        $varTagValues = $this->parsed->getVarTagValues();

        if (count($varTagValues) === 0) {
            return null;
        }

        $result = array_values(
            array_unique(
                array_map(
                    $this->resolve(...),
                    $varTagValues,
                ),
            ),
        );

        if (count($result) === 1) {
            return $result[0];
        }

        return Type::union(...$result);
    }

    /**
     * Resolve the param tag naming a parameter.
     *
     * @param string $docBlock Doc block text
     * @param string $name Parameter name
     * @return \Crustum\Investigator\Type\Contract\Type|null
     */
    public function parseParam(string $docBlock, string $name): ?TypeContract
    {
        $this->parse($docBlock);

        $paramTags = $this->parsed->getParamTagValues();

        $this->parseTemplateTags($docBlock);

        $value = collection($paramTags)
            ->filter(fn($tag): bool => ltrim($tag->parameterName, '$') === ltrim($name, '$'))
            ->first();

        if ($value) {
            return $this->resolve($value);
        }

        return null;
    }

    /**
     * Resolve the template tags of a doc block into the current scope.
     *
     * @param string $docBlock Doc block text
     * @return list<\PHPStan\PhpDocParser\Ast\PhpDoc\TemplateTagValueNode>
     */
    public function parseTemplateTags(string $docBlock): array
    {
        $this->parse($docBlock);

        $templateTags = array_values(array_map($this->resolve(...), $this->parsed->getTemplateTagValues()));

        $this->scope->setTemplateTags($templateTags);

        /** @var list<\PHPStan\PhpDocParser\Ast\PhpDoc\TemplateTagValueNode> $tagValues */
        $tagValues = array_values($this->parsed->getTemplateTagValues());

        return $tagValues;
    }

    /**
     * Resolve the property tags of a doc block keyed by property name.
     *
     * @param string $docBlock Doc block text
     * @return array<string, array{type: mixed, readOnly: bool, writeOnly: bool}>
     */
    public function parseProperties(string $docBlock): array
    {
        $this->parse($docBlock);

        $readWriteTags = $this->parsed->getPropertyTagValues();
        $readTags = $this->parsed->getPropertyReadTagValues();
        $writeTags = $this->parsed->getPropertyWriteTagValues();

        $extractName = fn($node): string => ltrim($node->propertyName, '$');

        $readWriteNames = array_map($extractName, $readWriteTags);
        $readNames = array_map($extractName, $readTags);
        $writeNames = array_map($extractName, $writeTags);

        $result = [];

        foreach (array_merge($readWriteTags, $readTags, $writeTags) as $node) {
            $name = $extractName($node);
            $hasReadWrite = in_array($name, $readWriteNames, true);

            $result[$name] = [
                'type' => $this->resolve($node),
                'readOnly' => !$hasReadWrite && in_array($name, $readNames, true) && !in_array($name, $writeNames, true),
                'writeOnly' => !$hasReadWrite && in_array($name, $writeNames, true) && !in_array($name, $readNames, true),
            ];
        }

        return $result;
    }

    /**
     * Resolve the method tags of a doc block keyed by method name.
     *
     * @param string $docBlock Doc block text
     * @return array<string, mixed>
     */
    public function parseMethods(string $docBlock): array
    {
        $this->parse($docBlock);

        $result = [];

        foreach ($this->parsed->getMethodTagValues() as $value) {
            $result[$value->methodName] = $this->resolve($value->returnType);
        }

        return $result;
    }

    /**
     * Resolve the mixin tags of a doc block.
     *
     * @param string $docBlock Doc block text
     * @return list<mixed>
     */
    public function parseMixins(string $docBlock): array
    {
        $this->parse($docBlock);

        /** @var list<mixed> $mixins */
        $mixins = array_values(array_map(
            fn(MixinTagValueNode $node): mixed => $this->resolve($node->type),
            $this->parsed->getMixinTagValues(),
        ));

        return $mixins;
    }

    /**
     * Resolve `@use Trait<Type>` tags to their resolved generic types as
     * ClassType objects, with generic types resolved through the current scope.
     *
     * @param string $docBlock Doc block text
     * @return list<mixed>
     */
    public function parseUsesTags(string $docBlock): array
    {
        $this->parse($docBlock);

        /** @var list<mixed> $uses */
        $uses = array_values(array_map(
            fn(UsesTagValueNode $node): mixed => $this->resolve($node->type),
            $this->parsed->getUsesTagValues(),
        ));

        return $uses;
    }

    /**
     * Read the template parameter names declared by `@template` tags, without
     * updating the scope the way parseTemplateTags does.
     *
     * @param string $docBlock Doc block text
     * @return list<string>
     */
    public function getTemplateTagNames(string $docBlock): array
    {
        if (!$docBlock) {
            return [];
        }

        $this->parse($docBlock);

        /** @var list<string> $names */
        $names = array_values(array_map(fn($tag) => $tag->name, $this->parsed->getTemplateTagValues()));

        return $names;
    }

    /**
     * Parse a doc block, reusing the cached result.
     *
     * @param string $docBlock Doc block text
     * @return \PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocNode
     */
    protected function parse(string $docBlock): PhpDocNode
    {
        if (isset($this->cached[$docBlock])) {
            return $this->parsed = $this->cached[$docBlock];
        }

        $tokens = new TokenIterator($this->lexer->tokenize($docBlock));
        $this->parsed = $this->phpDocParser->parse($tokens);

        $this->cached[$docBlock] = $this->parsed;

        return $this->parsed;
    }

    /**
     * Resolve a parsed node with the current scope.
     *
     * @param mixed $value Parsed node
     * @return mixed
     */
    protected function resolve(mixed $value): mixed
    {
        return $this->typeResolver->setParsed($this->parsed)->setReferenceNode($this->node)->from($value, $this->scope);
    }
}
