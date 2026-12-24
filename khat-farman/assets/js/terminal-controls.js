(function () {
	'use strict';
	wp.customize.bind('ready', function () {
		document.addEventListener('click', function (event) {
			if (event.target.id !== 'kf-terminal-reset') {
				return;
			}
			Object.keys(kfTerminalDefaults).forEach(function (id) {
				wp.customize(id).set(kfTerminalDefaults[id]);
			});
		});
	});
})();
