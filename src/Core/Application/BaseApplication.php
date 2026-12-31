<?php declare(strict_types = 1);

namespace Apitte\Core\Application;

use Apitte\Core\Dispatcher\DispatchError;
use Apitte\Core\ErrorHandler\IErrorHandler;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Contributte\Psr7\Psr7Response;
use Contributte\Psr7\Psr7ServerRequestFactory;
use InvalidArgumentException;
use Throwable;

abstract class BaseApplication implements IApplication
{

	private const UNIQUE_HEADERS = [
		'content-type',
	];

	public function __construct(
		private readonly IErrorHandler $errorHandler,
	)
	{
	}

	public function run(): void
	{
		try {
			$request = $this->createInitialRequest();
		} catch (InvalidArgumentException $e) {
			// Malformed HTTP request (e.g. invalid header name or value) cannot be represented as PSR7 request
			$this->sendErrorResponse($e);

			return;
		}

		$this->runWith($request);
	}

	public function runWith(ApiRequest $request): void
	{
		try {
			$response = $this->dispatch($request);
		} catch (Throwable $exception) {
			$response = $this->errorHandler->handle(new DispatchError($exception, $request));
		}

		$this->sendResponse($response);
	}

	abstract protected function dispatch(ApiRequest $request): ApiResponse;

	protected function createInitialRequest(): ApiRequest
	{
		return new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	}

	/**
	 * Send error response without dispatching the request (e.g. 400 Bad Request to HTTP request, which cannot be represented as PSR7 request)
	 *
	 * The dispatcher and the error handler are not invoked, because there is no request to pass to them.
	 */
	protected function sendErrorResponse(Throwable $exception, int $code = ApiResponse::S400_BAD_REQUEST): void
	{
		$this->sendResponse((new ApiResponse(new Psr7Response()))->withStatus($code));
	}

	protected function sendResponse(ApiResponse $response): void
	{
		$httpHeader = sprintf(
			'HTTP/%s %s %s',
			$response->getProtocolVersion(),
			$response->getStatusCode(),
			$response->getReasonPhrase()
		);

		foreach ($response->getHeaders() as $name => $values) {
			$replace = in_array(strtolower($name), self::UNIQUE_HEADERS, true);

			foreach ($values as $value) {
				header(sprintf('%s: %s', $name, $value), $replace);
			}
		}

		// Status must be sent after headers, PHP changes it when some of them are sent (e.g. Location or WWW-Authenticate)
		header($httpHeader, true, $response->getStatusCode());

		$stream = $response->getBody();

		if ($stream->isSeekable()) {
			$stream->rewind();
		}

		while (!$stream->eof()) {
			echo $stream->read(1024 * 8);
		}
	}

}
