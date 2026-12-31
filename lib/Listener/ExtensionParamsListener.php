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
namespace OCA\DocumentServer\Listener;

use OCA\DocumentServer\JSSettingsHelper;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\Events\BeforeTemplateRenderedEvent;
use OCP\AppFramework\Services\IInitialState;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;
use OCP\Util;

/**
 * Hand every page the `extensionParams` global that api.js reads.
 *
 * Nextcloud 35 no longer emits the hook JSSettingsHelper::extend() hangs on,
 * and without the global the editor loads from the short web-apps/ route and
 * asks for sdkjs where nothing serves it (#412).
 *
 * @template-implements IEventListener<BeforeTemplateRenderedEvent>
 */
class ExtensionParamsListener implements IEventListener {
	private $settings;
	private $initialState;
	private $appManager;

	public function __construct(JSSettingsHelper $settings, IInitialState $initialState, IAppManager $appManager) {
		$this->settings = $settings;
		$this->initialState = $initialState;
		$this->appManager = $appManager;
	}

	public function handle(Event $event): void {
		if (!$event instanceof BeforeTemplateRenderedEvent) {
			return;
		}

		// the DocumentServerUrl outlives a disabled connector, and another
		// integration's api.js reads the same global
		if (!$this->appManager->isEnabledForUser('onlyoffice')) {
			return;
		}

		$url = $this->settings->getExtensionUrl();
		if ($url === null) {
			return;
		}

		$this->initialState->provideInitialState('extensionUrl', $url);
		Util::addScript('documentserver_community', 'extension-params');
	}
}
