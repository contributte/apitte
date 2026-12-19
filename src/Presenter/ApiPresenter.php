<?php declare(strict_types = 1);

namespace Apitte\Presenter;

use Apitte\Core\Application\IApplication;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Psr7\Psr7UriFactory;
use InvalidArgumentException;
use Nette\Application\IPresenter;
use Nette\Application\Request;
use Nette\Application\Response;
use Nette\Application\Responses\CallbackResponse;
use Nette\Http\IRequest as IHttpRequest;
use Nette\Http\IResponse as IHttpResponse;
use Nette\Http\Request as HttpRequest;

class ApiPresenter implements IPresenter
{

	public function __construct(
		private readonly IApplication $application,
		private readonly HttpRequest $request,
	)
	{
	}

	public function run(Request $request): Response
	{
		$url = $this->request->getUrl();

		try {
			$psrRequest = Psr7ServerRequestFactory::fromNette($this->request)
				->withUri(Psr7UriFactory::fromNette($url));
		} catch (InvalidArgumentException) {
			// HTTP request cannot be represented as PSR7 request (e.g. invalid header name or value)
			return new CallbackResponse(static function (IHttpRequest $httpRequest, IHttpResponse $httpResponse): void {
				$httpResponse->setCode(ApiResponse::S400_BAD_REQUEST);
			});
		}

		$psrRequest = new ApiRequest($psrRequest);

		return new CallbackResponse(function () use ($psrRequest): void {
			$this->application->runWith($psrRequest);
		});
	}

}
