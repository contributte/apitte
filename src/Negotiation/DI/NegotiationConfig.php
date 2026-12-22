<?php declare(strict_types = 1);

namespace Apitte\Negotiation\DI;

final class NegotiationConfig
{

	public function __construct(
		public readonly bool $unification = false,
	)
	{
	}

}
