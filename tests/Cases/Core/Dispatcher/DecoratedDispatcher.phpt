<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Decorator\DecoratorManager;
use Apitte\Core\Decorator\IErrorDecorator;
use Apitte\Core\Decorator\IRequestDecorator;
use Apitte\Core\Dispatcher\DecoratedDispatcher;
use Apitte\Core\Exception\Api\ClientErrorException;
use Apitte\Core\Exception\Api\MethodNotAllowedException;
use Apitte\Core\Exception\Api\ServerErrorException;
use Apitte\Core\Exception\ApiException;
use Apitte\Core\Exception\Logical\InvalidStateException;
use Apitte\Core\Exception\Runtime\SnapshotException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Core\Http\RequestAttributes;
use Apitte\Core\Router\IRouter;
use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointHandler;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Psr\Http\Message\ResponseInterface;
use Tester\Assert;
use Tests\Fixtures\Decorator\EarlyReturnResponseExceptionDecorator;
use Tests\Fixtures\Decorator\RethrowErrorDecorator;
use Tests\Fixtures\Handler\ErroneousHandler;
use Tests\Fixtures\Handler\FakeNullHandler;
use Tests\Fixtures\Handler\FakeResponseHandler;
use Tests\Fixtures\Router\FakeRouter;

//TODO - EarlyReturnResponseException
// 		- decorateRequest
//		- decorateResponse
//		- decorateError

// Match request, use handler and be happy, everything is ok!
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());

	$dispatcher = new DecoratedDispatcher(new FakeRouter(true), new FakeResponseHandler(), new DecoratorManager());
	Assert::same($response, $dispatcher->dispatch($request, $response));
});

// Match request, add endpoint, use handler and be happy, everything is ok!
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());

	$handler = new EndpointHandler('class', 'method');
	$endpoint = new Endpoint($handler);
	$request = $request->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint);

	$dispatcher = new DecoratedDispatcher(new FakeRouter(true), new FakeResponseHandler(), new DecoratorManager());
	$response = $dispatcher->dispatch($request, $response);
	Assert::same($response->getAttribute(RequestAttributes::ATTR_ENDPOINT), $endpoint);
});

// Match request, use invalid handler, throw exception
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());

	$dispatcher = new DecoratedDispatcher(new FakeRouter(true), new FakeNullHandler(), new DecoratorManager());

	Assert::exception(function () use ($dispatcher, $request, $response): void {
		$dispatcher->dispatch($request, $response);
	}, InvalidStateException::class, sprintf('Endpoint returned response must implement "%s"', ResponseInterface::class));
});

// Match request, decorate request, throw exception, return response from exception
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());

	$manager = new DecoratorManager();
	$manager->addRequestDecorator(new EarlyReturnResponseExceptionDecorator());

	$dispatcher = new DecoratedDispatcher(new FakeRouter(true), new FakeResponseHandler(), $manager);

	Assert::same($response, $dispatcher->dispatch($request, $response));
});

// Match request, use handler, decorate response, throw exception, return response from exception
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());

	$manager = new DecoratorManager();
	$manager->addResponseDecorator(new EarlyReturnResponseExceptionDecorator());

	$dispatcher = new DecoratedDispatcher(new FakeRouter(true), new FakeResponseHandler(), $manager);

	Assert::same($response, $dispatcher->dispatch($request, $response));
});

// Match request, use handler, throw and catch exception, decorate response with exception in context and then (for tests) throw exception again
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());

	$manager = new DecoratorManager();
	$manager->addErrorDecorator(new RethrowErrorDecorator());

	$dispatcher = new DecoratedDispatcher(new FakeRouter(true), new ErroneousHandler(), $manager);

	Assert::exception(function () use ($dispatcher, $request, $response): void {
		$response = $dispatcher->dispatch($request, $response);
	}, ServerErrorException::class, ServerErrorException::$defaultMessage);
});

// Match request, use handler, throw and catch exception then trow it again because DecoratorManager doesn't have any decorators so returned null
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());

	$dispatcher = new DecoratedDispatcher(new FakeRouter(true), new ErroneousHandler(), new DecoratorManager());
	Assert::exception(function () use ($dispatcher, $request, $response): void {
		$response = $dispatcher->dispatch($request, $response);
	}, RuntimeException::class, sprintf('I am %s!', ErroneousHandler::class));
});

// No match, throw exception
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());

	$dispatcher = new DecoratedDispatcher(new FakeRouter(false), new FakeResponseHandler(), new DecoratorManager());

	Assert::exception(function () use ($dispatcher, $request, $response): void {
		$response = $dispatcher->dispatch($request, $response);
	}, ClientErrorException::class, 'No matched route by given URL');
});

// Error during request decoration (e.g. invalid parameter) is passed to error decorators with endpoint in response
Toolkit::test(function (): void {
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$request = (new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()))->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint);
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());

	$manager = new DecoratorManager();
	$manager->addRequestDecorator(new class implements IRequestDecorator {

		public function decorateRequest(ApiRequest $request, ApiResponse $response): ApiRequest
		{
			throw new ClientErrorException('Invalid parameter');
		}

	});
	$manager->addErrorDecorator(new class implements IErrorDecorator {

		public function decorateError(ApiRequest $request, ApiResponse $response, ApiException $error): ApiResponse
		{
			return $response->withStatus($error->getCode());
		}

	});

	$dispatcher = new DecoratedDispatcher(new FakeRouter(true), new FakeResponseHandler(), $manager);
	$exception = Assert::exception(fn () => $dispatcher->dispatch($request, $response), SnapshotException::class);
	Assert::same($endpoint, $exception->getResponse()->getEndpoint());
	Assert::same(400, $exception->getResponse()->getStatusCode());
	Assert::type(ClientErrorException::class, $exception->getPrevious());
});

// Not allowed method is passed to error decorators with allowed methods in response
Toolkit::test(function (): void {
	$router = new class implements IRouter {

		public function match(ApiRequest $request): ?ApiRequest
		{
			throw (new MethodNotAllowedException())->withAllowedMethods(['GET', 'HEAD']);
		}

	};

	$manager = new DecoratorManager();
	$manager->addErrorDecorator(new class implements IErrorDecorator {

		public function decorateError(ApiRequest $request, ApiResponse $response, ApiException $error): ApiResponse
		{
			return $response->withStatus($error->getCode());
		}

	});

	$dispatcher = new DecoratedDispatcher($router, new FakeResponseHandler(), $manager);
	$exception = Assert::exception(fn () => $dispatcher->dispatch(
		new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()),
		new ApiResponse(Psr7ResponseFactory::fromGlobal())
	), SnapshotException::class);

	Assert::same(405, $exception->getResponse()->getStatusCode());
	Assert::same('GET, HEAD', $exception->getResponse()->getHeaderLine('Allow'));
});

// Snapshot taken by request decorator is not replaced
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
	$error = new ClientErrorException('Invalid parameter');

	$manager = new DecoratorManager();
	$manager->addRequestDecorator(new class ($error) implements IRequestDecorator {

		public function __construct(
			private readonly ClientErrorException $error,
		)
		{
		}

		public function decorateRequest(ApiRequest $request, ApiResponse $response): ApiRequest
		{
			throw new SnapshotException($this->error, $request, $response->withHeader('X-Snapshot', 'decorator'));
		}

	});
	$manager->addErrorDecorator(new class implements IErrorDecorator {

		public function decorateError(ApiRequest $request, ApiResponse $response, ApiException $error): ApiResponse
		{
			return $response;
		}

	});

	$dispatcher = new DecoratedDispatcher(new FakeRouter(true), new FakeResponseHandler(), $manager);
	$exception = Assert::exception(fn () => $dispatcher->dispatch($request, $response), SnapshotException::class);

	Assert::same($error, $exception->getPrevious());
	Assert::same('decorator', $exception->getResponse()->getHeaderLine('X-Snapshot'));
});
