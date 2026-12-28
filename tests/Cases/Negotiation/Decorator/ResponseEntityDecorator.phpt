<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Exception\Api\ClientErrorException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Negotiation\ContentNegotiation;
use Apitte\Negotiation\Decorator\ResponseEntityDecorator;
use Apitte\Negotiation\FallbackNegotiator;
use Apitte\Negotiation\Http\ArrayEntity;
use Apitte\Negotiation\Transformer\JsonTransformer;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Nette\Utils\Json;
use Tester\Assert;

// Entity of response is transformed, response without entity is not changed
Toolkit::test(function (): void {
	$decorator = new ResponseEntityDecorator(new ContentNegotiation([new FallbackNegotiator(new JsonTransformer())]));
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());

	Assert::same($response, $decorator->decorateResponse($request, $response));
	Assert::same('{"id":1}', (string) $decorator->decorateResponse($request, $response->withEntity(ArrayEntity::from(['id' => 1])))->getBody());
});

// Exception is transformed also without entity
Toolkit::test(function (): void {
	$decorator = new ResponseEntityDecorator(new ContentNegotiation([new FallbackNegotiator(new JsonTransformer())]));
	$response = $decorator->decorateError(
		new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()),
		new ApiResponse(Psr7ResponseFactory::fromGlobal()),
		new ClientErrorException('User not found', 404)
	);

	Assert::same(404, $response->getStatusCode());
	Assert::same(['exception' => 'User not found'], Json::decode((string) $response->getBody(), forceArrays: true));
});
