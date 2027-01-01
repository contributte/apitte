<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Exception\Logical\InvalidStateException;
use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Negotiation\Http\CsvEntity;
use Apitte\Negotiation\Transformer\CsvTransformer;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Tester\Assert;

// Encode
Toolkit::test(function (): void {
	$transformer = new CsvTransformer();
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
	$response = $response->withEntity(
		(new CsvEntity(null))
			->withRows([
				['1', '2', '3'],
				['4', '5', '6'],
				['7', '8', '9'],
			])->withHeader(['A', 'B', 'C'])
	);

	$response = $transformer->transform($request, $response);
	$response->getBody()->rewind();

	Assert::equal('A,B,C
1,2,3
4,5,6
7,8,9', $response->getContents());
});

// Encode large data without truncating
Toolkit::test(function (): void {
	$transformer = new CsvTransformer();
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
	$rows = array_fill(0, 20000, [str_repeat('a', 100)]);
	$response = $response->withEntity((new CsvEntity(null))->withRows($rows));

	$response = $transformer->transform($request, $response);
	$response->getBody()->rewind();

	Assert::same(implode("\n", array_fill(0, 20000, str_repeat('a', 100))), $response->getContents());
});

// Nested data cannot be encoded
Toolkit::test(function (): void {
	$transformer = new CsvTransformer();
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
	$response = $response->withEntity((new CsvEntity(null))->withRows([['1', ['2']]]));

	Assert::exception(fn () => $transformer->transform($request, $response), InvalidStateException::class, 'CSV need flat array');
});

// Null is encoded as an empty cell
Toolkit::test(function (): void {
	$response = (new ApiResponse(Psr7ResponseFactory::fromGlobal()))->withEntity((new CsvEntity(null))->withRows([['1', null, '3']]));
	$response = (new CsvTransformer())->transform(new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()), $response);

	Assert::same('1,,3', (string) $response->getBody());
});
