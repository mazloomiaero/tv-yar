(function () {
  function ready(fn) {
    if (document.readyState !== 'loading') {
      fn();
    } else {
      document.addEventListener('DOMContentLoaded', fn);
    }
  }

  ready(function () {
    var root = document.querySelector('[data-tv-yar-intake]');
    var form = document.querySelector('[data-tv-yar-intake-form]');
    if (!root || !form || typeof tvYarIntake === 'undefined') {
      return;
    }

    var message = root.querySelector('[data-tv-yar-intake-message]');
    var submit = form.querySelector('.tv-yar-intake__submit');
    var successText = root.querySelector('[data-tv-yar-intake-success-text]');

    form.addEventListener('submit', function (event) {
      event.preventDefault();

      if (!message || !submit || root.classList.contains('is-submitted')) {
        return;
      }

      message.hidden = true;
      message.className = 'tv-yar-intake__message';
      submit.disabled = true;
      submit.dataset.originalLabel = submit.textContent || '';
      submit.textContent = 'در حال ثبت...';

      var payload = {
        full_name: (form.querySelector('[name="full_name"]') || {}).value || '',
        mobile: (form.querySelector('[name="mobile"]') || {}).value || '',
        brand: (form.querySelector('[name="brand"]') || {}).value || '',
        problem: (form.querySelector('[name="problem"]') || {}).value || '',
        address: (form.querySelector('[name="address"]') || {}).value || ''
      };

      fetch(tvYarIntake.endpoint, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-WP-Nonce': tvYarIntake.nonce
        },
        body: JSON.stringify(payload)
      })
        .then(function (response) {
          return response.json().then(function (data) {
            return { ok: response.ok && data && data.ok, data: data || {} };
          });
        })
        .then(function (result) {
          if (result.ok) {
            if (successText) {
              successText.textContent = result.data.message || 'درخواست با موفقیت ثبت شد.';
            }
            root.classList.add('is-submitted');
            form.reset();
            return;
          }

          message.hidden = false;
          message.textContent = result.data.message || 'خطا در ثبت.';
          message.classList.add('is-error');
          submit.disabled = false;
          submit.textContent = submit.dataset.originalLabel || 'ثبت درخواست';
        })
        .catch(function () {
          message.hidden = false;
          message.textContent = 'ارتباط با سرور برقرار نشد.';
          message.classList.add('is-error');
          submit.disabled = false;
          submit.textContent = submit.dataset.originalLabel || 'ثبت درخواست';
        });
    });
  });
})();
