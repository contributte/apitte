<?php declare(strict_types = 1);

namespace Tests\Fixtures\ResponseEntity;

class RecursiveChildEntity
{

	public RecursiveEntity $owner;

	public string $name;

}
