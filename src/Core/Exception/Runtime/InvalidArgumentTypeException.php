<?php declare(strict_types = 1);

namespace Apitte\Core\Exception\Runtime;

use Apitte\Core\Exception\RuntimeException;

class InvalidArgumentTypeException extends RuntimeException
{

	public const string TYPE_INTEGER = 'int';
	public const string TYPE_FLOAT = 'float';
	public const string TYPE_BOOLEAN = 'bool';
	public const string TYPE_DATETIME = 'datetime';
	public const string TYPE_ENUM = 'enum';

	public function __construct(
		private readonly string $type,
		private readonly ?string $description = null,
	)
	{
		parent::__construct();
	}

	public function getType(): string
	{
		return $this->type;
	}

	public function getDescription(): ?string
	{
		return $this->description;
	}

}
