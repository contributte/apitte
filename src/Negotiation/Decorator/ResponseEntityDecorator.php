<?php declare(strict_types = 1);

namespace Apitte\Negotiation\Decorator;

use Apitte\Core\Decorator\IErrorDecorator;
use Apitte\Core\Decorator\IResponseDecorator;
use Apitte\Core\Exception\ApiException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Negotiation\ContentNegotiation;
use Override;

class ResponseEntityDecorator implements IResponseDecorator, IErrorDecorator
{

	public function __construct(
		private readonly ContentNegotiation $negotiation,
	)
	{
	}

	#[Override]
	public function decorateError(ApiRequest $request, ApiResponse $response, ApiException $error): ApiResponse
	{
		return $this->negotiation->negotiate($request, $response, ['exception' => $error]);
	}

	#[Override]
	public function decorateResponse(ApiRequest $request, ApiResponse $response): ApiResponse
	{
		// Cannot negotiate response without entity
		if ($response->getEntity() === null) {
			return $response;
		}

		return $this->negotiation->negotiate($request, $response);
	}

}
