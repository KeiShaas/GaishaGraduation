(function () {
  const timerEl = document.getElementById('soft-lock-timer');
  let secondsLeft = timerEl ? parseInt(timerEl.getAttribute('data-seconds-left') || '0', 10) : 0;

  if (timerEl && secondsLeft > 0) {
    setInterval(function () {
      if (secondsLeft <= 0) {
        timerEl.textContent = '00:00';
        return;
      }
      secondsLeft -= 1;
      const m = String(Math.floor(secondsLeft / 60)).padStart(2, '0');
      const s = String(secondsLeft % 60).padStart(2, '0');
      timerEl.textContent = m + ':' + s;
    }, 1000);
  }

  const exactAmountEl = document.getElementById('exact-amount');
  const copyAmountBtn = document.getElementById('copy-amount-btn');
  const copyAmountLabel = document.getElementById('copy-amount-label');
  let currentAmount = exactAmountEl ? parseInt(exactAmountEl.getAttribute('data-amount') || '0', 10) : 0;

  function formatRupiah(amount) {
    return 'Rp ' + Number(amount).toLocaleString('id-ID');
  }

  const schemeSection = document.getElementById('scheme-selector');
  const schemeEndpoint = schemeSection ? schemeSection.getAttribute('data-endpoint') : '';
  const bookingCode = schemeSection ? schemeSection.getAttribute('data-booking-code') : '';
  const csrfToken = schemeSection ? schemeSection.getAttribute('data-csrf') : '';

  document.querySelectorAll('.scheme-card').forEach(function (card) {
    card.addEventListener('click', async function () {
      if (card.disabled) return;
      document.querySelectorAll('.scheme-card').forEach(function (other) {
        other.setAttribute('aria-checked', 'false');
        other.className = 'scheme-card w-full text-left bg-light-surface border border-light-outline hover:border-light-outline-strong rounded-md p-gutter-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong transition-colors duration-state-change';
      });
      card.setAttribute('aria-checked', 'true');
      card.className = 'scheme-card w-full text-left bg-light-surface border-2 border-light-outline-strong rounded-md p-gutter-lg focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-light-outline-strong transition-colors duration-state-change';

      const scheme = card.getAttribute('data-scheme');
      currentAmount = parseInt(card.getAttribute('data-amount') || '0', 10);
      const formatted = formatRupiah(currentAmount);
      if (exactAmountEl) exactAmountEl.textContent = formatted;
      if (copyAmountBtn) copyAmountBtn.setAttribute('aria-label', 'Salin nominal transfer ' + formatted);

      if (schemeEndpoint && bookingCode) {
        try {
          await fetch(schemeEndpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ booking_code: bookingCode, scheme: scheme, csrf_token: csrfToken })
          });
        } catch (e) {}
      }
    });
  });

  if (copyAmountBtn) {
    copyAmountBtn.addEventListener('click', function () {
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(String(currentAmount)).catch(function () {});
      }
      if (copyAmountLabel) copyAmountLabel.textContent = 'Tersalin';
      setTimeout(function () {
        if (copyAmountLabel) copyAmountLabel.textContent = 'Salin Nominal Persis';
      }, 2000);
    });
  }

  const copyRekBtn = document.getElementById('copy-rekening-btn');
  if (copyRekBtn) {
    copyRekBtn.addEventListener('click', function () {
      const rekRaw = copyRekBtn.getAttribute('data-rekening') || '108944218890';
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(rekRaw).catch(function () {});
      }
      const label = copyRekBtn.querySelector('span');
      if (label) {
        label.textContent = 'Tersalin';
        setTimeout(function () {
          label.textContent = 'Salin';
        }, 2000);
      }
    });
  }

  const toggleFallbackBtn = document.getElementById('toggle-fallback-btn');
  const fallbackPanel = document.getElementById('fallback-panel');
  const fallbackChevron = document.getElementById('fallback-chevron');
  if (toggleFallbackBtn && fallbackPanel) {
    toggleFallbackBtn.addEventListener('click', function () {
      const isExpanded = toggleFallbackBtn.getAttribute('aria-expanded') === 'true';
      toggleFallbackBtn.setAttribute('aria-expanded', String(!isExpanded));
      fallbackPanel.classList.toggle('hidden');
      if (fallbackChevron) {
        fallbackChevron.textContent = isExpanded ? 'expand_more' : 'expand_less';
      }
    });
  }

  // Polling status pembayaran setiap 5 detik jika masih PENDING
  const pollBox = document.getElementById('live-polling-box');
  const pollUrl = pollBox ? pollBox.getAttribute('data-poll-url') : '';
  const initialStatus = pollBox ? pollBox.getAttribute('data-status') : '';
  if (pollUrl && initialStatus === 'PENDING') {
    const pollInterval = setInterval(async function () {
      try {
        const res = await fetch(pollUrl);
        if (!res.ok) return;
        const json = await res.json();
        if (json.payment_status && json.payment_status !== 'PENDING') {
          clearInterval(pollInterval);
          window.location.reload();
        }
      } catch (e) {}
    }, 5000);
  }
})();
