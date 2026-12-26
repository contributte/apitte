<?php declare(strict_types = 1);

namespace Apitte\Debug\DI;

use Apitte\Core\DI\ApiExtension;
use Apitte\Core\DI\Plugin\CoreSchemaPlugin;
use Apitte\Core\DI\Plugin\Plugin;
use Apitte\Core\Exception\Logical\InvalidDependencyException;
use Apitte\Debug\Negotiation\Transformer\DebugDataTransformer;
use Apitte\Debug\Negotiation\Transformer\DebugTransformer;
use Apitte\Debug\Schema\Serialization\DebugSchemaDecorator;
use Apitte\Debug\Tracy\BlueScreen\ApiBlueScreen;
use Apitte\Debug\Tracy\BlueScreen\ValidationBlueScreen;
use Apitte\Debug\Tracy\Panel\ApiPanel;
use Apitte\Negotiation\DI\NegotiationPlugin;
use Nette\PhpGenerator\Literal;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
use stdClass;
use Tracy\Bar;
use Tracy\BlueScreen;
use Tracy\Debugger;

/**
 * @property-read stdClass $config
 */
class DebugPlugin extends Plugin
{

	public static function getName(): string
	{
		return 'debug';
	}

	/**
	 * Register services
	 */
	public function loadPluginConfiguration(): void
	{
		if (!class_exists(Debugger::class)) {
			throw InvalidDependencyException::missing(Debugger::class, 'tracy/tracy');
		}

		$builder = $this->getContainerBuilder();
		$global = $this->compiler->getExtension()->getConfig();
		$config = $this->config;

		if (!$global->debug) {
			return;
		}

		if ($config->debug->panel) {
			$builder->addDefinition($this->prefix('panel'))
				->setFactory(ApiPanel::class);
		}

		if ($config->debug->negotiation) {
			$this->loadNegotiationDebugConfiguration();
		}

		// BlueScreen - compile-time (e.g. invalid schema)
		ApiBlueScreen::register(Debugger::getBlueScreen());
		ValidationBlueScreen::register(Debugger::getBlueScreen());
	}

	public function beforePluginCompile(): void
	{
		$builder = $this->getContainerBuilder();
		$extension = $this->compiler->getExtension();
		$initialization = $extension->getInitialization();

		// BlueScreen - runtime (also for exceptions logged in production mode)
		$blueScreen = $builder->getByType(BlueScreen::class);

		if ($blueScreen !== null) {
			$initialization->addBody('?::register($this->getService(?));', [new Literal(ApiBlueScreen::class), $blueScreen]);
			$initialization->addBody('?::register($this->getService(?));', [new Literal(ValidationBlueScreen::class), $blueScreen]);
		}

		$bar = $builder->getByType(Bar::class);

		if ($bar !== null && $extension->getConfig()->debug && $this->config->debug->panel) {
			$initialization->addBody('$this->getService(?)->addPanel($this->getService(?));', [$bar, $this->prefix('panel')]);
		}
	}

	protected function getConfigSchema(): Schema
	{
		return Expect::structure([
			'debug' => Expect::structure([
				'panel' => Expect::bool(false),
				'negotiation' => Expect::bool(true),
			]),
		]);
	}

	protected function loadNegotiationDebugConfiguration(): void
	{
		// Skip if plugin apitte/negotiation is not loaded
		if ($this->compiler->getPluginByType(NegotiationPlugin::class) === null) {
			return;
		}

		$builder = $this->getContainerBuilder();

		$builder->addDefinition($this->prefix('transformer.debug'))
			->setFactory(DebugTransformer::class)
			->addTag(ApiExtension::NEGOTIATION_TRANSFORMER_TAG, ['suffix' => 'debug']);

		$builder->addDefinition($this->prefix('transformer.debugdata'))
			->setFactory(DebugDataTransformer::class)
			->addTag(ApiExtension::NEGOTIATION_TRANSFORMER_TAG, ['suffix' => 'debugdata']);

		// Setup debug schema decorator (of this container only)
		$schemaPlugin = $this->compiler->getPluginByType(CoreSchemaPlugin::class);

		if ($schemaPlugin instanceof CoreSchemaPlugin) {
			$schemaPlugin->addDecorator('debug', new DebugSchemaDecorator());
		}
	}

}
