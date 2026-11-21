<?php
declare(strict_types=1);

namespace Crustum\Investigator\Trait;

use Cake\Core\ContainerInterface;
use Crustum\Investigator\Analysis\Resolver;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Investigator\Analyzer\ModelAnalyzer;
use Crustum\Investigator\Analyzer\ResourceAnalyzer;
use Crustum\Investigator\Parser\DocBlockParser;
use Crustum\Investigator\Parser\Parser;
use Crustum\Investigator\Reflector\Reflector;
use Crustum\Investigator\Resolver\NodeResolver;

/**
 * Lazily resolves shared engine services from the plugin container.
 *
 * There is no global application helper in CakePHP, so the container is handed
 * in once — by the plugin services and by the test bootstrap — and every
 * getter resolves from it on first use.
 */
trait LazilyLoadsDependenciesTrait
{
    /**
     * Hand the plugin container to every class using this trait.
     *
     * The container lives on the reflector so all users share one copy:
     * trait static properties would be copied per using class.
     *
     * @param \Cake\Core\ContainerInterface $container Plugin container
     * @return void
     */
    public static function setContainer(ContainerInterface $container): void
    {
        Reflector::setPluginContainer($container);
    }

    /**
     * Read the plugin container.
     *
     * @return \Cake\Core\ContainerInterface
     */
    protected static function container(): ContainerInterface
    {
        return Reflector::pluginContainer();
    }

    /**
     * Read the shared doc block parser.
     *
     * @return \Crustum\Investigator\Parser\DocBlockParser
     */
    protected function getDocBlockParser(): DocBlockParser
    {
        return $this->docBlockParser ??= static::container()->get(DocBlockParser::class);
    }

    /**
     * Read the shared node resolver.
     *
     * @return \Crustum\Investigator\Resolver\NodeResolver
     */
    protected function getNodeResolver(): NodeResolver
    {
        return $this->nodeResolver ??= static::container()->get(NodeResolver::class);
    }

    /**
     * Read the shared parser.
     *
     * @return \Crustum\Investigator\Parser\Parser
     */
    protected function getParser(): Parser
    {
        return $this->parser ??= static::container()->get(Parser::class);
    }

    /**
     * Read the shared analyzer.
     *
     * @return \Crustum\Investigator\Analyzer\Analyzer
     */
    protected function getAnalyzer(): Analyzer
    {
        return $this->analyzer ??= static::container()->get(Analyzer::class);
    }

    /**
     * Read the shared analysis resolver.
     *
     * @return \Crustum\Investigator\Analysis\Resolver
     */
    protected function getResolver(): Resolver
    {
        return $this->appResolver ??= static::container()->get(Resolver::class);
    }

    /**
     * Read the shared resource analyzer.
     *
     * @return mixed
     */
    protected function getResourceAnalyzer(): mixed
    {
        return static::container()->get(ResourceAnalyzer::class);
    }

    /**
     * Read the shared model analyzer.
     *
     * The model analyzer lands in P5 with the Cake Table+Entity rewrite; until
     * then the lookup only runs behind model guards that cannot match. The
     * class name stays a string literal so static analysis does not require
     * the not-yet-ported class.
     *
     * @return mixed
     */
    protected function getModelAnalyzer(): mixed
    {
        return static::container()->get(ModelAnalyzer::class);
    }
}
