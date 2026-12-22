<?php declare(strict_types = 1);

namespace Apitte\Core\DI\Config;

use Apitte\Core\Mapping\Validator\NullValidator;
use Nette\DI\Definitions\Statement;

final class RequestMappingConfig
{

	/**
	 * @param string|array{string|Statement, string}|Statement $validator Class, factory or [service, method]
	 */
	public function __construct(
		public readonly string|array|Statement $validator = NullValidator::class,
	)
	{
	}

}
