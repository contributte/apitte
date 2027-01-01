<?php declare(strict_types = 1);

namespace Apitte\Core\DI;

use Apitte\Core\DI\Config\ApiConfig;
use Apitte\Core\DI\Plugin\PluginManager;
use Nette\DI\Compiler;
use Nette\DI\CompilerExtension;
use Nette\PhpGenerator\ClassType;
use Nette\Schema\Expect;
use Nette\Schema\Schema;

/**
 * @property-read ApiConfig $config
 * @method ApiConfig getConfig()
 */
class ApiExtension extends CompilerExtension
{

	public const CORE_DECORATOR_TAG = 'apitte.core.decorator';
	public const NEGOTIATION_TRANSFORMER_TAG = 'apitte.negotiator.transformer';
	public const NEGOTIATION_NEGOTIATOR_TAG = 'apitte.negotiation.negotiator';
	public const NEGOTIATION_RESOLVER_TAG = 'apitte.negotiation.resolver';

	private PluginManager $pm;

	public function __construct()
	{
		$this->pm = new PluginManager($this);
	}

	public function getConfigSchema(): Schema
	{
		$debugMode = $this->getContainerBuilder()->parameters['debugMode'] ?? false;

		return Expect::from(new ApiConfig(), [
			'debug' => Expect::bool(is_bool($debugMode) ? $debugMode : false), // value of a dynamic parameter is not known yet
		]);
	}

	public function loadConfiguration(): void
	{
		$config = $this->config;

		// Register all defined plugins
		$this->pm->loadPlugins($config->plugins);

		// Load services from all plugins
		$this->pm->loadConfigurations();
	}

	public function beforeCompile(): void
	{
		// Decorate services from all plugins
		$this->pm->beforeCompiles();
	}

	public function afterCompile(ClassType $class): void
	{
		// Decorate services from all plugins
		$this->pm->afterCompiles($class);
	}

	public function getCompiler(): Compiler
	{
		return $this->compiler;
	}

	public function getName(): string
	{
		return $this->name;
	}

}
