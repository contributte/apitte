<?php declare(strict_types = 1);

use Apitte\Core\Exception\Logical\InvalidSchemaException;
use Apitte\Core\Schema\Builder\Controller\Controller;
use Apitte\Core\Schema\Builder\Controller\Method;
use Apitte\Debug\Tracy\BlueScreen\ValidationBlueScreen;
use Contributte\Tester\Toolkit;
use Tester\Assert;
use Tests\Fixtures\Controllers\AttributeFoobarController;
use Tests\Fixtures\Handler\FakeNullHandler;
use Tracy\BlueScreen;

require_once __DIR__ . '/../../../bootstrap.php';

final class InheritingHandler extends FakeNullHandler
{

}

/**
 * @param class-string $controller
 * @return array{tab: string, panel: string}|null
 */
function renderPanel(string $controller, string $method): ?array
{
	$blueScreen = new BlueScreen();
	ValidationBlueScreen::register($blueScreen);

	$exception = (new InvalidSchemaException('Invalid'))
		->withController(new Controller($controller))
		->withMethod(new Method($method));

	$panels = (new ReflectionProperty(BlueScreen::class, 'panels'))->getValue($blueScreen);

	return end($panels)($exception);
}

// Links file with the method
Toolkit::test(function (): void {
	$panel = renderPanel(AttributeFoobarController::class, 'baz1');

	Assert::same('Apitte - Validation', $panel['tab']);
	Assert::contains('AttributeFoobarController.php', $panel['panel']);
	Assert::contains('function baz1', $panel['panel']);
});

// Inherited method links file of the parent
Toolkit::test(function (): void {
	$panel = renderPanel(InheritingHandler::class, 'handle');

	Assert::contains('FakeNullHandler.php', $panel['panel']);
	Assert::contains('function handle', $panel['panel']);
});
