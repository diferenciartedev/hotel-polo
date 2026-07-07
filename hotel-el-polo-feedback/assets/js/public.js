/**
 * Hotel El Polo Feedback — interacción de la encuesta.
 *
 * Maneja la selección de caritas, pills, chips y el envío AJAX del formulario.
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var forms = document.querySelectorAll('.elpolo-survey-form');
		Array.prototype.forEach.call(forms, initForm);
	});

	/**
	 * Inicializa un formulario de encuesta.
	 *
	 * @param {HTMLFormElement} form
	 */
	function initForm(form) {
		var card = form.closest('.elpolo-card');

		initFaces(form);
		initAspects(form);
		initChips(form);
		initSingleChips(form);

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			submitForm(form, card);
		});
	}

	/**
	 * Caritas de satisfacción (selección única, obligatoria).
	 */
	function initFaces(form) {
		var faces = form.querySelectorAll('.elpolo-face');
		var hidden = form.querySelector('input[name="satisfaction_score"]');
		var error = form.querySelector('[data-error="satisfaction_score"]');

		Array.prototype.forEach.call(faces, function (face) {
			face.addEventListener('click', function () {
				Array.prototype.forEach.call(faces, function (f) {
					f.classList.remove('is-selected');
					f.setAttribute('aria-checked', 'false');
				});
				face.classList.add('is-selected');
				face.setAttribute('aria-checked', 'true');
				hidden.value = face.getAttribute('data-score');
				if (error) {
					error.classList.remove('is-visible');
				}
			});
		});
	}

	/**
	 * Aspectos con pills (selección única por aspecto).
	 */
	function initAspects(form) {
		var aspects = form.querySelectorAll('.elpolo-aspect');

		Array.prototype.forEach.call(aspects, function (aspect) {
			var pills = aspect.querySelectorAll('.elpolo-pill');
			var hidden = aspect.querySelector('input[type="hidden"]');

			Array.prototype.forEach.call(pills, function (pill) {
				pill.addEventListener('click', function () {
					Array.prototype.forEach.call(pills, function (p) {
						p.classList.remove('is-selected');
					});
					pill.classList.add('is-selected');
					hidden.value = pill.getAttribute('data-value');
				});
			});
		});
	}

	/**
	 * Chips de selección múltiple ("lo que más disfrutó").
	 */
	function initChips(form) {
		var container = form.querySelector('.elpolo-chips[data-field="enjoyed_options"]');
		if (!container) {
			return;
		}
		var hiddenWrap = form.querySelector('.elpolo-enjoyed-hidden');
		var chips = container.querySelectorAll('.elpolo-chip');

		Array.prototype.forEach.call(chips, function (chip) {
			chip.addEventListener('click', function () {
				chip.classList.toggle('is-selected');
				rebuildEnjoyed(chips, hiddenWrap);
			});
		});
	}

	/**
	 * Reconstruye los inputs ocultos de selección múltiple.
	 */
	function rebuildEnjoyed(chips, hiddenWrap) {
		hiddenWrap.innerHTML = '';
		Array.prototype.forEach.call(chips, function (chip) {
			if (chip.classList.contains('is-selected')) {
				var input = document.createElement('input');
				input.type = 'hidden';
				input.name = 'enjoyed_options[]';
				input.value = chip.getAttribute('data-value');
				hiddenWrap.appendChild(input);
			}
		});
	}

	/**
	 * Chips de selección única (¿volverías?).
	 */
	function initSingleChips(form) {
		var container = form.querySelector('.elpolo-chips--single[data-field="return_intention"]');
		if (!container) {
			return;
		}
		var chips = container.querySelectorAll('.elpolo-chip');
		var hidden = container.querySelector('input[type="hidden"]');

		Array.prototype.forEach.call(chips, function (chip) {
			chip.addEventListener('click', function () {
				Array.prototype.forEach.call(chips, function (c) {
					c.classList.remove('is-selected');
				});
				chip.classList.add('is-selected');
				hidden.value = chip.getAttribute('data-value');
			});
		});
	}

	/**
	 * Envía el formulario vía AJAX.
	 */
	function submitForm(form, card) {
		var scoreField = form.querySelector('input[name="satisfaction_score"]');
		var formError = form.querySelector('.elpolo-form-error');
		var submitBtn = form.querySelector('.elpolo-submit');

		if (formError) {
			formError.textContent = '';
		}

		// Validación cliente: la satisfacción principal es obligatoria.
		if (!scoreField.value) {
			var error = form.querySelector('[data-error="satisfaction_score"]');
			if (error) {
				error.classList.add('is-visible');
				error.scrollIntoView({ behavior: 'smooth', block: 'center' });
			}
			return;
		}

		if (typeof window.ElpoloFeedback === 'undefined') {
			return;
		}

		submitBtn.classList.add('is-loading');
		submitBtn.disabled = true;

		var data = new FormData(form);

		fetch(window.ElpoloFeedback.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: data
		})
			.then(function (response) {
				return response.json().then(function (json) {
					return { ok: response.ok, json: json };
				});
			})
			.then(function (result) {
				submitBtn.classList.remove('is-loading');
				submitBtn.disabled = false;

				if (result.json && result.json.success) {
					showThanks(card, result.json.data);
				} else {
					var msg =
						result.json && result.json.data && result.json.data.message
							? result.json.data.message
							: 'Ocurrió un error. Por favor inténtalo nuevamente.';
					if (formError) {
						formError.textContent = msg;
					}
				}
			})
			.catch(function () {
				submitBtn.classList.remove('is-loading');
				submitBtn.disabled = false;
				if (formError) {
					formError.textContent = 'No pudimos enviar tu respuesta. Verifica tu conexión e inténtalo de nuevo.';
				}
			});
	}

	/**
	 * Muestra la vista de agradecimiento y, si corresponde, las tarjetas de reseña.
	 */
	function showThanks(card, data) {
		var formView = card.querySelector('.elpolo-form-view');
		var thanksView = card.querySelector('.elpolo-thanks-view');
		var titleEl = card.querySelector('.elpolo-thanks__title');
		var textEl = card.querySelector('.elpolo-thanks__text');
		var reviewsEl = card.querySelector('.elpolo-thanks__reviews');

		if (titleEl) {
			titleEl.textContent = data.title || '¡Gracias!';
		}
		if (textEl) {
			textEl.textContent = data.message || '';
		}

		if (reviewsEl) {
			if (data.positive) {
				reviewsEl.hidden = false;
			} else {
				reviewsEl.hidden = true;
			}
		}

		if (formView) {
			formView.hidden = true;
		}
		if (thanksView) {
			thanksView.hidden = false;
		}

		// Llevar la vista al inicio de la tarjeta.
		card.scrollIntoView({ behavior: 'smooth', block: 'start' });
	}
})();
