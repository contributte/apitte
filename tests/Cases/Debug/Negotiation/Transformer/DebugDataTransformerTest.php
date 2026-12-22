<?php declare(strict_types = 1);

use Apitte\Core\Http\ApiRequest;
use Apitte\Core\Http\ApiResponse;
use Apitte\Debug\Negotiation\Transformer\DebugDataTransformer;
use Apitte\Negotiation\Http\ArrayEntity;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Psr7\Psr7ServerRequestFactory;
use Contributte\Tester\Toolkit;
use Tester\Assert;
use Tracy\Debugger;

require_once __DIR__ . '/../../../../bootstrap.php';

// Warnings
Toolkit::test(static function (): void {
	$transformer = new DebugDataTransformer();

	$request = new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal());
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
	$response = $response->withEntity(ArrayEntity::from(['foo' => 'bar']));
	$response = $transformer->transform($request, $response);

	$response->getBody()->rewind();
	$expected = version_compare(Debugger::Version, '2.8.0', '<') ? '
Apitte\Negotiation\Http\ArrayEntity %a%
   data protected => array (1)
   |  foo => "bar" (3)
' : '
Apitte\Negotiation\Http\ArrayEntity %a%
   data: array (1)
   |  \'foo\' => \'bar\'
';
	Assert::match(trim($expected), $response->getBody()->getContents());
});

// Global options of Tracy are not changed
Toolkit::test(static function (): void {
	$maxDepth = Debugger::$maxDepth;
	$maxLength = Debugger::$maxLength;

	$transformer = new DebugDataTransformer(2, 5);
	$response = (new ApiResponse(Psr7ResponseFactory::fromGlobal()))->withEntity(ArrayEntity::from(['foo' => 'barbarbar', 'nested' => ['a' => ['b' => ['c' => 1]]]]));
	$response = $transformer->transform(new ApiRequest(Psr7ServerRequestFactory::fromSuperGlobal()), $response);

	Assert::same($maxDepth, Debugger::$maxDepth);
	Assert::same($maxLength, Debugger::$maxLength);

	$response->getBody()->rewind();
	$dump = $response->getBody()->getContents();
	Assert::notContains("'c'", $dump);
});
