<?php declare(strict_types = 1);

namespace Apitte\Core\Exception;

use Throwable;

abstract class ApiException extends RuntimeException
{

	use ExceptionExtra;

	public function __construct(string $message = '', int $code = 400, ?Throwable $previous = null, mixed $context = null)
	{
		parent::__construct($message, $code, $previous);

		$this->context = $context;
	}

	/**
	 * Status code of error response, code of exception if it is an error status code (4xx or 5xx), 500 otherwise
	 */
	public function getStatusCode(): int
	{
		$code = $this->getCode();

		return $code >= 400 && $code <= 599 ? $code : 500;
	}

}
