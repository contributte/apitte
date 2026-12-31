<?php declare(strict_types = 1);

namespace Tests\Fixtures\Handler;

use Apitte\Core\Handler\IHandler;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;

class ReturnValueHandler implements IHandler
{

	public function __construct(
		private readonly mixed $value,
	)
	{
	}

	public function handle(ApiRequest $request, ApiResponse $response): mixed
	{
		return $this->value;
	}

}
