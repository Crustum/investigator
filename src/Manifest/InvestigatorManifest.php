<?php
declare(strict_types=1);

namespace Crustum\Investigator\Manifest;

use Crustum\Investigator\InvestigatorPlugin;
use Crustum\PluginManifest\Manifest\ManifestOps;

/**
 * Standalone manifest provider for Crustum/Investigator.
 *
 * Plain class without interface or trait dependencies, so the plugin loads
 * and runs without `crustum/plugin-manifest` installed. Discovered by the
 * installer through the provider convention when the plugin class itself
 * provides no manifest. All package references stay inside method bodies,
 * which only execute when the installer (and therefore the package) exists.
 */
final class InvestigatorManifest
{
    /**
     * Plugin install assets via crustum/plugin-manifest.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function manifest(): array
    {
        $pluginPath = dirname(__DIR__, 2);
        $plugin = ManifestOps::pluginName(InvestigatorPlugin::class);

        return array_merge(
            ManifestOps::manifestConfig(
                $plugin,
                $pluginPath . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'investigator.php',
                CONFIG . 'investigator.php',
                false,
            ),
            ManifestOps::manifestBootstrapAppend(
                $plugin,
                "if (file_exists(CONFIG . 'investigator.php')) {\n    Configure::load('investigator', 'default');\n}",
                '// Investigator Plugin Configuration',
            ),
            ManifestOps::manifestStarRepo($plugin, 'Crustum/investigator'),
        );
    }
}
