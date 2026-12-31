<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../../bootstrap.php';

use Apitte\Core\Exception\Api\ServerErrorException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Debug\Negotiation\Transformer\DebugTransformer;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Tester\Assert;

// Response and exception are dumped instead of the original body
Toolkit::test(function (): void {
	$transformer = new DebugTransformer();
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = (new ApiResponse(Psr7ResponseFactory::fromGlobal()))->withStatus(201);

	$dumped = $transformer->transform($request, $response);

	Assert::same(599, $dumped->getStatusCode());
	Assert::same(['text/html'], $dumped->getHeader('Content-Type'));
	Assert::contains(ApiResponse::class, (string) $dumped->getBody());
	Assert::contains('201', (string) $dumped->getBody());
	Assert::notContains(ServerErrorException::class, (string) $dumped->getBody());

	$dumped = $transformer->transform($request, $response, ['exception' => new ServerErrorException('Database is not available')]);

	Assert::contains(ServerErrorException::class, (string) $dumped->getBody());
	Assert::contains('Database is not available', (string) $dumped->getBody());
});
