<?php declare(strict_types = 1);

require_once __DIR__ . '/../../../bootstrap.php';

use Apitte\Core\Adjuster\FileResponseAdjuster;
use Apitte\Core\Http\ApiResponse;
use Contributte\Psr7\Psr7ResponseFactory;
use Contributte\Tester\Toolkit;
use GuzzleHttp\Psr7\PumpStream;
use GuzzleHttp\Psr7\Utils;
use Tester\Assert;

Toolkit::test(function (): void {
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());
	$response = FileResponseAdjuster::adjust($response, $response->getBody(), 'filename');

	Assert::same(
		[
			'Content-Type' => ['application/octet-stream'],
			'Content-Description' => ['File Transfer'],
			'Content-Transfer-Encoding' => ['binary'],
			'Content-Disposition' => ['attachment; filename="filename"; filename*=utf-8\'\'filename'],
			'Expires' => ['0'],
			'Cache-Control' => ['must-revalidate, post-check=0, pre-check=0'],
			'Pragma' => ['public'],
			'Content-Length' => ['0'],
		],
		$response->getHeaders()
	);
});

// Quotes, backslashes, control and non-ASCII characters are replaced in the quoted filename
Toolkit::test(function (): void {
	$response = new ApiResponse(Psr7ResponseFactory::fromGlobal());

	$header = FileResponseAdjuster::adjust($response, $response->getBody(), 'evil.html";x=".pdf')->getHeaderLine('Content-Disposition');
	Assert::same('attachment; filename="evil.html_;x=_.pdf"; filename*=utf-8\'\'evil.html%22%3Bx%3D%22.pdf', $header);

	$header = FileResponseAdjuster::adjust($response, $response->getBody(), "a\\b\tč.pdf", forceDownload: false)->getHeaderLine('Content-Disposition');
	Assert::same('inline; filename="a_b___.pdf"; filename*=utf-8\'\'a%5Cb%09%C4%8D.pdf', $header);
});

// Content-Length is not sent for a stream of unknown size
Toolkit::test(function (): void {
	$response = (new ApiResponse(Psr7ResponseFactory::fromGlobal()))->withHeader('Content-Length', '10');
	$stream = new PumpStream(static fn (): string|false => false);

	$response = FileResponseAdjuster::adjust($response, $stream, 'filename');

	Assert::false($response->hasHeader('Content-Length'));
	Assert::same($stream, $response->getBody());
});

// Empty file has known size, previous Content-Length is not kept for unknown size
Toolkit::test(function (): void {
	$response = (new ApiResponse(Psr7ResponseFactory::fromGlobal()))->withHeader('Content-Length', '5');

	Assert::same(['0'], FileResponseAdjuster::adjust($response, Utils::streamFor(''), 'empty.txt')->getHeader('Content-Length'));
	Assert::false(FileResponseAdjuster::adjust($response, new PumpStream(static fn (): bool => false), 'unknown.txt')->hasHeader('Content-Length'));
});
