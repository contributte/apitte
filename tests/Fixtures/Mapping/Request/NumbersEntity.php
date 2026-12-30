<?php declare(strict_types = 1);

namespace Tests\Fixtures\Mapping\Request;

use Apitte\Core\Mapping\Request\BasicEntity;

class NumbersEntity extends BasicEntity
{

	public int $int;

	public ?int $nullableInt;

	public float $float;

	public int|float $union;

	public mixed $mixed;

}
