<?php declare(strict_types = 1);

namespace Apitte\Core\Adjuster;

use Apitte\Core\Http\ApiResponse;
use Psr\Http\Message\StreamInterface;

class FileResponseAdjuster
{

	public static function adjust(
		ApiResponse $response,
		StreamInterface $stream,
		string $filename,
		string $contentType = 'application/octet-stream',
		bool $forceDownload = true
	): ApiResponse
	{
		$response = $response
			->withHeader('Content-Type', $contentType)
			->withHeader('Content-Description', 'File Transfer')
			->withHeader('Content-Transfer-Encoding', 'binary')
			->withHeader(
				'Content-Disposition',
				($forceDownload ? 'attachment' : 'inline')
				. '; filename="' . self::createFallbackFilename($filename) . '"'
				. '; filename*=utf-8\'\'' . rawurlencode($filename)
			)
			->withHeader('Expires', '0')
			->withHeader('Cache-Control', 'must-revalidate, post-check=0, pre-check=0')
			->withHeader('Pragma', 'public')
			->withBody($stream);

		// Size of some streams (e.g. generated content) is unknown, an empty Content-Length header is invalid
		$size = $stream->getSize();

		return $size !== null
			? $response->withHeader('Content-Length', (string) $size)
			: $response->withoutHeader('Content-Length');
	}

	/**
	 * Quoted filename for clients which do not support filename* (RFC 6266),
	 * quotes, backslashes, control and non-ASCII characters are replaced
	 */
	private static function createFallbackFilename(string $filename): string
	{
		return (string) preg_replace('~[^\x20-\x7E]|["\\\\]~', '_', $filename);
	}

}
