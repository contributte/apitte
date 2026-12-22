<?php declare(strict_types = 1);

namespace Apitte\Debug\DI;

final class DebugOptionsConfig
{

	public function __construct(
		public readonly bool $panel = false,
		public readonly bool $negotiation = true,
	)
	{
	}

}
