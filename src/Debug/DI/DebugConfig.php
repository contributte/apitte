<?php declare(strict_types = 1);

namespace Apitte\Debug\DI;

final class DebugConfig
{

	public function __construct(
		public readonly DebugOptionsConfig $debug = new DebugOptionsConfig(),
	)
	{
	}

}
