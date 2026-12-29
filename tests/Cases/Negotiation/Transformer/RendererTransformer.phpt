<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Exception\Api\ClientErrorException;
use Apitte\Core\Exception\ApiException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Negotiation\Transformer\RendererTransformer;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Nette\DI\Container;
use Tester\Assert;

// Status code of exception is kept, if renderer has not changed the status code
Toolkit::test(function (): void {
	$renderer = new class {

		/**
		 * @param array<string, mixed> $context
		 */
		public function __invoke(ApiRequest $request, ApiResponse $response, array $context): ApiResponse
		{
			$response->getBody()->write('rendered');

			return isset($context['status']) ? $response->withStatus($context['status']) : $response;
		}

	};

	$container = Mockery::mock(Container::class);
	$container->shouldReceive('getByType')->with('renderer', false)->andReturn($renderer);

	$transformer = new RendererTransformer($container);
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$exception = new ClientErrorException('Not found', 404);

	$response = $transformer->transform($request, new ApiResponse(Psr7ResponseFactory::fromGlobal()), ['renderer' => 'renderer', 'exception' => $exception]);
	Assert::same(404, $response->getStatusCode());

	$response = $transformer->transform($request, new ApiResponse(Psr7ResponseFactory::fromGlobal()), ['renderer' => 'renderer', 'exception' => $exception, 'status' => 410]);
	Assert::same(410, $response->getStatusCode());

	$response = $transformer->transform($request, new ApiResponse(Psr7ResponseFactory::fromGlobal()), ['renderer' => 'renderer', 'exception' => $exception, 'status' => 303]);
	Assert::same(303, $response->getStatusCode());

	// Exception without valid HTTP status code
	foreach ([0, 600] as $code) {
		$unknownException = new class ('Unknown', $code) extends ApiException {

		};
		$response = $transformer->transform($request, new ApiResponse(Psr7ResponseFactory::fromGlobal()), ['renderer' => 'renderer', 'exception' => $unknownException]);
		Assert::same(200, $response->getStatusCode());
	}

	$response = $transformer->transform($request, new ApiResponse(Psr7ResponseFactory::fromGlobal()), ['renderer' => 'renderer']);
	Assert::same(200, $response->getStatusCode());

	Mockery::close();
});
