<?php

declare(strict_types=1);
/**
 * @copyright Copyright (c) 2020 Robin Appelman <robin@icewind.nl>
 *
 * @license GNU AGPL version 3 or any later version
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 *
 */

namespace OCA\DocumentServer;

use OCA\DocumentServer\Document\ConverterBinary;

class SetupCheck {
	private $converterBinary;

	public function __construct(ConverterBinary $converterBinary) {
		$this->converterBinary = $converterBinary;
	}

	public function check(): bool {
		return $this->converterBinary->test();
	}

	public function getHint(): string {
		$x2t = ConverterBinary::BINARY_DIRECTORY . '/x2t';
		if (!is_callable('proc_open')) {
			return "'proc_open' needs to be enabled";
		} elseif (!is_callable('proc_close')) {
			return "'proc_close' needs to be enabled";
		} elseif (!file_exists($x2t)) {
			return "x2t binary missing, please try removing and re-installing the app";
		} elseif (PHP_INT_SIZE === 4) {
			return "32 bit setups are not supported";
		} elseif (PHP_OS_FAMILY !== "Linux") {
			return "only linux based servers are supported";
		}

		@chmod($x2t, 0755);
		if (!is_executable(ConverterBinary::BINARY_DIRECTORY . '/x2t')) {
			return "can't execute x2t binary, ensure php can execute binaries in the app folder";
		}
		$result = $this->ldd();
		if ($result === null) {
			return "could not check the dependencies of the x2t binary, `ldd` is not available";
		}
		[$output, $error] = $result;
		return self::hintForLoaderError($output, $error);
	}

	/**
	 * Turn what `ldd` complained about into something an admin can act on.
	 *
	 * Both streams are needed: glibc's `ldd` folds the loader's own complaints
	 * into its standard output, others use standard error. Of the output only
	 * the "not found" lines count, because a healthy listing names ld-linux
	 * too.
	 *
	 * The glibc version is read from the loader's message rather than written
	 * down here: what the converter needs moves with every document server
	 * release (#414).
	 */
	public static function hintForLoaderError(string $output, string $error): string {
		$missing = preg_grep('/not found/', explode("\n", $output));
		$error = trim($error . "\n" . implode("\n", $missing));

		// checked first: the library it is missing from can be ld-linux itself,
		// which must not be taken for a musl system
		if (preg_match_all('/version `GLIBC_([0-9.]+)\' not found/', $error, $matches)) {
			$versions = $matches[1];
			usort($versions, 'version_compare');
			return 'glibc version ' . end($versions) . ' or higher is required';
		} elseif (strpos($error, 'version `GLIBC_') !== false) {
			// GLIBC_PRIVATE and the like: still glibc, with no number to quote
			return "a newer glibc is required";
		} elseif (strpos($error, 'ld-linux') !== false) {
			return "using a musl libc based distribution is not supported";
		} elseif ($error) {
			return "one or more dependencies are missing or outdated";
		}

		return '';
	}

	/**
	 * @return array{0: string, 1: string}|null what `ldd` wrote to stdout and
	 *                                          stderr, null if it could not run
	 */
	private function ldd(): ?array {
		$descriptorSpec = [
			0 => ["pipe", "r"],// stdin
			1 => ["pipe", "w"],// stdout
			2 => ["pipe", "w"] // stderr
		];

		$pipes = [];
		// the environment x2t itself is run with, so that a bundled library is
		// not reported as missing. And the handle has to be kept: PHP closes the
		// pipes as soon as the process resource is freed
		$process = proc_open('ldd x2t', $descriptorSpec, $pipes, ConverterBinary::BINARY_DIRECTORY, ["LD_LIBRARY_PATH" => "."]);
		if ($process === false) {
			return null;
		}

		@fclose($pipes[0]);
		$output = @stream_get_contents($pipes[1]);
		$error = @stream_get_contents($pipes[2]);
		// 127 is the shell saying there is no such command
		if (proc_close($process) === 127) {
			return null;
		}

		return [(string)$output, (string)$error];
	}
}
