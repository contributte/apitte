<?php declare(strict_types = 1);

namespace Apitte\OpenApi\SchemaDefinition\Entity\Constraint;

/**
 * Converts PCRE patterns of Symfony validator constraints to ECMA-262 patterns used by JSON Schema
 *
 * Only a safe subset of PCRE is converted: literals, character classes, \d, \w, \s, \b (without the u modifier,
 * which makes them Unicode-aware in PCRE), Unicode categories (with the u modifier), quantifiers, alternatives,
 * groups, lookarounds and anchors. Returns null for anything else, e.g. modifiers changing which values match,
 * POSIX classes, backreferences or PCRE-only escapes.
 */
class PatternConverter
{

	/**
	 * Unicode general categories supported by both PCRE and ECMA-262
	 */
	private const array GENERAL_CATEGORIES = [
		'C',
	'Cc',
	'Cf',
	'Cn',
	'Co',
	'Cs',
		'L',
	'Ll',
	'Lm',
	'Lo',
	'Lt',
	'Lu',
		'M',
	'Mc',
	'Me',
	'Mn',
		'N',
	'Nd',
	'Nl',
	'No',
		'P',
	'Pc',
	'Pd',
	'Pe',
	'Pf',
	'Pi',
	'Po',
	'Ps',
		'S',
	'Sc',
	'Sk',
	'Sm',
	'So',
		'Z',
	'Zl',
	'Zp',
	'Zs',
	];

	/**
	 * Returns null if the pattern cannot be converted without changing which values match
	 */
	public function convert(string $pattern): ?string
	{
		if ($pattern === '') {
			return null;
		}

		$closing = ['(' => ')', '{' => '}', '[' => ']', '<' => '>'][$pattern[0]] ?? $pattern[0];
		$end = strrpos($pattern, $closing);

		if ($end === false || $end === 0) {
			return null;
		}

		// Modifiers changing which values match (e.g. i, m, s, x or A) cannot be expressed, U and S do not change them
		$modifiers = substr($pattern, $end + 1);

		if (trim($modifiers, 'uDUS') !== '') {
			return null;
		}

		$unicode = str_contains($modifiers, 'u');
		$dollarEndOnly = str_contains($modifiers, 'D');
		$body = substr($pattern, 1, $end - 1);

		// Without the u modifier PCRE matches bytes, so non-ASCII characters would be counted differently
		if (!$unicode && preg_match('#[\x80-\xFF]#', $body) === 1) {
			return null;
		}

		$length = strlen($body);
		$result = '';
		// Whether the previous token can be quantified, and whether it is a quantifier
		$quantifiable = false;
		$afterQuantifier = false;
		// Lookaround groups cannot be quantified in ECMA-262 with the u flag
		$groups = [];

		for ($i = 0; $i < $length; $i++) {
			$char = $body[$i];
			$isQuantifier = false;

			if ($char === '\\') {
				$next = $body[$i + 1] ?? '';
				$escape = $this->convertEscape($body, $i, false, $unicode);

				if ($escape === null) {
					return null;
				}

				[$converted, $i] = $escape;
				$result .= $next === 'Z' ? $this->convertEndAnchor($body, $i, $groups) : $converted;
				$quantifiable = !in_array($next, ['A', 'z', 'Z', 'b', 'B'], true);
			} elseif ($char === '[') {
				$class = $this->convertClass($body, $i, $unicode);

				if ($class === null) {
					return null;
				}

				[$converted, $i] = $class;
				$result .= $converted;
				$quantifiable = true;
			} elseif ($char === '.') {
				// Without the u modifier dot matches a byte, PCRE dot excludes only \n (unlike ECMA-262)
				if (!$unicode) {
					return null;
				}

				$result .= '[^\n]';
				$quantifiable = true;
			} elseif ($char === '$') {
				// Without the D modifier PCRE $ matches before a trailing newline too
				$result .= $dollarEndOnly ? '$' : $this->convertEndAnchor($body, $i, $groups);
				$quantifiable = false;
			} elseif ($char === '^' || $char === '|') {
				$result .= $char;
				$quantifiable = false;
			} elseif ($char === '(') {
				$next = $body[$i + 1] ?? '';

				if ($next === '*') {
					return null;
				}

				if ($next === '?') {
					if (preg_match('#^(?::|=|!|<=|<!|<[A-Za-z_]\w*>)#', substr($body, $i + 2), $match) !== 1) {
						return null;
					}

					$result .= '(?' . $match[0];
					$i += 1 + strlen($match[0]);
					$groups[] = in_array($match[0], ['=', '!', '<=', '<!'], true);
				} else {
					$result .= '(';
					$groups[] = false;
				}

				$quantifiable = false;
			} elseif ($char === ')') {
				if ($groups === []) {
					return null;
				}

				$result .= ')';
				$quantifiable = !array_pop($groups);
			} elseif (in_array($char, ['*', '+', '?'], true)) {
				if ($afterQuantifier && $char === '?') {
					// Lazy quantifier
					$result .= '?';
					$quantifiable = false;
				} elseif ($afterQuantifier || !$quantifiable) {
					// Possessive quantifier or nothing to quantify
					return null;
				} else {
					$result .= $char;
					$isQuantifier = true;
				}
			} elseif ($char === '{') {
				if (preg_match('#^\{\d+(?:,\d*)?\}#', substr($body, $i), $match) === 1) {
					if ($afterQuantifier || !$quantifiable) {
						return null;
					}

					$result .= $match[0];
					$i += strlen($match[0]) - 1;
					$isQuantifier = true;
				} elseif (preg_match('#^\{[\d\s,]*\}#', substr($body, $i)) === 1) {
					// {,n} and quantifiers with spaces (e.g. { 2}) are quantifiers in recent PCRE2 versions only
					return null;
				} else {
					// A literal in PCRE, ECMA-262 requires it escaped
					$result .= '\{';
					$quantifiable = true;
				}
			} elseif ($char === '}' || $char === ']') {
				$result .= '\\' . $char;
				$quantifiable = true;
			} else {
				$result .= $char;
				$quantifiable = true;
			}

			$afterQuantifier = $isQuantifier;

			if ($isQuantifier) {
				$quantifiable = false;
			}
		}

		return $groups === [] ? $result : null;
	}

	/**
	 * PCRE end anchors ($ without the D modifier and \Z) match before a trailing newline too
	 *
	 * The newline may be consumed only at the end of the pattern or of its top-level alternative,
	 * otherwise the following tokens would have to match after it.
	 *
	 * @param list<bool> $groups
	 */
	private function convertEndAnchor(string $body, int $position, array $groups): string
	{
		$next = $body[$position + 1] ?? '';

		return $groups === [] && ($next === '' || $next === '|') ? '\n?$' : '(?=\n?$)';
	}

	/**
	 * ASCII characters are escaped, other characters are written as they are, because \u{} requires the u flag in ECMA-262
	 */
	private function convertCharacter(int $code): ?string
	{
		if ($code <= 0x7F) {
			return sprintf('\x%02X', $code);
		}

		// Surrogates and code points beyond Unicode are invalid in UTF-8
		if (($code >= 0xD800 && $code <= 0xDFFF) || $code > 0x10FFFF) {
			return null;
		}

		return match (true) {
			$code < 0x800 => chr(0xC0 | ($code >> 6)) . chr(0x80 | ($code & 0x3F)),
			$code < 0x10000 => chr(0xE0 | ($code >> 12)) . chr(0x80 | (($code >> 6) & 0x3F)) . chr(0x80 | ($code & 0x3F)),
			default => chr(0xF0 | ($code >> 18)) . chr(0x80 | (($code >> 12) & 0x3F)) . chr(0x80 | (($code >> 6) & 0x3F)) . chr(0x80 | ($code & 0x3F)),
		};
	}

	/**
	 * Converts the escape sequence at the position, null if it cannot be converted
	 *
	 * @return array{string, int}|null The converted escape sequence and the position of its last character
	 */
	private function convertEscape(string $body, int $position, bool $inClass, bool $unicode): ?array
	{
		$i = $position + 1;
		$next = $body[$i] ?? '';

		if ($next === '') {
			return null;
		}

		if (in_array($next, ['t', 'n', 'r', 'f'], true)) {
			return ['\\' . $next, $i];
		}

		// ASCII classes and word boundaries, the u modifier makes them Unicode-aware in PCRE (unlike ECMA-262)
		if (in_array($next, ['d', 'w', 's'], true) || (!$inClass && in_array($next, ['b', 'B'], true))) {
			return $unicode ? null : ['\\' . $next, $i];
		}

		if (!$inClass && in_array($next, ['A', 'z', 'Z'], true)) {
			$anchor = match ($next) {
				'A' => '^',
				'z' => '$',
				// \Z matches before a trailing newline regardless of the D modifier
				default => '\n?$',
			};

			return [$anchor, $i];
		}

		// Hexadecimal characters, bytes above 0x7F differ without the u modifier
		if ($next === 'x') {
			if (preg_match('#^\{([0-9A-Fa-f]+)\}#', substr($body, $i + 1), $match) === 1) {
				$code = hexdec($match[1]);

				if (!$unicode && $code > 0x7F) {
					return null;
				}

				$i += strlen($match[0]);
			} elseif (preg_match('#^[0-9A-Fa-f]{2}#', substr($body, $i + 1), $match) === 1) {
				$code = hexdec($match[0]);

				if (!$unicode && $code > 0x7F) {
					return null;
				}

				$i += 2;
			} else {
				return null;
			}

			$character = $this->convertCharacter((int) $code);

			return $character === null ? null : [$character, $i];
		}

		// Unicode general categories (scripts are named differently in ECMA-262)
		if ($next === 'p' || $next === 'P') {
			if (!$unicode || preg_match('#^(?:\{([A-Z][a-z]?)\}|([A-Z]))#', substr($body, $i + 1), $match) !== 1) {
				return null;
			}

			$category = $match[1] !== '' ? $match[1] : $match[2];

			if (!in_array($category, self::GENERAL_CATEGORIES, true)) {
				return null;
			}

			$i += strlen($match[0]);

			return ['\\' . $next . '{' . $category . '}', $i];
		}

		// Other letters and digits are PCRE-specific (e.g. \h, \R, \K, \Q, \x{}, \g, \k, backreferences and octal escapes)
		if (ctype_alnum($next)) {
			return null;
		}

		// Syntax characters must stay escaped, other characters are literals (ECMA-262 forbids escaping them with the u flag)
		if (str_contains('^$\\.*+?()[]{}|/', $next)) {
			return ['\\' . $next, $i];
		}

		if ($next === '-') {
			return [$inClass ? '\-' : '-', $i];
		}

		return [$next, $i];
	}

	/**
	 * Converts the character class at the position, null if it cannot be converted
	 *
	 * @return array{string, int}|null The converted class and the position of its closing bracket
	 */
	private function convertClass(string $body, int $position, bool $unicode): ?array
	{
		$length = strlen($body);
		$result = '[';
		$i = $position + 1;

		if (($body[$i] ?? '') === '^') {
			// Without the u modifier negated classes match bytes
			if (!$unicode) {
				return null;
			}

			$result .= '^';
			$i++;
		}

		// "]" right after the opening bracket is a literal in PCRE
		if (($body[$i] ?? '') === ']') {
			$result .= '\]';
			$i++;
		}

		for (; $i < $length; $i++) {
			$char = $body[$i];

			if ($char === ']') {
				return [$result . ']', $i];
			}

			if ($char === '\\') {
				$next = $body[$i + 1] ?? '';

				// Ranges with class escapes are literal dashes in PCRE, syntax errors in ECMA-262
				if (in_array($next, ['d', 'w', 's', 'p', 'P'], true) && (str_ends_with($result, '-') || ($body[$i + 2] ?? '') === '-')) {
					return null;
				}

				$escape = $this->convertEscape($body, $i, true, $unicode);

				if ($escape === null) {
					return null;
				}

				[$converted, $i] = $escape;
				$result .= $converted;

				continue;
			}

			if ($char === '[') {
				// POSIX classes and collating elements
				if (in_array($body[$i + 1] ?? '', [':', '.', '='], true)) {
					return null;
				}

				$result .= '\[';

				continue;
			}

			$result .= $char;
		}

		// Unterminated class
		return null;
	}

}
