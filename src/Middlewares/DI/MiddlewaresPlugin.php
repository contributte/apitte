<?php declare(strict_types = 1);

namespace Apitte\Middlewares\DI;

use Apitte\Core\DI\Plugin\Plugin;
use Apitte\Middlewares\ApiMiddleware;
use Contributte\Middlewares\AutoBasePathMiddleware;
use Contributte\Middlewares\DI\MiddlewaresExtension;
use Contributte\Middlewares\TracyMiddleware;
use Nette\Schema\Expect;
use Nette\Schema\Schema;
use Override;

/**
 * @extends Plugin<MiddlewaresConfig>
 */
class MiddlewaresPlugin extends Plugin
{

	#[Override]
	public static function getName(): string
	{
		return 'middlewares';
	}

	/**
	 * Register services (middlewares wrappers)
	 */
	#[Override]
	public function loadPluginConfiguration(): void
	{
		$builder = $this->getContainerBuilder();
		$globalConfig = $this->compiler->getExtension()->getConfig();
		$config = $this->config;

		if ($config->tracy) {
			$builder->addDefinition($this->prefix('tracy'))
				->setFactory(TracyMiddleware::class . '::factory', [$globalConfig->debug])
				->addTag(MiddlewaresExtension::MIDDLEWARE_TAG, ['priority' => 100]);
		}

		if ($config->autobasepath) {
			$builder->addDefinition($this->prefix('autobasepath'))
				->setFactory(AutoBasePathMiddleware::class)
				->addTag(MiddlewaresExtension::MIDDLEWARE_TAG, ['priority' => 200]);
		}

		$builder->addDefinition($this->prefix('api'))
			->setFactory(ApiMiddleware::class)
			->addTag(MiddlewaresExtension::MIDDLEWARE_TAG, ['priority' => 500]);
	}

	#[Override]
	protected function getConfigSchema(): Schema
	{
		return Expect::from(new MiddlewaresConfig());
	}

}
