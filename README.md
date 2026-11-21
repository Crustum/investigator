# CakePHP Investigator Plugin

The **Investigator** plugin is a static analysis tool for CakePHP applications. It parses and analyzes PHP files to extract comprehensive metadata about classes, methods, properties, return types, and more — making this information available in a structured, consumable format for use by other tools and packages.

Investigator analyzes files through the shared `Analyzer` engine (file path or class name in, analyzed `Scope` and `ClassLikeResult` out). Ignore markers hide selected members from results, a `Type` factory system represents PHP types, and `AnalyzedCache` speeds up repeated analysis with in-memory and signed disk persistence. Cake-specific analyzers merge `Table` schema, associations, and `Entity` virtuals into results, and read the serializable entity shape as the API resource surface. Engine services are wired through the plugin's `services()` bindings with constructor injection.

## Requirements

* PHP 8.4+

See [Versions.md](docs/Versions.md) for the supported CakePHP versions.

## Documentation

For documentation, as well as tutorials, see the [docs](docs/index.md) directory of this repository.

## License

Licensed under the [MIT](http://www.opensource.org/licenses/mit-license.php) License. Redistributions of the source code included in this repository must retain the copyright notice found in each file.
