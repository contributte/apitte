<?php declare(strict_types = 1);

namespace Apitte\Middlewares\DI;

final class MiddlewaresConfig
{

	public function __construct(
		public readonly bool $tracy = true,
		public readonly bool $autobasepath = true,
	)
	{
	}

}
