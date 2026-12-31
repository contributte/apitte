<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Exception\Api\ClientErrorException;
use Apitte\Core\Exception\ApiException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Negotiation\Transformer\CsvTransformer;
use Apitte\Negotiation\Transformer\JsonTransformer;
use Apitte\Negotiation\Transformer\JsonUnifyTransformer;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Tester\Assert;

// Error response has an error status code, also when code of exception is not one
Toolkit::test(function (): void {
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());

	foreach ([new JsonTransformer(), new JsonUnifyTransformer(), new CsvTransformer()] as $transformer) {
		foreach ([-1 => 500, 0 => 500, 200 => 500, 302 => 500, 399 => 500, 400 => 400, 404 => 404, 503 => 503, 599 => 599, 600 => 500] as $code => $status) {
			$exception = new class ('test', $code) extends ApiException {

			};

			$response = $transformer->transform($request, new ApiResponse(Psr7ResponseFactory::fromGlobal()), ['exception' => $exception]);

			Assert::same($status, $response->getStatusCode(), sprintf('%s, code %d', $transformer::class, $code));
		}
	}

	Assert::same(422, ClientErrorException::create()->withCode(422)->getStatusCode());
});
