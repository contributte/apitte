<?php declare(strict_types = 1);

require_once __DIR__ . '/../../bootstrap.php';

use Apitte\Core\Exception\Logical\InvalidStateException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointHandler;
use Apitte\Core\Schema\EndpointNegotiation;
use Apitte\Negotiation\DefaultNegotiator;
use Apitte\Negotiation\Http\ArrayEntity;
use Apitte\Negotiation\INegotiator;
use Apitte\Negotiation\Transformer\AbstractTransformer;
use Apitte\Negotiation\Transformer\CsvTransformer;
use Apitte\Negotiation\Transformer\JsonTransformer;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Tester\Assert;
use Tests\Fixtures\Negotiation\FooRenderer;

function createResponse(EndpointNegotiation ...$negotiations): ApiResponse
{
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));

	foreach ($negotiations as $negotiation) {
		$endpoint->addNegotiation($negotiation);
	}

	return (new ApiResponse(Psr7ResponseFactory::fromGlobal()))
		->withEntity(ArrayEntity::from(['foo' => 'bar']))
		->withEndpoint($endpoint);
}

function createRequest(): ApiRequest
{
	return new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('https://contributte.org/foo.csv'));
}

// No transformer
Toolkit::test(function (): void {
	Assert::exception(function (): void {
		(new DefaultNegotiator([]))->negotiate(createRequest(), createResponse());
	}, InvalidStateException::class, 'Please add at least one transformer');
});

// No endpoint
Toolkit::test(function (): void {
	$negotiator = new DefaultNegotiator(['json' => new JsonTransformer()]);

	Assert::null($negotiator->negotiate(createRequest(), new ApiResponse(Psr7ResponseFactory::fromGlobal())));
});

// No default negotiation
Toolkit::test(function (): void {
	$negotiator = new DefaultNegotiator(['json' => new JsonTransformer()]);

	Assert::null($negotiator->negotiate(createRequest(), createResponse(new EndpointNegotiation('.json'))));
});

// Default negotiation is used regardless of URL suffix
Toolkit::test(function (): void {
	$negotiator = new DefaultNegotiator(['json' => new JsonTransformer(), 'csv' => new CsvTransformer()]);

	$csv = new EndpointNegotiation('.csv');
	$json = new EndpointNegotiation('.json');
	$json->setDefault(true);

	$response = $negotiator->negotiate(createRequest(), createResponse($csv, $json));

	Assert::same('{"foo":"bar"}', (string) $response->getBody());
});

// Renderer takes precedence over transformer for suffix
Toolkit::test(function (): void {
	$rendererTransformer = new class extends AbstractTransformer {

		/**
		 * @param mixed[] $context
		 */
		public function transform(ApiRequest $request, ApiResponse $response, array $context = []): ApiResponse
		{
			$response->getBody()->write($context['renderer']);

			return $response;
		}

	};
	$negotiator = new DefaultNegotiator(['json' => new JsonTransformer(), INegotiator::RENDERER => $rendererTransformer]);

	$json = new EndpointNegotiation('.json');
	$json->setDefault(true);
	$json->setRenderer(FooRenderer::class);

	$response = $negotiator->negotiate(createRequest(), createResponse($json));

	Assert::same(FooRenderer::class, (string) $response->getBody());
});

// Transformer of default negotiation must be registered
Toolkit::test(function (): void {
	$negotiator = new DefaultNegotiator(['json' => new JsonTransformer()]);

	$xml = new EndpointNegotiation('.xml');
	$xml->setDefault(true);

	Assert::exception(
		fn () => $negotiator->negotiate(createRequest(), createResponse($xml)),
		InvalidStateException::class,
		'Transformer "xml" not registered',
	);
});
