<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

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

// Encode - text, which spreadsheet applications evaluate as a formula, is escaped
Toolkit::test(function (): void {
	$transformer = new CsvTransformer();
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
	$response = $response->withEntity(
		(new CsvEntity(null))
			->withRows([
				['=HYPERLINK("http://example.com")', '+1+1', '-2+3', '@SUM(A1)', "\tA", "\rA"],
				['-5', '+1.5', -5, 1.5, 'a=b', ''],
			])
	);

	$response = $transformer->transform($request, $response);
	$response->getBody()->rewind();

	Assert::equal("\"'=HYPERLINK(\"\"http://example.com\"\")\",'+1+1,'-2+3,'@SUM(A1),\"'\tA\",\"'\rA\"\n-5,+1.5,-5,1.5,a=b,", $response->getContents());
});

// Encode - escaping can be disabled
Toolkit::test(function (): void {
	$transformer = new CsvTransformer(escapeFormulas: false);
	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
	$response = $response->withEntity((new CsvEntity(null))->withRows([['+420 777 123 456', '@john']]));

	$response = $transformer->transform($request, $response);
	$response->getBody()->rewind();

	Assert::equal('"+420 777 123 456",@john', $response->getContents());
});

// Encode - only text which starts with a special character and is not a number is escaped
Toolkit::test(function (): void {
	$cases = [
		'=' => "'=",
		'-' => "'-",
		'-5abc' => "'-5abc",
		'-0x1A' => "'-0x1A",
		'+1e5' => '+1e5',
		'-.5' => '-.5',
		"'=1" => "'=1",
		'a@example.com' => 'a@example.com',
	];
	$rows = array_map(static fn (string $value): array => [$value], array_map(strval(...), array_keys($cases)));
	$rows[] = [true];
	$rows[] = [-1.5];

	$response = (new ApiResponse(Psr7ResponseFactory::fromGlobal()))->withEntity((new CsvEntity(null))->withRows($rows));
	$response = (new CsvTransformer())->transform(new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()), $response);

	Assert::same(implode("\n", [...array_values($cases), '1', '-1.5']), (string) $response->getBody());
});

// Encode - value cannot leave its cell
Toolkit::test(function (): void {
	$rows = [['x\\",=1+1,\\"', 'a\\'], ["\n=1+1", 'b']];
	$response = (new ApiResponse(Psr7ResponseFactory::fromGlobal()))->withEntity((new CsvEntity(null))->withRows($rows));
	$response = (new CsvTransformer())->transform(new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()), $response);

	$fp = fopen('php://temp', 'r+');
	fwrite($fp, (string) $response->getBody());
	rewind($fp);

	Assert::same($rows[0], fgetcsv($fp, escape: ''));
	Assert::same(["'\n=1+1", 'b'], fgetcsv($fp, escape: ''));
	Assert::false(fgetcsv($fp, escape: ''));
	fclose($fp);
});

// Encode - formulas are escaped also in descendants, which do not call the parent constructor
Toolkit::test(function (): void {
	$transformer = new class extends CsvTransformer {

		public function __construct()
		{
			// Descendant with its own constructor
		}

	};
	$response = (new ApiResponse(Psr7ResponseFactory::fromGlobal()))->withEntity((new CsvEntity(null))->withRows([['=1']]));
	$response = $transformer->transform(new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()), $response);

	Assert::same("'=1", (string) $response->getBody());
});
