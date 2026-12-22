<?php declare(strict_types = 1);

use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointHandler;
use Apitte\Core\Schema\Schema;
use Apitte\Debug\Tracy\Panel\ApiPanel;
use Contributte\Tester\Toolkit;
use Tester\Assert;
use Tests\Fixtures\Controllers\AttributeFoobarController;

require_once __DIR__ . '/../../../bootstrap.php';

// Renders endpoints, escapes HTML
Toolkit::test(function (): void {
	$endpoint = new Endpoint(new EndpointHandler(AttributeFoobarController::class, 'baz1'));
	$endpoint->addMethod('GET');
	$endpoint->setMask('/users/<script>');

	$schema = new Schema();
	$schema->addEndpoint($endpoint);

	$panel = new ApiPanel($schema);

	Assert::contains('1 routes', $panel->getTab());

	$html = $panel->getPanel();
	Assert::contains('Endpoints (1)', $html);
	Assert::contains('/users/&lt;script&gt;', $html);
	Assert::notContains('<script>', $html);
	Assert::contains('AttributeFoobarController::baz1()', $html);
});
