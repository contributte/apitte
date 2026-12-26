<?php declare(strict_types = 1);

namespace Apitte\Core\Annotation\Controller;

use Attribute;
use InvalidArgumentException;

#[Attribute(Attribute::TARGET_METHOD)]
class Method
{

	/** @var string[] */
	private readonly array $methods;

	/**
	 * @param string[]|string $methods
	 */
	public function __construct(array|string $methods)
	{
		if ($methods === [] || $methods === '') {
			throw new InvalidArgumentException('Empty #[Method] given');
		}

		// Wrap single given method into array
		if (!is_array($methods)) {
			$methods = [$methods];
		}

		$this->methods = $methods;
	}

	/**
	 * @return string[]
	 */
	public function getMethods(): array
	{
		return $this->methods;
	}

}
