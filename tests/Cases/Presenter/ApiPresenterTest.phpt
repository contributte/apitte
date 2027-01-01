<?php declare(strict_types = 1);

namespace Tests\Cases\Presenter;

use Apitte\Core\Application\IApplication;
use Apitte\Core\Http\ApiRequest;
use Apitte\Presenter\ApiPresenter;
use Mockery;
use Nette\Application\Request;
use Nette\Application\Responses\CallbackResponse;
use Nette\Http\IResponse;
use Nette\Http\Request as HttpRequest;
use Nette\Http\UrlScript;
use Tester\Assert;
use Tester\TestCase;

require_once __DIR__ . '/../../bootstrap.php';

class ApiPresenterTest extends TestCase
{

	public function testRequestIsPassedToApplication(): void
	{
		$passedRequest = null;
		$application = Mockery::mock(IApplication::class);
		$application->shouldReceive('runWith')->once()->with(Mockery::capture($passedRequest));
		$httpRequest = new HttpRequest(new UrlScript('http://localhost/api/users?limit=10'), headers: ['X-Foo' => 'bar'], method: 'PUT');

		$response = (new ApiPresenter($application, $httpRequest))->run(new Request('Apitte:Api'));
		$response->send($httpRequest, Mockery::mock(IResponse::class));

		Assert::type(ApiRequest::class, $passedRequest);
		Assert::same('PUT', $passedRequest->getMethod());
		Assert::same('http://localhost/api/users?limit=10', (string) $passedRequest->getUri());
		Assert::same('bar', $passedRequest->getHeaderLine('X-Foo'));
	}

	public function testMalformedRequest(): void
	{
		$application = Mockery::mock(IApplication::class);
		$application->shouldNotReceive('runWith');
		$httpRequest = new HttpRequest(new UrlScript('http://localhost/api/foo'), headers: ['X-Foo' => "a\x7Fb"]);

		$presenter = new ApiPresenter($application, $httpRequest);
		$response = $presenter->run(new Request('Apitte:Api'));
		Assert::type(CallbackResponse::class, $response);

		$httpResponse = Mockery::mock(IResponse::class);
		$httpResponse->shouldReceive('setCode')->once()->with(400);
		$response->send($httpRequest, $httpResponse);
		Assert::true(true);
	}

	protected function tearDown(): void
	{
		Mockery::close();
	}

}

(new ApiPresenterTest())->run();
