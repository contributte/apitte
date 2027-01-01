<?php declare(strict_types = 1);

namespace Tests\Fixtures\Mapping\Request;

use Apitte\Core\Mapping\Request\BasicEntity;
use Tests\Fixtures\ResponseEntity\IntBackedEnum;
use Tests\Fixtures\ResponseEntity\PureEnum;
use Tests\Fixtures\ResponseEntity\StringBackedEnum;

class EnumsEntity extends BasicEntity
{

	public StringBackedEnum $string;

	public ?StringBackedEnum $nullable;

	public IntBackedEnum $int;

	public PureEnum $pure;

	public StringBackedEnum|string $union;

}
