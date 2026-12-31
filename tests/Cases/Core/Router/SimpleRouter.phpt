<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Exception\Api\ClientErrorException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\RequestAttributes;
use Apitte\Core\Router\SimpleRouter;
use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointHandler;
use Apitte\Core\Schema\EndpointParameter;
use Apitte\Core\Schema\Schema;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Nette\Utils\RegexpException;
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

// Error of regular expression is not hidden as not matched route
Toolkit::test(function (): void {
	$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
	$endpoint->addMethod('GET');
	$endpoint->setPattern('#^/(a+)+$#');

	$schema = new Schema();
	$schema->addEndpoint($endpoint);

	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()->withNewUri('http://example.com/' . str_repeat('a', 100) . 'b'));
	$router = new SimpleRouter($schema);

	$backtrackLimit = ini_set('pcre.backtrack_limit', '100');

	try {
		Assert::exception(static fn () => $router->match($request), RegexpException::class);
	} finally {
		ini_set('pcre.backtrack_limit', (string) $backtrackLimit);
	}
});
