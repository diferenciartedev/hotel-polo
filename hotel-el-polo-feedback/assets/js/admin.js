/**
 * Hotel El Polo Feedback — administración.
 *
 * Constructores repetibles para preguntas y plataformas de reseña,
 * más el selector de medios de WordPress para logos.
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		initQuestions();
		initPlatforms();
		initMediaPickers();
	});

	/* -------------------------------------------------------------------
	 * Preguntas
	 * ----------------------------------------------------------------- */
	function initQuestions() {
		var list = document.getElementById('elpolo-questions-list');
		var addBtn = document.getElementById('elpolo-add-question');
		var template = document.getElementById('elpolo-question-template');
		var form = document.querySelector('.elpolo-questions-form');
		if (!list || !addBtn || !template) {
			return;
		}

		// Estado inicial de cada fila.
		Array.prototype.forEach.call(list.querySelectorAll('.elpolo-q-row'), toggleQuestionFields);

		addBtn.addEventListener('click', function () {
			var html = template.innerHTML.replace(/%INDEX%/g, 'new-' + Date.now());
			var wrap = document.createElement('div');
			wrap.innerHTML = html.trim();
			var row = wrap.firstChild;
			list.appendChild(row);
			toggleQuestionFields(row);
			row.scrollIntoView({ behavior: 'smooth', block: 'center' });
		});

		list.addEventListener('click', function (e) {
			var row = e.target.closest('.elpolo-q-row');
			if (!row) {
				return;
			}
			if (e.target.classList.contains('elpolo-q-remove')) {
				row.parentNode.removeChild(row);
			} else if (e.target.classList.contains('elpolo-q-up')) {
				var prev = row.previousElementSibling;
				if (prev) {
					list.insertBefore(row, prev);
				}
			} else if (e.target.classList.contains('elpolo-q-down')) {
				var next = row.nextElementSibling;
				if (next) {
					list.insertBefore(next, row);
				}
			}
		});

		list.addEventListener('change', function (e) {
			if (e.target.classList.contains('elpolo-q-type')) {
				var row = e.target.closest('.elpolo-q-row');
				row.setAttribute('data-type', e.target.value);
				toggleQuestionFields(row);
			}
		});

		if (form) {
			form.addEventListener('submit', function () {
				reindex(list, '.elpolo-q-row');
			});
		}
	}

	function toggleQuestionFields(row) {
		var type = row.getAttribute('data-type');
		show(row, '.elpolo-needs-choices', type === 'single' || type === 'multi');
		show(row, '.elpolo-needs-matrix', type === 'rating_group');
		show(row, '.elpolo-needs-placeholder', type === 'text' || type === 'textarea');
		show(row, '.elpolo-needs-faces', type === 'faces');
	}

	/* -------------------------------------------------------------------
	 * Plataformas de reseña
	 * ----------------------------------------------------------------- */
	function initPlatforms() {
		var list = document.getElementById('elpolo-platforms-list');
		var addBtn = document.getElementById('elpolo-add-platform');
		var template = document.getElementById('elpolo-platform-template');
		var form = document.querySelector('.elpolo-reviews-form');
		if (!list || !addBtn || !template) {
			return;
		}

		Array.prototype.forEach.call(list.querySelectorAll('.elpolo-p-row'), togglePlatformCustom);

		addBtn.addEventListener('click', function () {
			var html = template.innerHTML.replace(/%INDEX%/g, 'new-' + Date.now());
			var wrap = document.createElement('div');
			wrap.innerHTML = html.trim();
			var row = wrap.firstChild;
			list.appendChild(row);
			togglePlatformCustom(row);
			row.scrollIntoView({ behavior: 'smooth', block: 'center' });
		});

		list.addEventListener('click', function (e) {
			if (e.target.classList.contains('elpolo-p-remove')) {
				var row = e.target.closest('.elpolo-p-row');
				if (row) {
					row.parentNode.removeChild(row);
				}
			}
		});

		list.addEventListener('change', function (e) {
			if (e.target.classList.contains('elpolo-p-icon')) {
				togglePlatformCustom(e.target.closest('.elpolo-p-row'));
			}
		});

		if (form) {
			form.addEventListener('submit', function () {
				reindexNested(list, '.elpolo-p-row');
			});
		}
	}

	function togglePlatformCustom(row) {
		if (!row) {
			return;
		}
		var select = row.querySelector('.elpolo-p-icon');
		var custom = row.querySelector('.elpolo-p-custom');
		if (select && custom) {
			custom.style.display = select.value === 'custom' ? '' : 'none';
		}
	}

	/* -------------------------------------------------------------------
	 * Utilidades
	 * ----------------------------------------------------------------- */

	function show(row, selector, visible) {
		var els = row.querySelectorAll(selector);
		Array.prototype.forEach.call(els, function (el) {
			el.style.display = visible ? '' : 'none';
		});
	}

	/**
	 * Reindexa nombres tipo option[<i>][field] según el orden del DOM.
	 */
	function reindex(list, rowSelector) {
		var rows = list.querySelectorAll(rowSelector);
		Array.prototype.forEach.call(rows, function (row, i) {
			renameInputs(row, function (name) {
				return name.replace(/\[[^\]]*\]/, '[' + i + ']');
			});
		});
	}

	/**
	 * Reindexa nombres tipo option[platforms][<i>][field] (segundo corchete).
	 */
	function reindexNested(list, rowSelector) {
		var rows = list.querySelectorAll(rowSelector);
		Array.prototype.forEach.call(rows, function (row, i) {
			renameInputs(row, function (name) {
				var count = 0;
				return name.replace(/\[[^\]]*\]/g, function (match) {
					count++;
					// El segundo grupo es el índice de la plataforma.
					return count === 2 ? '[' + i + ']' : match;
				});
			});
		});
	}

	function renameInputs(row, transform) {
		var inputs = row.querySelectorAll('input[name], select[name], textarea[name]');
		Array.prototype.forEach.call(inputs, function (input) {
			input.name = transform(input.name);
		});
	}

	/* -------------------------------------------------------------------
	 * Selector de medios (logos)
	 * ----------------------------------------------------------------- */
	function initMediaPickers() {
		if (typeof window.wp === 'undefined' || !window.wp.media) {
			return;
		}

		document.addEventListener('click', function (e) {
			if (!e.target.classList.contains('elpolo-media-btn')) {
				return;
			}
			e.preventDefault();

			var field = e.target.closest('td, .elpolo-q-field, label').querySelector('.elpolo-media-field');
			if (!field) {
				field = e.target.previousElementSibling;
			}

			var frame = window.wp.media({
				title: 'Selecciona una imagen',
				button: { text: 'Usar esta imagen' },
				multiple: false
			});

			frame.on('select', function () {
				var attachment = frame.state().get('selection').first().toJSON();
				if (field) {
					field.value = attachment.url;
				}
			});

			frame.open();
		});
	}
})();
