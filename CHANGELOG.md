# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0]

Initial release of `crustum/investigator` (`Crustum\Investigator`).

CakePHP 5 static analysis: file/class analyzer, analyzed results, ignore markers, type system, caching, Cake model/resource analyzers.

### Added

- `Analyzer` engine: `analyze()` by file path and `analyzeClass()` by class name, returning the analyzed `Scope` (`analyzed()`) and class result (`result()`), wired as shared services via `InvestigatorPlugin::services()`
- Analyzed results: `ClassLikeResult` (methods, properties, constants, `extends`/`implements`, validation rules, `EntityInterface`-based `isArrayable` with `asArray()`/`asJson()`), `MethodResult` (return types, parameters, `isModelRelation()`), `PropertyResult`, `ConstantResult`
- Ignore markers: `Ignored` / `ConditionallyIgnored` contracts, `Markers` registry (`registerAttributes()`, `registerTags()`, `registerConditionResolver()`, `fromReflection()`), raw reads past the filter via `method()` / `property()`
- `Type` factory system (`TypeContract`): scalar, array, class, union, and intersection types with nullability/optionality handling, `Type::is()` / `Type::isSame()` checks
- `AnalyzedCache`: in-memory analysis cache with optional signed disk persistence, file-time and cross-file dependency invalidation (`setCacheDirectory()`, `enable()`, `enableDiskCache()`, `disable()`, `clear()`, `clearMemory()`)
- `ModelAnalyzer`: merges Cake `Table` schema columns, associations, and `Entity` virtuals into analysis results without breaking file analysis when the database is unavailable
- `ResourceAnalyzer`: entity-as-resource API shapes (`injectModelProperties()`, `resolveDataShape()`, `buildResourceResponse()`) over the same serialized surface `JsonView` encodes
- Scope information: namespace and `use` resolution plus variable/property state tracking across method bodies
- Config: `config/investigator.php` with the `Investigator.userEntity` key for the request user type, loaded from the plugin bootstrap
- Standalone `Manifest\InvestigatorManifest` provider: plugin manifest without a hard dependency on `crustum/plugin-manifest` (config file, bootstrap append, star repo)
- Pest test suite covering the analyzer engine, resolvers, model/resource analyzers, and markers
