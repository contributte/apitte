<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Exception\Api\ClientErrorException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Core\Http\RequestAttributes;
use Apitte\Core\Mapping\Parameter\BooleanTypeMapper;
use Apitte\Core\Mapping\Parameter\DateTimeTypeMapper;
use Apitte\Core\Mapping\Parameter\FloatTypeMapper;
use Apitte\Core\Mapping\Parameter\IntegerTypeMapper;
use Apitte\Core\Mapping\Parameter\ITypeMapper;
use Apitte\Core\Mapping\Parameter\StringTypeMapper;
use Apitte\Core\Mapping\RequestParameterMapping;
use Apitte\Core\Schema\Endpoint;
use Apitte\Core\Schema\EndpointHandler;
use Apitte\Core\Schema\EndpointParameter;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use Tester\Assert;
use Tester\TestCase;
use Tests\Fixtures\Mapping\Parameter\MyEmailTypeMapper;

final class RequestParameterMappingTest extends TestCase
{

	private RequestParameterMapping $requestParameterMapping;

	private ApiRequest $request;

	private ApiResponse $response;

	public function testIntInPath(): void
	{
		$handler = new EndpointHandler('class', 'method');

		$endpoint = new Endpoint($handler);

		$idEndpointParameter = new EndpointParameter('id', EndpointParameter::TYPE_INTEGER);
		$idEndpointParameter->setIn(EndpointParameter::IN_PATH);
		$idEndpointParameter->setRequired(false);
		$idEndpointParameter->setAllowEmpty(true);

		$endpoint->addParameter($idEndpointParameter);

		$request = $this->request
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, [
				'id' => null,
			]);

		// ---- test optional parameter

		$notRequiredIdResponse = $this->requestParameterMapping->map(
			$request,
			$this->response
		);

		Assert::null($notRequiredIdResponse->getAttribute(RequestAttributes::ATTR_PARAMETERS)['id']);

		// ---- test throw missing parameter

		$idEndpointParameter->setRequired(true);

		Assert::throws(
			function () use ($request): void {
				$this->requestParameterMapping->map($request, $this->response);
			},
			ClientErrorException::class,
			'Path request parameter "id" should be provided.',
			400
		);

		// ---- test correct map int parameter

		$requestWithId = $request->withAttribute(RequestAttributes::ATTR_PARAMETERS, [
			'id' => '10',
		]);

		$requiredIdResponse = $this->requestParameterMapping->map($requestWithId, $this->response);

		Assert::true(
			array_key_exists(
				'id',
				$requiredIdResponse->getAttribute(RequestAttributes::ATTR_PARAMETERS)
			)
		);
		Assert::same(10, $requiredIdResponse->getAttribute(RequestAttributes::ATTR_PARAMETERS)['id']);

		// ---- test throw empty parameter

		$requestWithEmptyId = $request->withAttribute(RequestAttributes::ATTR_PARAMETERS, [
			'id' => '',
		]);
		$idEndpointParameter->setAllowEmpty(false);

		Assert::throws(
			function () use ($requestWithEmptyId): void {
				$this->requestParameterMapping->map($requestWithEmptyId, $this->response);
			},
			ClientErrorException::class,
			'Path request parameter "id" should not be empty.',
			400
		);
	}

	public function testFloatInQuery(): void
	{
		$handler = new EndpointHandler('class', 'method');

		$endpoint = new Endpoint($handler);

		$scoreEndpointParameter = new EndpointParameter('score', EndpointParameter::TYPE_FLOAT);
		$scoreEndpointParameter->setIn(EndpointParameter::IN_QUERY);
		$scoreEndpointParameter->setRequired(false);
		$scoreEndpointParameter->setAllowEmpty(true);

		$endpoint->addParameter($scoreEndpointParameter);

		$request = $this->request
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, [
				'score' => null,
			]);

		$noScoreResponse = $this->requestParameterMapping->map($request, $this->response);

		Assert::equal(['score' => null], $noScoreResponse->getAttribute(RequestAttributes::ATTR_PARAMETERS));

		$requestWithIdAndScore = $request->withAttribute(
			RequestAttributes::ATTR_PARAMETERS,
			[
				'score' => '3.33',
			]
		);

		$scoreResponse = $this->requestParameterMapping->map(
			$requestWithIdAndScore,
			$this->response
		);

		Assert::equal(
			[
				'score' => 3.33,
			],
			$scoreResponse->getAttribute(RequestAttributes::ATTR_PARAMETERS)
		);

		$scoreEndpointParameter->setRequired(true);

		Assert::throws(
			function () use ($request): void {
				$this->requestParameterMapping->map($request, $this->response);
			},
			ClientErrorException::class,
			'Query request parameter "score" should be provided.',
			400
		);
	}

	public function testStringInCookie(): void
	{
		$handler = new EndpointHandler('class', 'method');

		$endpoint = new Endpoint($handler);

		$sessionEndpointParameter = new EndpointParameter('session', EndpointParameter::TYPE_STRING);
		$sessionEndpointParameter->setIn(EndpointParameter::IN_COOKIE);
		$sessionEndpointParameter->setRequired(false);
		$sessionEndpointParameter->setAllowEmpty(false);

		$endpoint->addParameter($sessionEndpointParameter);

		$request = $this->request
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, [])
			->withCookieParams(
				[
					'session' => null,
				]
			);

		$responseWithoutCookie = $this->requestParameterMapping->map($request, $this->response);
		Assert::equal(['session' => null], $responseWithoutCookie->getCookieParams());

		$requestWithEmptyCookie = $request->withCookieParams(
			[
				'session' => '',
			]
		);

		Assert::throws(
			function () use ($requestWithEmptyCookie): void {
				$this->requestParameterMapping->map($requestWithEmptyCookie, $this->response);
			},
			ClientErrorException::class,
			'Cookie request parameter "session" should not be empty.',
			400
		);

		$requestWithCookie = $request->withCookieParams(
			[
				'session' => 'bar-baz-key',
			]
		);

		$cookieResponse = $this->requestParameterMapping->map(
			$requestWithCookie,
			$this->response
		);

		Assert::equal(['session' => 'bar-baz-key'], $cookieResponse->getCookieParams());
	}

	public function testStringInHeader(): void
	{
		$handler = new EndpointHandler('class', 'method');

		$endpoint = new Endpoint($handler);

		$authEndpointParameter = new EndpointParameter('auth', EndpointParameter::TYPE_STRING);
		$authEndpointParameter->setIn(EndpointParameter::IN_HEADER);
		$authEndpointParameter->setRequired(true);
		$authEndpointParameter->setAllowEmpty(false);

		$endpoint->addParameter($authEndpointParameter);

		$request = $this->request
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, []);

		$requestWithEmptyHeader = $request->withHeader(
			'auth',
			[
				'some',
				'',
			]
		);

		Assert::throws(
			function () use ($requestWithEmptyHeader): void {
				$this->requestParameterMapping->map($requestWithEmptyHeader, $this->response);
			},
			ClientErrorException::class,
			'Header request parameter "auth" should not be empty.',
			400
		);

		foreach (['auth', 'Auth'] as $name) {
			$requestWithHeader = $request->withHeader(
				$name,
				[
					'some',
					'other',
				]
			);

			$headerResponse = $this->requestParameterMapping->map($requestWithHeader, $this->response);

			Assert::equal(
				[
					'some',
					'other',
				],
				$headerResponse->getHeader($name)
			);
		}
	}

	public function testNonStringInHeader(): void
	{
		$handler = new EndpointHandler('class', 'method');

		$endpoint = new Endpoint($handler);

		$pageEndpointParameter = new EndpointParameter('X-Page', EndpointParameter::TYPE_INTEGER);
		$pageEndpointParameter->setIn(EndpointParameter::IN_HEADER);
		$endpoint->addParameter($pageEndpointParameter);

		$sinceEndpointParameter = new EndpointParameter('X-Since', EndpointParameter::TYPE_DATETIME);
		$sinceEndpointParameter->setIn(EndpointParameter::IN_HEADER);
		$endpoint->addParameter($sinceEndpointParameter);

		$request = $this->request
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, [])
			->withHeader('X-Page', '5')
			->withHeader('X-Since', '2024-01-02T03:04:05+00:00');

		// Valid values are kept as sent, the headers can contain strings only
		$headerResponse = $this->requestParameterMapping->map($request, $this->response);

		Assert::same(['5'], $headerResponse->getHeader('X-Page'));
		Assert::same(['2024-01-02T03:04:05+00:00'], $headerResponse->getHeader('X-Since'));

		Assert::throws(
			function () use ($request): void {
				$this->requestParameterMapping->map($request->withHeader('X-Page', 'five'), $this->response);
			},
			ClientErrorException::class,
			'Header request parameter "X-Page" should be of type integer.',
			400
		);
	}

	public function testDatetimeInQuery(): void
	{
		$handler = new EndpointHandler('class', 'method');

		$endpoint = new Endpoint($handler);

		$parameter = new EndpointParameter('datetime', EndpointParameter::TYPE_DATETIME);
		$parameter->setIn(EndpointParameter::IN_QUERY);
		$parameter->setRequired(true);
		$parameter->setAllowEmpty(false);

		$endpoint->addParameter($parameter);

		$requestWithDatetime = $this->request
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, ['datetime' => '2010-12-07T23:00:00+01:00']);

		$this->requestParameterMapping->map($requestWithDatetime, $this->response);

		$requestWithInvalidDatetime = $this->request
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, ['datetime' => 'foobar']);

		Assert::throws(
			function () use ($requestWithInvalidDatetime): void {
				$this->requestParameterMapping->map($requestWithInvalidDatetime, $this->response);
			},
			ClientErrorException::class,
			'Query request parameter "datetime" should be of type datetime in format ISO 8601 (Y-m-d\TH:i:sP).',
			400
		);

		$requestWithEmptyDatetime = $this->request
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, ['datetime' => '']);

		Assert::throws(
			function () use ($requestWithEmptyDatetime): void {
				$this->requestParameterMapping->map($requestWithEmptyDatetime, $this->response);
			},
			ClientErrorException::class,
			'Query request parameter "datetime" should not be empty.',
			400
		);

		$requestWithNoDatetime = $this->request
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, []);

		Assert::throws(
			function () use ($requestWithNoDatetime): void {
				$this->requestParameterMapping->map($requestWithNoDatetime, $this->response);
			},
			ClientErrorException::class,
			'Query request parameter "datetime" should be provided.',
			400
		);
	}

	public function testEmailInQuery(): void
	{
		$handler = new EndpointHandler('class', 'method');

		$endpoint = new Endpoint($handler);

		$parameter = new EndpointParameter('email', 'email');
		$parameter->setIn(EndpointParameter::IN_QUERY);
		$parameter->setRequired(true);
		$parameter->setAllowEmpty(false);

		$endpoint->addParameter($parameter);

		$requestWithDatetime = $this->request
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, ['email' => 'test@test.com']);

		$this->requestParameterMapping->map($requestWithDatetime, $this->response);

		$requestWithInvalidDatetime = $this->request
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, ['email' => 'foobar']);

		Assert::throws(
			function () use ($requestWithInvalidDatetime): void {
				$this->requestParameterMapping->map($requestWithInvalidDatetime, $this->response);
			},
			ClientErrorException::class,
			'Query request parameter "email" should be of type email. Pass valid email address.',
			400
		);

		$requestWithEmptyDatetime = $this->request
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, ['email' => '']);

		Assert::throws(
			function () use ($requestWithEmptyDatetime): void {
				$this->requestParameterMapping->map($requestWithEmptyDatetime, $this->response);
			},
			ClientErrorException::class,
			'Query request parameter "email" should not be empty.',
			400
		);

		$requestWithNoDatetime = $this->request
			->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
			->withAttribute(RequestAttributes::ATTR_PARAMETERS, []);

		Assert::throws(
			function () use ($requestWithNoDatetime): void {
				$this->requestParameterMapping->map($requestWithNoDatetime, $this->response);
			},
			ClientErrorException::class,
			'Query request parameter "email" should be provided.',
			400
		);
	}

	public function testEnumForOtherTypes(): void
	{
		$endpoint = new Endpoint(new EndpointHandler('class', 'method'));

		$sort = new EndpointParameter('sort', EndpointParameter::TYPE_STRING);
		$sort->setIn(EndpointParameter::IN_QUERY);
		$sort->setRequired(false);
		$sort->setEnum(['name', 'created']);
		$endpoint->addParameter($sort);

		$level = new EndpointParameter('level', EndpointParameter::TYPE_INTEGER);
		$level->setIn(EndpointParameter::IN_QUERY);
		$level->setRequired(false);
		$level->setEnum([1, 2, 3]);
		$endpoint->addParameter($level);

		$map = fn (array $parameters): array => $this->requestParameterMapping->map(
			$this->request
				->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint)
				->withAttribute(RequestAttributes::ATTR_PARAMETERS, $parameters),
			$this->response
		)->getAttribute(RequestAttributes::ATTR_PARAMETERS);

		Assert::same(['sort' => 'name', 'level' => 2], $map(['sort' => 'name', 'level' => '2']));
		Assert::same(['level' => 3], $map(['level' => '03']));
		Assert::same([], $map([]));

		Assert::exception(
			static fn () => $map(['sort' => 'password']),
			ClientErrorException::class,
			'Query request parameter "sort" is not in the allowed values.'
		);
		Assert::exception(
			static fn () => $map(['level' => '999']),
			ClientErrorException::class,
			'Query request parameter "level" is not in the allowed values.'
		);
	}

	public function testNormalizedHeaderIsPassedToRequest(): void
	{
		$mapper = new class implements ITypeMapper {

			/**
			 * @param mixed[] $options
			 */
			public function normalize(mixed $value, array $options = []): string
			{
				return strtolower((string) $value);
			}

		};
		$this->requestParameterMapping->addMapper('lowercase', $mapper);

		$parameter = new EndpointParameter('X-Language', 'lowercase');
		$parameter->setIn(EndpointParameter::IN_HEADER);
		$endpoint = new Endpoint(new EndpointHandler('class', 'method'));
		$endpoint->addParameter($parameter);

		$request = $this->requestParameterMapping->map(
			$this->request
				->withHeader('X-Language', ['CS', 'EN'])
				->withAttribute(RequestAttributes::ATTR_ENDPOINT, $endpoint),
			$this->response
		);

		Assert::same(['cs', 'en'], $request->getHeader('X-Language'));
	}

	protected function setUp(): void
	{
		$this->requestParameterMapping = new RequestParameterMapping();

		$this->requestParameterMapping->addMapper(EndpointParameter::TYPE_BOOLEAN, new BooleanTypeMapper());
		$this->requestParameterMapping->addMapper(EndpointParameter::TYPE_DATETIME, new DateTimeTypeMapper());
		$this->requestParameterMapping->addMapper(EndpointParameter::TYPE_FLOAT, new FloatTypeMapper());
		$this->requestParameterMapping->addMapper(EndpointParameter::TYPE_INTEGER, new IntegerTypeMapper());
		$this->requestParameterMapping->addMapper(EndpointParameter::TYPE_STRING, new StringTypeMapper());
		$this->requestParameterMapping->addMapper('email', new MyEmailTypeMapper());

		$this->request = new ApiRequest(
			new ServerRequest(
				'GET',
				'/'
			)
		);
		$this->response = new ApiResponse(new Response());
	}

}

(new RequestParameterMappingTest())->run();
