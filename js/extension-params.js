/**
 * Tell api.js where to load the editor from, on a Nextcloud that does not do it
 * through oc.js; see lib/Listener/ExtensionParamsListener.php.
 *
 * api.js reads the global when an editor is created, which is after the page's
 * scripts have run. A value that is already there is left alone.
 */
(function () {
	'use strict';

	var state = document.getElementById('initial-state-documentserver_community-extensionUrl');
	if (window.extensionParams || !state) {
		return;
	}

	window.extensionParams = { url: JSON.parse(atob(state.value)) };
})();
