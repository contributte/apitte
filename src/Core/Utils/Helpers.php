<?php declare(strict_types = 1);

namespace Apitte\Core\Utils;

use Apitte\Core\Exception\Logical\InvalidArgumentException;

final class Helpers
{

	public static function slashless(string $str): string
	{
		return Regex::replace($str, '#/{2,}#', '/');
	}

	/**
	 * @param array{object,string} $callback
	 */
	public static function callback(array $callback): callable
	{
		if (!is_callable($callback)) {
			throw new InvalidArgumentException('Invalid callback given');
		}

		return $callback;
	}

	/**
	 * Encode error response data to JSON, which cannot fail (e.g. on invalid UTF-8 in exception message or INF/NAN in context)
	 *
	 * Error response must be sent even if the data are not encodable, otherwise the original error would be lost.
	 */
	public static function encodeError(mixed $data): string
	{
		return (string) json_encode(
			$data,
			JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR
		);
	}

}
