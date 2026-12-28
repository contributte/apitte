<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Contributte\Tester\Toolkit;
use Tester\Assert;
use Tests\Fixtures\HttpServer;

// Status is not changed by PHP when a header is sent
Toolkit::test(function (): void {
	$responses = [
		[200, 'OK', 'Location', '/users/1'],
		[201, 'Created', 'Location', '/users/1'],
		[202, 'Accepted', 'Location', '/jobs/1'],
		[302, 'Found', 'Location', '/login'],
		[404, 'Not Found', 'Location', '/users'],
		[401, 'Unauthorized', 'WWW-Authenticate', 'Bearer'],
		[403, 'Forbidden', 'WWW-Authenticate', 'Bearer'],
	];

	foreach ($responses as [$status, $reason, $name, $value]) {
		$headers = HttpServer::fetchHeaders(__DIR__ . '/../../../Fixtures/send.php', ['status' => $status, 'name' => $name, 'value' => $value]);

		Assert::match('HTTP/1.%d% ' . $status . ' ' . $reason, $headers[0]);
		Assert::contains($name . ': ' . $value, $headers);
	}
});

// Status without any header and with a custom reason phrase
Toolkit::test(function (): void {
	$headers = HttpServer::fetchHeaders(__DIR__ . '/../../../Fixtures/send.php', ['status' => 404]);
	Assert::match('HTTP/1.%d% 404 Not Found', $headers[0]);

	$headers = HttpServer::fetchHeaders(__DIR__ . '/../../../Fixtures/send.php', [
		'status' => 404,
		'reason' => 'User Not Found',
		'name' => 'Location',
		'value' => '/users',
	]);
	Assert::match('HTTP/1.%d% 404 User Not Found', $headers[0]);
});
