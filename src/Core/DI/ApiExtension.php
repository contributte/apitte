<?php declare(strict_types = 1);

namespace Apitte\Core\DI;

use Apitte\Core\DI\Config\ApiConfig;
use Apitte\Core\DI\Plugin\PluginManager;
use Nette\DI\Compiler;
use Nette\DI\CompilerExtension;
use Nette\PhpGenerator\ClassType;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
use Override;

/**
 * @property-read ApiConfig $config
 * @method ApiConfig getConfig()
 */
class ApiExtension extends CompilerExtension
{

	public const string CORE_DECORATOR_TAG = 'apitte.core.decorator';
	public const string NEGOTIATION_TRANSFORMER_TAG = 'apitte.negotiator.transformer';
	public const string NEGOTIATION_NEGOTIATOR_TAG = 'apitte.negotiation.negotiator';
	public const string NEGOTIATION_RESOLVER_TAG = 'apitte.negotiation.resolver';

	private readonly PluginManager $pm;

	public function __construct()
	{
		$this->pm = new PluginManager($this);
	}

	#[Override]
	public function getConfigSchema(): Schema
	{
		$parameters = $this->getContainerBuilder()->parameters;

		return Expect::from(new ApiConfig(), [
			'debug' => Expect::bool($parameters['debugMode'] ?? false),
		]);
	}

	#[Override]
	public function loadConfiguration(): void
	{
		$config = $this->config;

		// Register all defined plugins
		$this->pm->loadPlugins($config->plugins);

		// Load services from all plugins
		$this->pm->loadConfigurations();
	}

	#[Override]
	public function beforeCompile(): void
	{
		// Decorate services from all plugins
		$this->pm->beforeCompiles();
	}

	#[Override]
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
