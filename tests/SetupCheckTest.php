<?php

declare(strict_types=1);
/**
 * @copyright Copyright (c) 2026 Fabrice Meyer <meyer.fabrice@gmx.fr>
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

namespace OCA\DocumentServer\Tests;

use OCA\DocumentServer\SetupCheck;
use PHPUnit\Framework\Attributes\DataProvider;
use Test\TestCase;

class SetupCheckTest extends TestCase {
	/**
	 * Each case is what ldd wrote to stdout and to stderr, and the hint.
	 */
	public static function lddResults(): array {
		$healthy = "\tlibm.so.6 => /lib64/libm.so.6 (0x1)\n\t/lib64/ld-linux-x86-64.so.2 (0x2)\n";
		$glibc = static fn (string $version, string $library = 'libm.so.6'): string
			=> "./x2t: /lib64/$library: version `GLIBC_$version' not found (required by /app/bin/a.so)\n";

		return [
			'nothing wrong' => [$healthy, '', ''],
			// AlmaLinux 9 with the 0.4.1 release, #414
			'glibc too old, on stdout' => [$glibc('2.35') . $healthy, '', 'glibc version 2.35 or higher is required'],
			'glibc too old, on stderr' => ['', $glibc('2.35'), 'glibc version 2.35 or higher is required'],
			'highest of several versions' => [
				$glibc('2.9') . $glibc('2.34') . $glibc('2.17') . $healthy,
				'',
				'glibc version 2.34 or higher is required',
			],
			'old glibc reported by ld-linux' => [
				$glibc('2.35', 'ld-linux-x86-64.so.2'),
				'',
				'glibc version 2.35 or higher is required',
			],
			'glibc tag without a number' => [
				'',
				"./x2t: /lib64/ld-linux-x86-64.so.2: version `GLIBC_PRIVATE' not found (required by /app/bin/a.so)",
				'a newer glibc is required',
			],
			'musl' => [
				'',
				'Error loading shared library ld-linux-x86-64.so.2: No such file or directory (needed by x2t)',
				'using a musl libc based distribution is not supported',
			],
			// libstdc++ is versioned too, but it is not glibc
			'old libstdc++' => [
				"./x2t: /lib64/libstdc++.so.6: version `GLIBCXX_3.4.30' not found (required by /app/bin/a.so)\n" . $healthy,
				'',
				'one or more dependencies are missing or outdated',
			],
			'missing library' => [
				"\tlibfoo.so.1 => not found\n" . $healthy,
				'',
				'one or more dependencies are missing or outdated',
			],
		];
	}

	#[DataProvider('lddResults')]
	public function testHintForLoaderError(string $output, string $error, string $hint): void {
		$this->assertSame($hint, SetupCheck::hintForLoaderError($output, $error));
	}
}
