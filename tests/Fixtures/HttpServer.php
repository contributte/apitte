<?php declare(strict_types = 1);

namespace Tests\Fixtures;

use RuntimeException;

/**
 * Runs a script in the PHP built-in web server, because headers cannot be tested in CLI (PHP changes status code when some of them are sent)
 */
final class HttpServer
{

	/**
	 * @param array<string, string|int> $query
	 * @return list<string> Status line and headers of the response
	 */
	public static function fetchHeaders(string $script, array $query = []): array
	{
		// Port 0 lets the system choose a free port, the server writes it to stderr
		$process = proc_open(
			[PHP_BINARY, '-d', 'xdebug.mode=off', '-S', '127.0.0.1:0', $script],
			[1 => ['file', '/dev/null', 'w'], 2 => ['pipe', 'w']],
			$pipes
		);

		if ($process === false) {
			throw new RuntimeException('Cannot start PHP built-in web server');
		}

		try {
			$output = '';

			do {
				$line = fgets($pipes[2]);
				$output .= (string) $line;

				if ($line === false) {
					throw new RuntimeException('PHP built-in web server has not started: ' . $output);
				}
			} while (preg_match('#\((http://127\.0\.0\.1:\d+)\) started#', $line, $matches) !== 1);

			$context = stream_context_create(['http' => ['ignore_errors' => true, 'follow_location' => 0, 'timeout' => 10]]);
			$response = fopen($matches[1] . '/?' . http_build_query($query), 'r', false, $context);

			if ($response === false) {
				throw new RuntimeException('Request to PHP built-in web server failed');
			}

			/** @var list<string> $headers */
			$headers = stream_get_meta_data($response)['wrapper_data'] ?? [];
			fclose($response);

			return $headers;
		} finally {
			proc_terminate($process);
			fclose($pipes[2]);
			proc_close($process);
		}
	}

}
