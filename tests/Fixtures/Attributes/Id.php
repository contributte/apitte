<?php declare(strict_types = 1);

namespace Tests\Fixtures\Attributes;

use Attribute;
use LogicException;

/**
 * Attribute of another library with the same short name as attribute of Apitte (e.g. Doctrine ORM)
 */
#[Attribute]
final class Id
{

	public function __construct()
	{
		throw new LogicException('Unrelated attribute must not be created');
	}

}
