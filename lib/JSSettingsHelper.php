<?php

declare(strict_types=1);
/**
 * @copyright Copyright (c) 2019 Robin Appelman <robin@icewind.nl>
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

use OCP\IConfig;

class JSSettingsHelper {
	private $config;

	public function __construct(IConfig $config) {
		$this->config = $config;
	}

	/**
	 * Where api.js has to load the editor from, or null when the connector
	 * does not point at this app.
	 *
	 * Not the directory api.js itself was loaded from: the editor page reaches
	 * sdkjs and opens its co-editing channel with paths relative to where it
	 * is, and those only resolve under the full 3rdparty prefix.
	 */
	public function getExtensionUrl(): ?string {
		$documentServerUrl = $this->config->getAppValue('onlyoffice', 'DocumentServerUrl');
		if (!strpos($documentServerUrl, 'apps/documentserver_community')) {
			return null;
		}
		$base = rtrim($documentServerUrl, '/');
		// some admins pointed the connector at the full prefix to get around
		// #412; it must not be added a second time
		$prefix = '/3rdparty/onlyoffice/documentserver';
		if (substr($base, -strlen($prefix)) !== $prefix) {
			$base .= $prefix;
		}
		return $base . '/web-apps/';
	}

	/**
	 * The `\OCP\Config` `js` hook, which Nextcloud 34 and older emit while
	 * writing oc.js. See Listener\ExtensionParamsListener for Nextcloud 35.
	 */
	public function extend(array $settings) {
		$url = $this->getExtensionUrl();
		if ($url !== null) {
			$settings['array']['extensionParams'] = json_encode([
				'url' => $url
			]);
		}
	}
}
