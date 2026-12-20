<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Exception\Api\ClientErrorException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Negotiation\Transformer\CsvTransformer;
use Apitte\Negotiation\Transformer\JsonTransformer;
use Apitte\Negotiation\Transformer\JsonUnifyTransformer;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Tester\Assert;

// Body written by the controller before an exception is not sent with the error
Toolkit::test(function (): void {
	$transformers = [
		'json' => new JsonTransformer(),
		'unify' => new JsonUnifyTransformer(),
		'csv' => new CsvTransformer(),
	];

	foreach ($transformers as $name => $transformer) {
		$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
		$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
		// Clone shares the body stream with the response passed to the controller
		$response->getBody();
		$response->writeJsonBody(['secret' => 'success-data']);
		Assert::contains('secret', (string) $response->getBody(), $name);

		$response = $transformer->transform($request, $response, ['exception' => new ClientErrorException('Failed', 409)]);
		$response->getBody()->rewind();
		$contents = $response->getBody()->getContents();

		Assert::same(409, $response->getStatusCode(), $name);
		Assert::notContains('secret', $contents, $name);
		Assert::contains('Failed', $contents, $name);
	}
});
