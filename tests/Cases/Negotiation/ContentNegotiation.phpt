<?php declare(strict_types = 1);

require_once __DIR__ . '/../../bootstrap.php';

use Apitte\Core\Exception\Logical\InvalidStateException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Negotiation\ContentNegotiation;
use Apitte\Negotiation\FallbackNegotiator;
use Apitte\Negotiation\Http\ArrayEntity;
use Apitte\Negotiation\SuffixNegotiator;
use Apitte\Negotiation\Transformer\CsvTransformer;
use Apitte\Negotiation\Transformer\JsonTransformer;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Tester\Assert;

function createNegotiationRequest(): ApiRequest
{
	return new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('https://contributte.org/users'));
}

function createNegotiationResponse(): ApiResponse
{
	return (new ApiResponse(Psr7ResponseFactory::fromGlobal()))->withEntity(ArrayEntity::from([['id' => 1, 'name' => 'Alice']]));
}

// The first negotiator which returns a response is used
Toolkit::test(function (): void {
	$negotiation = new ContentNegotiation([
		new SuffixNegotiator(['json' => new JsonTransformer()]),
		new FallbackNegotiator(new CsvTransformer()),
		new FallbackNegotiator(new JsonTransformer()),
	]);

	$response = $negotiation->negotiate(createNegotiationRequest(), createNegotiationResponse());

	Assert::same('1,Alice', (string) $response->getBody());
});

// Response is not changed without suitable negotiator
Toolkit::test(function (): void {
	$negotiation = new ContentNegotiation([new SuffixNegotiator(['json' => new JsonTransformer()])]);
	$response = createNegotiationResponse();

	Assert::same($response, $negotiation->negotiate(createNegotiationRequest(), $response));
});

// Negotiation is skipped by attribute of request
Toolkit::test(function (): void {
	$negotiation = new ContentNegotiation([new FallbackNegotiator(new JsonTransformer())]);
	$response = createNegotiationResponse();

	Assert::same($response, $negotiation->negotiate(createNegotiationRequest()->withAttribute(ContentNegotiation::ATTR_SKIP, true), $response));
	Assert::same(
		'[{"id":1,"name":"Alice"}]',
		(string) $negotiation->negotiate(createNegotiationRequest()->withAttribute(ContentNegotiation::ATTR_SKIP, false), $response)->getBody()
	);
});

// Negotiator is required
Toolkit::test(function (): void {
	Assert::exception(
		static fn () => (new ContentNegotiation())->negotiate(createNegotiationRequest(), createNegotiationResponse()),
		InvalidStateException::class,
		'At least one response negotiator is required'
	);
});
