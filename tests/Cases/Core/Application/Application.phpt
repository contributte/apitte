<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Application\Application;
use Apitte\Core\Dispatcher\DispatchError;
use Apitte\Core\Dispatcher\IDispatcher;
use Apitte\Core\ErrorHandler\IErrorHandler;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Contributte\Tester\Toolkit;
use Contributte\Tester\Utils\Notes;
use Tester\Assert;

// Malformed request is rejected with bad request response without invoking the dispatcher and the error handler
Toolkit::test(function (): void {
	$errorHandler = new class implements IErrorHandler {

		public function handle(DispatchError $dispatchError): ApiResponse
		{
			Notes::add('error handler');

			throw $dispatchError->getError();
		}

	};
	$dispatcher = new class implements IDispatcher {

		public function dispatch(ApiRequest $request, ApiResponse $response): ApiResponse
		{
			Notes::add('dispatcher');

			return $response;
		}

	};
	$application = new class ($errorHandler, $dispatcher) extends Application {

		protected function createInitialRequest(): ApiRequest
		{
			throw new InvalidArgumentException('"a" is not valid header value.');
		}

	};

	ob_start();
	$application->run();
	$output = ob_get_clean();

	Assert::same(400, http_response_code());
	Assert::same('', $output);
	Assert::equal([], Notes::fetch());
});
