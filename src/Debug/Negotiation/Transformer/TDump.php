<?php declare(strict_types = 1);

namespace Apitte\Debug\Negotiation\Transformer;

use Tracy\Debugger;
use Tracy\Dumper;
use Tracy\Helpers;

/**
 * Dump with own depth and length, without changing global Debugger::$maxDepth and Debugger::$maxLength
 */
trait TDump
{

	protected function dump(mixed $var): string
	{
		$options = [
			Dumper::DEPTH => $this->maxDepth,
			Dumper::TRUNCATE => $this->maxLength,
			Dumper::ITEMS => Debugger::$maxItems,
			Dumper::KEYS_TO_HIDE => Debugger::$keysToHide,
		];

		return Helpers::isCli()
			? Dumper::toText($var, $options)
			: Helpers::capture(static fn () => Dumper::dump($var, $options));
	}

}
