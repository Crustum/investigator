<?php
declare(strict_types=1);

namespace Crustum\Investigator;

use Cake\Core\BasePlugin;
use Cake\Core\Configure;
use Cake\Core\ContainerInterface;
use Cake\Core\PluginApplicationInterface;
use Crustum\Investigator\Analysis\Resolver as AnalysisResolver;
use Crustum\Investigator\Analyzer\Analyzer;
use Crustum\Investigator\Analyzer\ArrayableResolver;
use Crustum\Investigator\Analyzer\ModelAnalyzer;
use Crustum\Investigator\Analyzer\ResourceAnalyzer;
use Crustum\Investigator\Parser\DocBlockParser as InvestigatorDocBlockParser;
use Crustum\Investigator\Parser\Parser as InvestigatorParser;
use Crustum\Investigator\Reflector\Reflector;
use Crustum\Investigator\Resolver\DocBlockResolver;
use Crustum\Investigator\Resolver\NodeResolver;
use Override;
use PhpParser\NodeFinder;
use PhpParser\Parser as PhpParserParser;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;

/**
 * Plugin for Crustum/Investigator
 */
class InvestigatorPlugin extends BasePlugin
{
    /**
     * @inheritDoc
     */
    #[Override]
    public function bootstrap(PluginApplicationInterface $app): void
    {
        parent::bootstrap($app);

        if (!Configure::check('Investigator')) {
            if (file_exists(CONFIG . 'investigator.php')) {
                Configure::load('investigator', 'default');
            } elseif (file_exists($this->getConfigPath() . 'investigator.php')) {
                Configure::load('Crustum/Investigator.investigator', 'default', false);
            }
        }
    }

    /**
     * Register the analyzer engine services.
     *
     * Bindings are explicit constructor wirings: the Cake container does not
     * autowire, and the engine graph is cyclic, so each service resolves its
     * collaborators lazily through the shared container.
     *
     * @param \Cake\Core\ContainerInterface $container Application container
     * @return void
     */
    #[Override]
    public function services(ContainerInterface $container): void
    {
        Reflector::setContainer($container);

        $container->addShared(Reflector::class);
        $container->addShared(DocBlockResolver::class)
            ->addArgument(Reflector::class);
        $container->addShared(InvestigatorDocBlockParser::class)
            ->addArgument(DocBlockResolver::class);
        $container->addShared(NodeResolver::class)
            ->addArgument(InvestigatorDocBlockParser::class)
            ->addArgument(Reflector::class);
        $container->addShared(Standard::class);
        $container->addShared(NodeFinder::class);
        $container->addShared(PhpParserParser::class, fn(): PhpParserParser => new ParserFactory()->createForHostVersion());
        $container->addShared(InvestigatorParser::class)
            ->addArgument(Standard::class)
            ->addArgument(NodeResolver::class)
            ->addArgument(PhpParserParser::class)
            ->addArgument(NodeFinder::class);
        $container->addShared(Analyzer::class)
            ->addArgument(InvestigatorParser::class);
        $container->addShared(ArrayableResolver::class)
            ->addArgument(Analyzer::class);
        $container->addShared(ModelAnalyzer::class)
            ->addArgument(Reflector::class)
            ->addArgument(Analyzer::class)
            ->addArgument(ArrayableResolver::class);
        $container->addShared(ResourceAnalyzer::class)
            ->addArgument(Analyzer::class)
            ->addArgument(ModelAnalyzer::class);
        $container->addShared(AnalysisResolver::class);
    }
}
