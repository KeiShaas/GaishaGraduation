(function () {
  const summaryEl = document.getElementById('summary-datetime');
  const slotInput = document.getElementById('selected-slot-id');
  const locationTypeInput = document.getElementById('location-type-input');
  const extAlert = document.getElementById('external-location-alert');

  let selectedDateLabel = summaryEl ? summaryEl.getAttribute('data-default-date') || '' : '';
  let selectedTimeLabel = summaryEl ? summaryEl.getAttribute('data-default-time') || '' : '';

  function updateSummary() {
    if (!summaryEl) return;
    if (selectedTimeLabel) {
      summaryEl.textContent = selectedDateLabel + ' • ' + selectedTimeLabel;
    } else {
      summaryEl.textContent = selectedDateLabel + ' • Pilih jam tersedia';
    }
  }

  function bindSlotClicks(container) {
    container.querySelectorAll('.slot-pill:not([disabled])').forEach(function (btn) {
      btn.addEventListener('click', function () {
        container.querySelectorAll('.slot-pill:not([disabled])').forEach(function (other) {
          other.setAttribute('aria-checked', 'false');
          other.className = 'slot-pill flex flex-col items-start justify-center min-h-[60px] px-3.5 py-2.5 rounded-sm border border-light-outline bg-light-surface hover:border-light-outline-strong text-light-on-surface transition-colors duration-state-change';
        });
        btn.setAttribute('aria-checked', 'true');
        btn.className = 'slot-pill flex flex-col items-start justify-center min-h-[60px] px-3.5 py-2.5 rounded-sm border-2 border-light-outline-strong bg-light-secondary text-light-on-secondary transition-colors duration-state-change';
        if (slotInput) slotInput.value = btn.getAttribute('data-slot-id') || '';
        selectedTimeLabel = btn.getAttribute('data-time') || '';
        updateSummary();
      });
    });
  }

  document.querySelectorAll('.slot-grid-for-date').forEach(bindSlotClicks);

  document.querySelectorAll('.date-cell').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.date-cell').forEach(function (other) {
        other.setAttribute('aria-checked', 'false');
        other.className = 'date-cell flex flex-col items-center justify-center min-h-[64px] p-2 rounded-sm border border-light-outline bg-light-surface hover:border-light-outline-strong transition-colors duration-state-change';
        const first = other.querySelector('span:first-child');
        if (first) first.className = 'font-label text-label-sm text-light-on-surface-variant';
      });

      btn.setAttribute('aria-checked', 'true');
      btn.className = 'date-cell flex flex-col items-center justify-center min-h-[64px] p-2 rounded-sm border-2 border-light-outline-strong bg-light-secondary text-light-on-secondary transition-colors duration-state-change';
      const first = btn.querySelector('span:first-child');
      if (first) first.className = 'font-label text-label-sm opacity-80';

      const targetDate = btn.getAttribute('data-date-iso');
      selectedDateLabel = btn.getAttribute('data-date') || '';

      document.querySelectorAll('.slot-grid-for-date').forEach(function (grid) {
        if (grid.getAttribute('data-date-iso') === targetDate) {
          grid.classList.remove('hidden');
          const firstAvail = grid.querySelector('.slot-pill:not([disabled])');
          if (firstAvail) {
            firstAvail.click();
          } else {
            if (slotInput) slotInput.value = '';
            selectedTimeLabel = '';
            updateSummary();
          }
        } else {
          grid.classList.add('hidden');
        }
      });
    });
  });

  document.querySelectorAll('.area-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.area-btn').forEach(function (other) {
        other.setAttribute('aria-checked', 'false');
        other.className = 'area-btn min-h-[48px] px-3 py-2 rounded-sm border border-light-outline bg-light-surface hover:border-light-outline-strong text-light-on-surface transition-colors duration-state-change';
      });
      btn.setAttribute('aria-checked', 'true');
      btn.className = 'area-btn min-h-[48px] px-3 py-2 rounded-sm border-2 border-light-outline-strong bg-light-secondary text-light-on-secondary transition-colors duration-state-change';

      const area = btn.getAttribute('data-area') || 'internal';
      if (locationTypeInput) locationTypeInput.value = area;
      if (extAlert) {
        if (area === 'external') {
          extAlert.classList.remove('hidden');
        } else {
          extAlert.classList.add('hidden');
        }
      }
    });
  });
})();
