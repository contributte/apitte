<?php declare(strict_types = 1);

namespace Apitte\Core\DI\Plugin;

use Apitte\Core\DI\Config\CoreSchemaConfig;
use Apitte\Core\DI\Config\NeonLoaderConfig;
use Apitte\Core\DI\Config\SchemaLoadersConfig;
use Apitte\Core\DI\Loader\ILoader;
use Apitte\Core\DI\Loader\NeonLoader;
use Apitte\Core\Schema\SchemaBuilder;
use Apitte\Core\Schema\Serialization\ArrayHydrator;
use Apitte\Core\Schema\Serialization\ArraySerializer;
use Apitte\Core\Schema\Serialization\IDecorator;
use Apitte\Core\Schema\Validation\IValidation;
use Apitte\Core\Schema\Validation\RequestParameterValidation;
use Apitte\Core\Schema\Validator\SchemaBuilderValidator;
use Nette\DI\Config\Adapters\NeonAdapter;
use Nette\DI\Definitions\ServiceDefinition;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
use Nette\Utils\Arrays;

/**
 * @extends Plugin<CoreSchemaConfig>
 */
class CoreSchemaPlugin extends Plugin
{

	/** @var IDecorator[] */
	public static array $decorators = [];

	public static function getName(): string
	{
		return 'schema';
	}

	/**
	 * Decorate services
	 */
	public function beforePluginCompile(): void
	{
		// Receive container builder
		$builder = $this->getContainerBuilder();

		// Register services
		$builder->addDefinition($this->extensionPrefix('core.schema.hydrator'))
			->setFactory(ArrayHydrator::class);

		$schemaDefinition = $builder->getDefinition($this->extensionPrefix('core.schema'));
		assert($schemaDefinition instanceof ServiceDefinition);
		$schemaDefinition->setFactory('@' . $this->extensionPrefix('core.schema.hydrator') . '::hydrate', [$this->escapeReferences($this->compileSchema())]);
	}

	protected function getConfigSchema(): Schema
	{
		return Expect::from(new CoreSchemaConfig(), [
			'loaders' => Expect::from(new SchemaLoadersConfig(), [
				'neon' => Expect::from(new NeonLoaderConfig(), [
					'files' => Expect::arrayOf('string'),
				]),
			]),
		]);
	}

	/**
	 * @return mixed[]
	 */
	protected function compileSchema(): array
	{
		// Instance schema builder
		$builder = new SchemaBuilder();

		// Load schema
		$builder = $this->loadSchema($builder);

		// Validate schema
		$builder = $this->validateSchema($builder);

		// Update schema at compile-time
		foreach (self::$decorators as $decorator) {
			$decorator->decorate($builder);
		}

		// Convert schema to array (for DI)
		$generator = new ArraySerializer();

		return $generator->serialize($builder);
	}

	protected function loadSchema(SchemaBuilder $builder): SchemaBuilder
	{
		$loaders = $this->config->loaders;

		if ($loaders->annotations->enable) {
			if (!class_exists($loaders->annotations->loader)) {
				throw new \RuntimeException(sprintf('Annotation loader class %s does not exist', $loaders->annotations->loader));
			}

			if (!is_subclass_of($loaders->annotations->loader, ILoader::class)) {
				throw new \RuntimeException(sprintf('Annotation loader class %s must be subclass of %s', $loaders->annotations->loader, ILoader::class));
			}

			$loader = new $loaders->annotations->loader($this->getContainerBuilder());
			$builder = $loader->load($builder);
		}

		if ($loaders->neon->enable) {
			$files = $loaders->neon->files;

			// Load schema from files
			$adapter = new NeonAdapter();
			$schema = [];

			foreach ($files as $file) {
				$schema = Arrays::mergeTree($schema, $adapter->load($file));
			}

			$loader = new NeonLoader($this->unescapeReferences($schema));
			$builder = $loader->load($builder);
		}

		return $builder;
	}

	protected function validateSchema(SchemaBuilder $builder): SchemaBuilder
	{
		/** @var class-string<IValidation>[] $validations */
		$validations = $this->config->validations;

		$validator = new SchemaBuilderValidator();

		// Add all validators at compile-time
		foreach ($validations as $validation) {
			$validator->add(new $validation());
		}

		/** @var ?CoreMappingPlugin $coreMappingPlugin */
		$coreMappingPlugin = $this->compiler->getPlugin(CoreMappingPlugin::getName());

		if ($coreMappingPlugin !== null) {
			$validator->add(new RequestParameterValidation($coreMappingPlugin->getAllowedTypes()));
		}

		// Validate schema
		$validator->validate($builder);

		return $builder;
	}

	/**
	 * Texts starting with @ (e.g. in descriptions) must be escaped, otherwise they are considered to be references to services
	 *
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function escapeReferences(array $schema): array
	{
		return array_map(fn (mixed $value): mixed => match (true) {
			is_array($value) => $this->escapeReferences($value),
			is_string($value) && str_starts_with($value, '@') => '@' . $value,
			default => $value,
		}, $schema);
	}

	/**
	 * NeonAdapter escapes quoted texts starting with @, escaping is reverted because texts from all loaders are escaped at once
	 *
	 * @param mixed[] $schema
	 * @return mixed[]
	 */
	private function unescapeReferences(array $schema): array
	{
		$unescape = static fn (mixed $value): mixed => is_string($value) && str_starts_with($value, '@@') ? substr($value, 1) : $value;
		$unescaped = [];

		foreach ($schema as $key => $value) {
			$unescaped[$unescape($key)] = is_array($value) ? $this->unescapeReferences($value) : $unescape($value);
		}

		return $unescaped;
	}

}
