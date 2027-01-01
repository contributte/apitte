<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Exception\Api\ClientErrorException;
use Apitte\Core\Exception\Api\ValidationException;
use Apitte\Core\Exception\Logical\InvalidStateException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Core\Http\RequestAttributes;
use Apitte\Core\Mapping\Request\IRequestEntity;
use Apitte\Core\Mapping\RequestEntityMapping;
use Apitte\Core\Mapping\Validator\BasicValidator;
use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointHandler;
use Apitte\Core\Schema\EndpointRequestBody;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\Utils;
use Tester\Assert;
use Tests\Fixtures\Mapping\Request\FooEntity;
use Tests\Fixtures\Mapping\Request\NotEmptyEntity;
use Tests\Fixtures\Mapping\Request\RequiredEntity;

// Add entity to request
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
	$mapping = new RequestEntityMapping();

	$handler = new EndpointHandler('class', 'method');
	$endpoint = new Endpoint($handler);
	$requestBody = new EndpointRequestBody();
	$requestBody->setEntity(FooEntity::class);
	$endpoint->setRequestBody($requestBody);

	$request = $request->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint);

	Assert::equal(
		$request->withAttribute(RequestAttributes::ATTR_REQUEST_ENTITY, new FooEntity()),
		$mapping->map($request, $response)
	);
});

// Don't modify request by entity - method foo is not supported
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
	$mapping = new RequestEntityMapping();

	$handler = new EndpointHandler('class', 'method');
	$endpoint = new Endpoint($handler);
	$requestBody = new EndpointRequestBody();
	$requestBody->setEntity(FooEntity::class);
	$endpoint->setRequestBody($requestBody);

	$request = $request->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint);
	$request = $request->withMethod('foo');

	Assert::same($request, $mapping->map($request, $response));
});

// No request mapper, return request
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
	$mapping = new RequestEntityMapping();

	$handler = new EndpointHandler('class', 'method');
	$request = $request->withAttribute(RequestAttributes::ATTR_ENDPOINT, new Endpoint($handler));

	Assert::same($request, $mapping->map($request, $response));
});

// Exception - missing attribute
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
	$mapping = new RequestEntityMapping();

	Assert::exception(function () use ($mapping, $request, $response): void {
		$request = $mapping->map($request, $response);
	}, InvalidStateException::class, sprintf('Attribute "%s" is required', RequestAttributes::ATTR_ENDPOINT));
});

// Mapping from query or body
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$entity = new NotEmptyEntity();

	foreach ([Endpoint::METHOD_GET, Endpoint::METHOD_DELETE, Endpoint::METHOD_HEAD] as $method) {
		$queryRequest = $request
			->withQueryParams(['foo' => 1])
			->withMethod($method);

		$entity = $entity->fromRequest($queryRequest);

		Assert::same(1, $entity->foo);
	}

	foreach ([Endpoint::METHOD_POST, Endpoint::METHOD_PUT, Endpoint::METHOD_PATCH] as $method) {
		$bodyRequest = $request
			->withBody(Utils::streamFor(json_encode(['foo' => 1])))
			->withMethod($method);

		$entity = $entity->fromRequest($bodyRequest);

		Assert::same(1, $entity->foo);
	}
});

// Try mapping invalid json body
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$entity = new NotEmptyEntity();

	$bodyRequest = $request
		->withBody(Utils::streamFor('invalid-json'));

	Assert::exception(function () use ($entity, $bodyRequest): void {
		$entity = $entity->fromRequest($bodyRequest->withMethod('POST'));
	}, ClientErrorException::class, 'Invalid json data');
});

// JSON body, which is not an object, is rejected
Toolkit::test(function (): void {
	$request = (new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()))->withMethod('POST');
	$entity = new NotEmptyEntity();

	foreach (['[{"foo":1}]', '[1]', '"foo"', '123', 'null', 'true'] as $body) {
		Assert::exception(
			fn () => $entity->fromRequest($request->withBody(Utils::streamFor($body))),
			ClientErrorException::class,
			'Invalid json data, object expected',
		);
	}

	Assert::type(NotEmptyEntity::class, $entity->fromRequest($request->withBody(Utils::streamFor('{}'))));
	Assert::type(NotEmptyEntity::class, $entity->fromRequest($request->withBody(Utils::streamFor('[]'))));
});

// Optional request body may be omitted
Toolkit::test(function (): void {
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
	$mapping = new RequestEntityMapping();

	foreach ([false, true] as $required) {
		$requestBody = new EndpointRequestBody();
		$requestBody->setEntity(FooEntity::class);
		$requestBody->setRequired($required);
		$requestBody->setValidation(false);
		$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
		$endpoint->setRequestBody($requestBody);

		$request = (new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()))
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withMethod('POST')
			->withBody(Utils::streamFor(''));

		if ($required) {
			Assert::exception(fn () => $mapping->map($request, $response), ClientErrorException::class, 'Invalid json data');
		} else {
			Assert::null($mapping->map($request, $response)->getAttribute(RequestAttributes::ATTR_REQUEST_ENTITY));
		}

		$entity = $mapping->map($request->withBody(Utils::streamFor('{}')), $response)->getAttribute(RequestAttributes::ATTR_REQUEST_ENTITY);
		Assert::type(FooEntity::class, $entity);
	}
});

// Optional request body is omitted only if it is completely empty, otherwise it must be valid
Toolkit::test(function (): void {
	$requestBody = new EndpointRequestBody();
	$requestBody->setEntity(FooEntity::class);
	$requestBody->setRequired(false);
	$requestBody->setValidation(false);
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$endpoint->setRequestBody($requestBody);

	foreach ([' ', 'null', '0', '{"0":1}'] as $body) {
		$request = (new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()))
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withMethod('POST')
			->withBody(Utils::streamFor($body));

		Assert::exception(
			fn () => (new RequestEntityMapping())->map($request, new ApiResponse(Psr7ResponseFactory::fromGlobal())),
			ClientErrorException::class,
			'Invalid json data%A?%'
		);
	}
});

// Omitted optional request body is an error of the client if the endpoint requires the entity
Toolkit::test(function (): void {
	$requestBody = new EndpointRequestBody();
	$requestBody->setEntity(FooEntity::class);
	$requestBody->setValidation(false);
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$endpoint->setRequestBody($requestBody);

	$request = (new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()))
		->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
		->withMethod('POST')
		->withBody(Utils::streamFor(''));
	$mapped = (new RequestEntityMapping())->map($request, new ApiResponse(Psr7ResponseFactory::fromGlobal()));

	Assert::null($mapped->getEntity(null));

	$exception = Assert::exception(fn () => $mapped->getEntity(), ClientErrorException::class, 'Request body is required');
	Assert::same(400, $exception?->getCode());

	// Entity was not mapped at all
	Assert::exception(fn () => $request->getEntity(), InvalidStateException::class, 'No request entity found');
});

// Entity, which does not read JSON body (e.g. uploaded files, php://input is empty for multipart/form-data), is always mapped
Toolkit::test(function (): void {
	$entity = new class implements IRequestEntity {

		public mixed $data = null;

		public function fromRequest(ApiRequest $request): static
		{
			$this->data = [$request->getParsedBody(), $request->getQueryParams()];

			return $this;
		}

		/**
		 * @return array<string, mixed>
		 */
		public function getRequestProperties(): array
		{
			return [];
		}

	};
	$requestBody = new EndpointRequestBody();
	$requestBody->setEntity($entity::class);
	$requestBody->setValidation(false);
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$endpoint->setRequestBody($requestBody);

	foreach ([['title' => 'T'], []] as $post) {
		$request = (new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()))
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withMethod('POST')
			->withHeader('Content-Type', 'multipart/form-data; boundary=x')
			->withParsedBody($post)
			->withQueryParams(['q' => '1'])
			->withBody(Utils::streamFor(''));
		$mapped = (new RequestEntityMapping())->map($request, new ApiResponse(Psr7ResponseFactory::fromGlobal()));

		Assert::same([$post, ['q' => '1']], $mapped->getEntity()->data);
	}
});

// Optional request body of unknown size may be omitted
Toolkit::test(function (): void {
	$requestBody = new EndpointRequestBody();
	$requestBody->setEntity(NotEmptyEntity::class);
	$requestBody->setValidation(false);
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$endpoint->setRequestBody($requestBody);

	$map = static fn (string $body): ApiRequest => (new RequestEntityMapping())->map(
		(new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()))
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withMethod('POST')
			->withBody(FnStream::decorate(Utils::streamFor($body), ['getSize' => static fn (): ?int => null])),
		new ApiResponse(Psr7ResponseFactory::fromGlobal())
	);

	Assert::null($map('')->getEntity(null));
	Assert::same(1, $map('{"foo":1}')->getEntity()->foo);
});

// Invalid entity created from query is not considered to be an omitted request body
Toolkit::test(function (): void {
	$requestBody = new EndpointRequestBody();
	$requestBody->setEntity(RequiredEntity::class);
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$endpoint->setRequestBody($requestBody);

	$mapping = new RequestEntityMapping();
	$mapping->setValidator(new BasicValidator());
	$request = (new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()))
		->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
		->withMethod('GET')
		->withBody(Utils::streamFor(''));
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());

	Assert::exception(static fn () => $mapping->map($request, $response), ValidationException::class);
	Assert::same('Foo', $mapping->map($request->withQueryParams(['title' => 'Foo']), $response)->getEntity()->title);
});

// Invalid optional request body of unknown size is not considered to be omitted
Toolkit::test(function (): void {
	$requestBody = new EndpointRequestBody();
	$requestBody->setEntity(NotEmptyEntity::class);
	$requestBody->setValidation(false);
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$endpoint->setRequestBody($requestBody);

	$request = (new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()))
		->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
		->withMethod('POST')
		->withBody(FnStream::decorate(Utils::streamFor('{"foo":'), ['getSize' => static fn (): ?int => null]));

	Assert::exception(
		static fn () => (new RequestEntityMapping())->map($request, new ApiResponse(Psr7ResponseFactory::fromGlobal())),
		ClientErrorException::class,
		'Invalid json data'
	);
});
