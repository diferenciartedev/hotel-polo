/**
 * Hotel El Polo Feedback — interacción de la encuesta.
 *
 * Los controles se enlazan de forma genérica según las clases del marcado
 * generado por el servidor a partir de las preguntas configurables.
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var forms = document.querySelectorAll('.elpolo-survey-form');
		Array.prototype.forEach.call(forms, initForm);
	});

	function initForm(form) {
		var card = form.closest('.elpolo-card');

		initFaces(form);
		initPills(form);
		initSingleChips(form);
		initMultiChips(form);

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			submitForm(form, card);
		});
	}

	/**
	 * Caritas de satisfacción (selección única).
	 */
	function initFaces(form) {
		var groups = form.querySelectorAll('.elpolo-faces');
		Array.prototype.forEach.call(groups, function (group) {
			var faces = group.querySelectorAll('.elpolo-face');
			var hidden = group.querySelector('input[type="hidden"]');
			var question = group.closest('.elpolo-question');

			Array.prototype.forEach.call(faces, function (face) {
				face.addEventListener('click', function () {
					Array.prototype.forEach.call(faces, function (f) {
						f.classList.remove('is-selected');
						f.setAttribute('aria-checked', 'false');
					});
					face.classList.add('is-selected');
					face.setAttribute('aria-checked', 'true');
					if (hidden) {
						hidden.value = face.getAttribute('data-value');
					}
					clearError(question);
				});
			});
		});
	}

	/**
	 * Aspectos con pills (selección única por aspecto).
	 */
	function initPills(form) {
		var groups = form.querySelectorAll('.elpolo-aspect__options');
		Array.prototype.forEach.call(groups, function (group) {
			var pills = group.querySelectorAll('.elpolo-pill');
			var hidden = group.querySelector('input[type="hidden"]');
			var question = group.closest('.elpolo-question');

			Array.prototype.forEach.call(pills, function (pill) {
				pill.addEventListener('click', function () {
					Array.prototype.forEach.call(pills, function (p) {
						p.classList.remove('is-selected');
					});
					pill.classList.add('is-selected');
					if (hidden) {
						hidden.value = pill.getAttribute('data-value');
					}
					clearError(question);
				});
			});
		});
	}

	/**
	 * Chips de selección única.
	 */
	function initSingleChips(form) {
		var groups = form.querySelectorAll('.elpolo-chips--single');
		Array.prototype.forEach.call(groups, function (group) {
			var chips = group.querySelectorAll('.elpolo-chip');
			var hidden = group.querySelector('input[type="hidden"]');
			var question = group.closest('.elpolo-question');

			Array.prototype.forEach.call(chips, function (chip) {
				chip.addEventListener('click', function () {
					Array.prototype.forEach.call(chips, function (c) {
						c.classList.remove('is-selected');
					});
					chip.classList.add('is-selected');
					if (hidden) {
						hidden.value = chip.getAttribute('data-value');
					}
					clearError(question);
				});
			});
		});
	}

	/**
	 * Chips de selección múltiple.
	 */
	function initMultiChips(form) {
		var groups = form.querySelectorAll('.elpolo-chips--multi');
		Array.prototype.forEach.call(groups, function (group) {
			var chips = group.querySelectorAll('.elpolo-chip');
			var holder = group.querySelector('.elpolo-multi-hidden');
			var name = group.getAttribute('data-name');
			var question = group.closest('.elpolo-question');

			Array.prototype.forEach.call(chips, function (chip) {
				chip.addEventListener('click', function () {
					chip.classList.toggle('is-selected');
					rebuildMulti(chips, holder, name);
					clearError(question);
				});
			});
		});
	}

	function rebuildMulti(chips, holder, name) {
		if (!holder) {
			return;
		}
		holder.innerHTML = '';
		Array.prototype.forEach.call(chips, function (chip) {
			if (chip.classList.contains('is-selected')) {
				var input = document.createElement('input');
				input.type = 'hidden';
				input.name = name;
				input.value = chip.getAttribute('data-value');
				holder.appendChild(input);
			}
		});
	}

	function clearError(question) {
		if (!question) {
			return;
		}
		var err = question.querySelector('.elpolo-error');
		if (err) {
			err.classList.remove('is-visible');
		}
	}

	/**
	 * Comprueba que las preguntas obligatorias tengan respuesta.
	 *
	 * @return {HTMLElement|null} La primera pregunta inválida, o null.
	 */
	function validateRequired(form) {
		var required = form.querySelectorAll('.elpolo-question[data-required="1"]');
		var firstInvalid = null;

		Array.prototype.forEach.call(required, function (question) {
			var type = question.getAttribute('data-type');
			var answered = false;

			if (type === 'multi') {
				answered = question.querySelectorAll('.elpolo-multi-hidden input').length > 0;
			} else if (type === 'rating_group') {
				var hiddens = question.querySelectorAll('.elpolo-aspect__options input[type="hidden"]');
				answered = Array.prototype.some.call(hiddens, function (h) {
					return h.value !== '';
				});
			} else if (type === 'textarea' || type === 'text') {
				var field = question.querySelector('textarea, input[type="text"]');
				answered = field && field.value.trim() !== '';
			} else {
				var hidden = question.querySelector('input[type="hidden"]');
				answered = hidden && hidden.value !== '';
			}

			if (!answered) {
				var err = question.querySelector('.elpolo-error');
				if (err) {
					err.classList.add('is-visible');
				}
				if (!firstInvalid) {
					firstInvalid = question;
				}
			}
		});

		return firstInvalid;
	}

	function submitForm(form, card) {
		var formError = form.querySelector('.elpolo-form-error');
		var submitBtn = form.querySelector('.elpolo-submit');

		if (formError) {
			formError.textContent = '';
		}

		var invalid = validateRequired(form);
		if (invalid) {
			invalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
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
			reviewsEl.hidden = !data.positive;
		}
		if (formView) {
			formView.hidden = true;
		}
		if (thanksView) {
			thanksView.hidden = false;
		}

		card.scrollIntoView({ behavior: 'smooth', block: 'start' });
	}
})();
