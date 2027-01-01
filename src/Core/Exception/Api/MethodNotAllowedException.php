<?php declare(strict_types = 1);

namespace Apitte\Core\Exception\Api;

use Throwable;

/**
 * Used when endpoint exists, but does not support requested HTTP method (405)
 */
class MethodNotAllowedException extends ClientErrorException
{

	/** @var list<string> */
	private array $allowedMethods = [];

	public function __construct(string $message = '', ?Throwable $previous = null, mixed $context = null)
	{
		parent::__construct($message, 405, $previous, $context);
	}

	/**
	 * @param list<string> $allowedMethods
	 */
	public function withAllowedMethods(array $allowedMethods): static
	{
		$this->allowedMethods = $allowedMethods;

		return $this;
	}

	/**
	 * @return list<string>
	 */
	public function getAllowedMethods(): array
	{
		return $this->allowedMethods;
	}

}
