<?php declare(strict_types = 1);

namespace Apitte\OpenApi\DI;

use Apitte\Core\DI\Plugin\Plugin;
use Apitte\Core\Exception\Logical\InvalidArgumentException;
use Apitte\OpenApi\SchemaBuilder;
use Apitte\OpenApi\SchemaDefinition\ArrayDefinition;
use Apitte\OpenApi\SchemaDefinition\BaseDefinition;
use Apitte\OpenApi\SchemaDefinition\CoreDefinition;
use Apitte\OpenApi\SchemaDefinition\Entity\EntityAdapter;
use Apitte\OpenApi\SchemaDefinition\JsonDefinition;
use Apitte\OpenApi\SchemaDefinition\NeonDefinition;
use Apitte\OpenApi\SchemaDefinition\YamlDefinition;
use Apitte\OpenApi\SchemaType\BaseSchemaType;
use Contributte\OpenApi\Tracy\SwaggerPanel;
use Nette\DI\Definitions\Statement;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
use Override;
use Tracy\Bar;

/**
 * @extends Plugin<OpenApiConfig>
 */
class OpenApiPlugin extends Plugin
{

	#[Override]
	public static function getName(): string
	{
		return 'openapi';
	}

	/**
	 * Register services
	 */
	#[Override]
	public function loadPluginConfiguration(): void
	{
		$builder = $this->getContainerBuilder();
		$global = $this->compiler->getExtension()->getConfig();
		$config = $this->config;

		$builder->addDefinition($this->prefix('entityAdapter'))
			->setFactory(EntityAdapter::class);

		$builder->addDefinition($this->prefix('schemaType'))
			->setFactory(BaseSchemaType::class);

		$coreDefinition = $builder->addDefinition($this->prefix('coreDefinition'))
			->setFactory(CoreDefinition::class);

		$schemaBuilder = $builder->addDefinition($this->prefix('schemaBuilder'))
			->setFactory(SchemaBuilder::class);

		if ($config->definitions === []) {
			$schemaBuilder
				->addSetup('addDefinition', [new Statement(BaseDefinition::class)])
				->addSetup('addDefinition', [$coreDefinition]);

			foreach ($config->files as $file) {
				if (str_ends_with($file, '.neon')) {
					$schemaBuilder->addSetup('addDefinition', [new Statement(NeonDefinition::class, [$file])]);
				} elseif (str_ends_with($file, '.yaml') || str_ends_with($file, '.yml')) {
					$schemaBuilder->addSetup('addDefinition', [new Statement(YamlDefinition::class, [$file])]);
				} elseif (str_ends_with($file, '.json')) {
					$schemaBuilder->addSetup('addDefinition', [new Statement(JsonDefinition::class, [$file])]);
				} else {
					throw new InvalidArgumentException(sprintf(
						'We cant parse file "%s" - unsupported file type',
						$file
					));
				}
			}

			$schemaBuilder->addSetup('addDefinition', [new Statement(ArrayDefinition::class, [$config->definition])]);
		} else {
			foreach ($config->definitions as $definitionName => $definitionConfig) {
				$definitionDef = $builder->addDefinition($this->prefix('definition.' . $definitionName))
					->setFactory($definitionConfig)
					->setAutowired(false);

				$schemaBuilder->addSetup('addDefinition', [$definitionDef]);
			}
		}

		if (!$global->debug) {
			return;
		}

		if (!$config->swaggerUi->panel) {
			return;
		}

		$builder->addDefinition($this->prefix('swaggerUi.panel'))
			->setFactory(SwaggerPanel::class)
			->addSetup('setUrl', [$config->swaggerUi->url])
			->addSetup('?->setSpecCallback(fn() => ?)', ['@self', new Statement('@' . $this->prefix('schemaBuilder') . '::build')])
			->addSetup('setExpansion', [$config->swaggerUi->expansion])
			->addSetup('setFilter', [$config->swaggerUi->filter])
			->addSetup('setTitle', [$config->swaggerUi->title])
			->setAutowired(false);
	}

	#[Override]
	public function beforePluginCompile(): void
	{
		$extension = $this->compiler->getExtension();
		$bar = $this->getContainerBuilder()->getByType(Bar::class);

		if ($bar === null || !$extension->getConfig()->debug || !$this->config->swaggerUi->panel) {
			return;
		}

		$extension->getInitialization()->addBody('$this->getService(?)->addPanel($this->getService(?));', [
			$bar,
			$this->prefix('swaggerUi.panel'),
		]);
	}

	#[Override]
	protected function getConfigSchema(): Schema
	{
		return Expect::from(new OpenApiConfig(), [
			'definitions' => Expect::arrayOf(Expect::anyOf(Expect::string(), Expect::type(Statement::class))),
			'files' => Expect::arrayOf('string'),
			'swaggerUi' => Expect::from(new SwaggerUiConfig(), [
				'expansion' => Expect::anyOf(...SwaggerPanel::EXPANSIONS)->default(SwaggerPanel::EXPANSION_LIST),
			]),
		]);
	}

}
