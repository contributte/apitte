<?php declare(strict_types = 1);

namespace Tests\Fixtures\Controllers;

use Attribute;
use LogicException;

#[Attribute]
final class UnusableAttribute
{

	public function __construct()
	{
		throw new LogicException('Unrelated attribute must not be created');
	}

}
