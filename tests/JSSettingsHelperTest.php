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

use OCA\DocumentServer\JSSettingsHelper;
use OCP\IConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use Test\TestCase;

class JSSettingsHelperTest extends TestCase {
	public static function documentServerUrls(): array {
		$app = 'https://cloud.example.com/index.php/apps/documentserver_community';
		$editor = $app . '/3rdparty/onlyoffice/documentserver/web-apps/';

		return [
			'this app' => [$app . '/', $editor],
			'this app, no trailing slash' => [$app, $editor],
			'already the full prefix' => [$app . '/3rdparty/onlyoffice/documentserver/', $editor],
			'another document server' => ['https://office.example.com/', null],
			'not configured' => ['', null],
		];
	}

	#[DataProvider('documentServerUrls')]
	public function testExtensionUrl(string $configured, ?string $expected): void {
		$config = $this->createMock(IConfig::class);
		$config->method('getAppValue')
			->with('onlyoffice', 'DocumentServerUrl')
			->willReturn($configured);

		$this->assertSame($expected, (new JSSettingsHelper($config))->getExtensionUrl());
	}
}
