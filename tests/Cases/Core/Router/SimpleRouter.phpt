<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Exception\Api\ClientErrorException;
use Apitte\Core\Exception\Api\MethodNotAllowedException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\RequestAttributes;
use Apitte\Core\Router\SimpleRouter;
use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointHandler;
use Apitte\Core\Schema\EndpointNegotiation;
use Apitte\Core\Schema\EndpointParameter;
use Apitte\Core\Schema\Schema;
use Apitte\Core\Utils\Helpers;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Tester\Assert;

// Match parameter {id}
Toolkit::test(function (): void {
	$handler = new EndpointHandler('class', 'method');

	$endpoint = new Endpoint($handler);
	$endpoint->addMethod('GET');
	$endpoint->setPattern('#^/users/(?P<id>[^/]+)#');

	$id = new EndpointParameter('id');
	$endpoint->addParameter($id);

	$schema = new Schema();
	$schema->addEndpoint($endpoint);

	$request = Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/users/22/');
	$request = new ApiRequest($request);
	$request2 = $request->withNewUri('http://example.com/not-matched/');
	$router = new SimpleRouter($schema);
	$matched = $router->match($request);
	$notMatched = $router->match($request2);

	Assert::null($notMatched);
	Assert::type($request, $matched);
	Assert::true(isset($matched->getAttribute(RequestAttributes::ATTR_PARAMETERS)['id']));
	Assert::equal('22', $matched->getAttribute(RequestAttributes::ATTR_PARAMETERS)['id']);
});

// Match parameters {foo}/{bar}
Toolkit::test(function (): void {
	$handler = new EndpointHandler('class', 'method');

	$endpoint = new Endpoint($handler);
	$endpoint->addMethod('GET');
	$endpoint->setPattern('#^/users/(?P<foo>[^/]+)/(?P<bar>[^/]+)#');

	$foo = new EndpointParameter('foo');
	$endpoint->addParameter($foo);

	$bar = new EndpointParameter('bar');
	$endpoint->addParameter($bar);

	$schema = new Schema();
	$schema->addEndpoint($endpoint);

	$request = Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/users/1/baz');
	$request = new ApiRequest($request);
	$router = new SimpleRouter($schema);
	$matched = $router->match($request);

	Assert::type($request, $matched);
	Assert::true(isset($matched->getAttribute(RequestAttributes::ATTR_PARAMETERS)['foo']));
	Assert::equal('1', $matched->getAttribute(RequestAttributes::ATTR_PARAMETERS)['foo']);
	Assert::true(isset($matched->getAttribute(RequestAttributes::ATTR_PARAMETERS)['bar']));
	Assert::equal('baz', $matched->getAttribute(RequestAttributes::ATTR_PARAMETERS)['bar']);
});

// Matched second endpoint, first have invalid method
Toolkit::test(function (): void {
	$handler = new EndpointHandler('class', 'method');

	$schema = new Schema();

	$endpoint1 = new Endpoint($handler);
	$endpoint1->addMethod('GET');
	$endpoint1->setPattern('#/foo#');
	$schema->addEndpoint($endpoint1);

	$endpoint2 = new Endpoint($handler);
	$endpoint2->addMethod('POST');
	$endpoint2->setPattern('#/foo#');
	$schema->addEndpoint($endpoint2);

	$request = Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/foo')
		->withMethod('POST');
	$request = new ApiRequest($request);
	$router = new SimpleRouter($schema);
	$matched = $router->match($request);

	Assert::same($matched->getAttribute(RequestAttributes::ATTR_ENDPOINT), $endpoint2);
});

// Not matched, invalid method
Toolkit::test(function (): void {
	$handler = new EndpointHandler('class', 'method');

	$endpoint = new Endpoint($handler);
	$endpoint->addMethod('GET');
	$endpoint->setPattern('#/foo#');
	$endpoint->setMask('/foo');

	$schema = new Schema();
	$schema->addEndpoint($endpoint);

	$request = Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/foo')
		->withMethod('POST');
	$request = new ApiRequest($request);
	$router = new SimpleRouter($schema);

	Assert::exception(function () use ($router, $request): void {
		$router->match($request);
	}, ClientErrorException::class, 'Method "POST" is not allowed for endpoint "/foo".');
});

// Not matched, invalid url
Toolkit::test(function (): void {
	$handler = new EndpointHandler('class', 'method');

	$endpoint = new Endpoint($handler);
	$endpoint->addMethod('GET');
	$endpoint->setPattern('#/foo#');

	$schema = new Schema();
	$schema->addEndpoint($endpoint);

	$request = Psr7ServerRequestFactory::fromSuperGlobal()
		->withMethod('GET');
	$request = new ApiRequest($request);
	$router = new SimpleRouter($schema);
	$matched = $router->match($request);

	Assert::null($matched);
});

// Path parameters are percent-decoded, encoded slash does not split path segments
Toolkit::test(function (): void {
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$endpoint->addMethod('GET');
	$endpoint->setAttribute('pattern', '/names/(?P<name>[^/]+)');
	$endpoint->addParameter(new EndpointParameter('name'));

	$schema = new Schema();
	$schema->addEndpoint($endpoint);
	$router = new SimpleRouter($schema);

	foreach ([['J%C3%B6rg', 'Jörg'], ['a%2Fb', 'a/b'], ['a+b', 'a+b'], ['%35', '5']] as [$encoded, $decoded]) {
		$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/names/' . $encoded));
		Assert::same($decoded, $router->match($request)?->getAttribute(RequestAttributes::ATTR_PARAMETERS)['name']);
	}
});

// Parameter names, which are not valid regular expression group names
Toolkit::test(function (): void {
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$endpoint->addMethod('GET');
	$endpoint->setAttribute('pattern', '/users/(?P<' . Helpers::patternGroupName('user-id') . '>[^/]+)/(?P<' . Helpers::patternGroupName('1st') . '>[^/]+)');
	$endpoint->addParameter(new EndpointParameter('user-id'));
	$endpoint->addParameter(new EndpointParameter('1st'));

	$schema = new Schema();
	$schema->addEndpoint($endpoint);

	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/users/5/foo'));
	Assert::same(['user-id' => '5', '1st' => 'foo'], (new SimpleRouter($schema))->match($request)?->getAttribute(RequestAttributes::ATTR_PARAMETERS));
});

// Negotiation suffix is separated by dot
Toolkit::test(function (): void {
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$endpoint->addMethod('GET');
	$endpoint->setAttribute('pattern', '/users/(?P<id>[^/]+)');
	$endpoint->addParameter(new EndpointParameter('id'));
	$endpoint->addNegotiation(new EndpointNegotiation('json'));
	$endpoint->addNegotiation(new EndpointNegotiation('.xml'));

	$schema = new Schema();
	$schema->addEndpoint($endpoint);
	$router = new SimpleRouter($schema);

	foreach ([['5', '5'], ['5.json', '5'], ['5.xml', '5'], ['5json', '5json'], ['5.csv', '5.csv']] as [$path, $id]) {
		$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/users/' . $path));
		Assert::same($id, $router->match($request)?->getAttribute(RequestAttributes::ATTR_PARAMETERS)['id'], $path);
	}
});

// HEAD is allowed for GET endpoints, 405 lists allowed methods
Toolkit::test(function (): void {
	$get = new Endpoint(new EndpointHandler('class', 'get'));
	$get->addMethod('GET');
	$get->setAttribute('pattern', '/foo');

	$put = new Endpoint(new EndpointHandler('class', 'put'));
	$put->addMethod('PUT');
	$put->setAttribute('pattern', '/foo');

	$schema = new Schema();
	$schema->addEndpoint($get);
	$schema->addEndpoint($put);
	$router = new SimpleRouter($schema);

	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/foo')->withMethod('HEAD'));
	Assert::same($get, $router->match($request)?->getAttribute(RequestAttributes::ATTR_ENDPOINT));

	$exception = Assert::exception(
		fn () => $router->match($request->withMethod('POST')),
		MethodNotAllowedException::class,
		'Method "POST" is not allowed for endpoint "".',
		405
	);
	Assert::same(['GET', 'HEAD', 'PUT'], $exception->getAllowedMethods());
});

// HEAD is not listed as allowed for endpoints without GET, explicit HEAD is listed once
Toolkit::test(function (): void {
	foreach ([[['PUT'], ['PUT']], [['GET', 'HEAD'], ['GET', 'HEAD']]] as [$methods, $allowedMethods]) {
		$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
		$endpoint->setMethods($methods);
		$endpoint->setAttribute('pattern', '/foo');

		$schema = new Schema();
		$schema->addEndpoint($endpoint);

		$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/foo')->withMethod('POST'));
		$exception = Assert::exception(fn () => (new SimpleRouter($schema))->match($request), MethodNotAllowedException::class);
		Assert::same($allowedMethods, $exception->getAllowedMethods());
	}
});

// Path parameters are decoded only once, including bytes which are not valid UTF-8
Toolkit::test(function (): void {
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$endpoint->addMethod('GET');
	$endpoint->setAttribute('pattern', '/names/(?P<name>[^/]+)');
	$endpoint->addParameter(new EndpointParameter('name'));

	$schema = new Schema();
	$schema->addEndpoint($endpoint);

	foreach ([['%25', '%'], ['a%252Fb', 'a%2Fb'], ['a%0Ab', "a\nb"]] as [$encoded, $decoded]) {
		$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/names/' . $encoded));
		Assert::same($decoded, (new SimpleRouter($schema))->match($request)?->getAttribute(RequestAttributes::ATTR_PARAMETERS)['name']);
	}
});

// Path parameter which is not valid UTF-8 after decoding is not matched
Toolkit::test(function (): void {
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$endpoint->addMethod('GET');
	$endpoint->setAttribute('pattern', '/names/(?P<name>[^/]+)');
	$endpoint->addParameter(new EndpointParameter('name'));

	$schema = new Schema();
	$schema->addEndpoint($endpoint);

	foreach (['%FF', 'a%C3', '%C3%28', '%ED%A0%80'] as $encoded) {
		$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/names/' . $encoded));
		Assert::null((new SimpleRouter($schema))->match($request), $encoded);
	}
});

// Names of groups are valid regardless of length and characters of parameter names
Toolkit::test(function (): void {
	Assert::same(str_repeat('a', 32), Helpers::patternGroupName(str_repeat('a', 32)));

	foreach ([str_repeat('a', 33), '1', '-', 'user-id'] as $name) {
		Assert::match('#^p[0-9a-f]{30}$#', Helpers::patternGroupName($name));
	}

	Assert::notSame(Helpers::patternGroupName('user-id'), Helpers::patternGroupName('user--id'));
});

// Endpoint with explicit HEAD is preferred to GET endpoints regardless of their order
Toolkit::test(function (): void {
	$createEndpoint = static function (string $method, string $pattern): Endpoint {
		$endpoint = new Endpoint(new EndpointHandler('class', strtolower($method)));
		$endpoint->addMethod($method);
		$endpoint->setAttribute('pattern', $pattern);

		return $endpoint;
	};
	$get = $createEndpoint('GET', '/foo');
	$otherGet = $createEndpoint('GET', '/[a-z]+');
	$head = $createEndpoint('HEAD', '/foo');
	$put = $createEndpoint('PUT', '/foo');
	$unmatched = $createEndpoint('HEAD', '/bar');

	$cases = [
		[[$get, $head], $head],
		[[$head, $get], $head],
		[[$get, $put, $head], $head],
		// The first GET endpoint is used, endpoints which do not match or do not support HEAD are skipped
		[[$put, $get, $otherGet, $unmatched, $put], $get],
	];

	foreach ($cases as [$endpoints, $expected]) {
		$schema = new Schema();

		foreach ($endpoints as $endpoint) {
			$schema->addEndpoint($endpoint);
		}

		$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/foo')->withMethod('HEAD'));
		Assert::same($expected, (new SimpleRouter($schema))->match($request)?->getAttribute(RequestAttributes::ATTR_ENDPOINT));
	}
});

// Methods allowed by several endpoints are listed once
Toolkit::test(function (): void {
	$schema = new Schema();

	foreach (['/users/(?P<id>[^/]+)' => ['GET', 'PUT'], '/users/me' => ['GET', 'DELETE']] as $pattern => $methods) {
		$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
		$endpoint->setMethods($methods);
		$endpoint->setAttribute('pattern', $pattern);
		$schema->addEndpoint($endpoint);
	}

	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/users/me')->withMethod('POST'));
	$exception = Assert::exception(fn () => (new SimpleRouter($schema))->match($request), MethodNotAllowedException::class);
	Assert::same(['GET', 'PUT', 'HEAD', 'DELETE'], $exception->getAllowedMethods());
});

// Special characters in negotiation suffix are matched literally
Toolkit::test(function (): void {
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$endpoint->addMethod('GET');
	$endpoint->setAttribute('pattern', '/files/(?P<name>[^/]+)');
	$endpoint->addParameter(new EndpointParameter('name'));
	$endpoint->addNegotiation(new EndpointNegotiation('tar.gz'));

	$schema = new Schema();
	$schema->addEndpoint($endpoint);

	foreach (['backup.tar.gz' => 'backup', 'backup.tar-gz' => 'backup.tar-gz'] as $path => $name) {
		$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/files/' . $path));
		Assert::same($name, (new SimpleRouter($schema))->match($request)?->getAttribute(RequestAttributes::ATTR_PARAMETERS)['name']);
	}
});
