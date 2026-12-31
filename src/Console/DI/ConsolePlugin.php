<?php declare(strict_types = 1);

namespace Apitte\Console\DI;

use Apitte\Console\Command\RouteDumpCommand;
use Apitte\Core\DI\Plugin\Plugin;
use Override;

class ConsolePlugin extends Plugin
{

	#[Override]
	public static function getName(): string
	{
		return 'console';
	}

	#[Override]
	public function beforePluginCompile(): void
	{
		$builder = $this->getContainerBuilder();

		$builder->addDefinition($this->prefix('console'))
			->setFactory(RouteDumpCommand::class);
	}

}
