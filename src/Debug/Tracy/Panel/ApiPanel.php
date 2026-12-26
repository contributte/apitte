<?php declare(strict_types = 1);

namespace Apitte\Debug\Tracy\Panel;

use Apitte\Core\Schema\Schema;
use Override;
use Tracy\Helpers;
use Tracy\IBarPanel;

class ApiPanel implements IBarPanel
{

	public function __construct(
		private readonly Schema $schema,
	)
	{
	}

	/**
	 * Renders HTML code for custom tab.
	 */
	#[Override]
	public function getTab(): string
	{
		return $this->render(__DIR__ . '/templates/tab.phtml');
	}

	/**
	 * Renders HTML code for custom panel.
	 */
	#[Override]
	public function getPanel(): string
	{
		return $this->render(__DIR__ . '/templates/panel.phtml');
	}

	private function render(string $template): string
	{
		return Helpers::capture(function () use ($template): void {
			// phpcs:ignore SlevomatCodingStandard.Variables.UnusedVariable.UnusedVariable -- used in template
			$schema = $this->schema;
			require $template;
		});
	}

}
