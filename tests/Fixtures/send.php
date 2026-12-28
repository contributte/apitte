<?php declare(strict_types = 1);

/**
 * Sends a response with the status, the reason phrase and the header from query, used by HttpServer
 */

use Apitte\Core\Application\Application;
use Apitte\Core\Dispatcher\IDispatcher;
use Apitte\Core\ErrorHandler\SimpleErrorHandler;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;

require_once __DIR__ . '/../../vendor/autoload.php';

$dispatcher = new class implements IDispatcher {

	public function dispatch(ApiRequest $request, ApiResponse $response): ApiResponse
	{
		$response = $response->withStatus((int) $request->getQueryParam('status'), $request->getQueryParam('reason', ''));

		return $request->hasQueryParam('name')
			? $response->withHeader($request->getQueryParam('name'), $request->getQueryParam('value'))
			: $response;
	}

};
$application = new Application(new SimpleErrorHandler(), $dispatcher);
$application->run();
