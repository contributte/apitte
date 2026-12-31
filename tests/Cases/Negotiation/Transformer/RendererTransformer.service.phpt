<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Exception\Logical\InvalidStateException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Negotiation\Transformer\JsonTransformer;
use Apitte\Negotiation\Transformer\RendererTransformer;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Nette\DI\Container;
use Tester\Assert;
use Tests\Fixtures\Negotiation\FooRenderer;

// Renderer is found in container by type
Toolkit::test(function (): void {
	$renderer = new class {

		/**
		 * @param mixed[] $context
		 */
		public function __invoke(ApiRequest $request, ApiResponse $response, array $context): ApiResponse
		{
			$response->getBody()->write('<h1>' . $context['title'] . '</h1>');

			return $response;
		}

	};
	$container = Mockery::mock(Container::class);
	$container->shouldReceive('getByType')->with($renderer::class, false)->andReturn($renderer);
	$container->shouldReceive('getByType')->with(FooRenderer::class, false)->andReturn(null);
	$container->shouldReceive('getByType')->with(JsonTransformer::class, false)->andReturn(new JsonTransformer());

	$transformer = new RendererTransformer($container);
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());

	// Response is not changed without renderer
	Assert::same($response, $transformer->transform($request, $response));

	Assert::same('<h1>Users</h1>', (string) $transformer->transform($request, $response, ['renderer' => $renderer::class, 'title' => 'Users'])->getBody());

	Assert::exception(
		static fn () => $transformer->transform($request, $response, ['renderer' => FooRenderer::class]),
		InvalidStateException::class,
		sprintf('Renderer "%s" is not registered in container', FooRenderer::class)
	);

	Assert::exception(
		static fn () => $transformer->transform($request, $response, ['renderer' => JsonTransformer::class]),
		InvalidStateException::class,
		sprintf('Renderer "%s" must implement __invoke() method', JsonTransformer::class)
	);

	Mockery::close();
});
