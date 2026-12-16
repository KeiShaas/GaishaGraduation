(function () {
  const pkgPriceInput = document.getElementById('selected-package-price');
  let basePrice = pkgPriceInput ? parseInt(pkgPriceInput.value, 10) : 850000;

  const totalDisplay = document.getElementById('total-price-display');
  const dpDisplay = document.getElementById('dp-price-display');
  const toggles = document.querySelectorAll('.addon-toggle');

  function formatRupiah(amount) {
    return 'Rp ' + Number(amount).toLocaleString('id-ID');
  }

  function updatePrices() {
    let total = basePrice;
    toggles.forEach(function (checkbox) {
      if (checkbox.checked) {
        total += parseInt(checkbox.getAttribute('data-price'), 10);
      }
    });
    if (totalDisplay) totalDisplay.textContent = formatRupiah(total);
    if (dpDisplay) dpDisplay.textContent = formatRupiah(Math.round(total * 0.5));
  }

  toggles.forEach(function (checkbox) {
    checkbox.addEventListener('change', updatePrices);
  });

  const chatForm = document.getElementById('chat-form');
  const chatInput = document.getElementById('chat-input');
  const chatStream = document.getElementById('chat-stream');
  const consultEndpoint = chatForm ? chatForm.getAttribute('data-endpoint') : '';
  const csrfToken = chatForm ? chatForm.getAttribute('data-csrf') : '';

  function appendBubble(sender, text) {
    if (!chatStream) return;
    const wrapper = document.createElement('div');
    if (sender === 'user') {
      wrapper.className = 'flex flex-col items-end gap-gutter-xs self-end max-w-[85%]';
      wrapper.innerHTML =
        '<span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">Anda</span>' +
        '<div class="bg-light-secondary text-light-on-secondary rounded-md p-gutter-lg">' +
        '<p data-design-text-token="body-md" class="font-body text-body-md text-pretty"></p></div>';
    } else {
      wrapper.className = 'flex flex-col gap-gutter-xs max-w-[90%]';
      wrapper.innerHTML =
        '<span data-design-text-token="label-sm" class="font-label text-label-sm text-light-on-surface-variant">Asisten Paket Gaisha</span>' +
        '<div class="bg-light-surface-variant border border-light-outline rounded-md p-gutter-lg">' +
        '<p data-design-text-token="body-md" class="font-body text-body-md text-light-on-surface text-pretty"></p></div>';
    }
    wrapper.querySelector('p').textContent = text;
    chatStream.appendChild(wrapper);
    wrapper.scrollIntoView({ behavior: 'smooth', block: 'end' });
  }

  function applyRecommendedPackage(pkg) {
    if (!pkg) return;
    const idInput = document.getElementById('selected-package-id');
    const nameEl = document.getElementById('pkg-name');
    const specEl = document.getElementById('pkg-spec');
    const photoCrewEl = document.getElementById('pkg-photographers');
    const videoCrewEl = document.getElementById('pkg-videographers');

    if (idInput) idInput.value = pkg.id;
    if (pkgPriceInput) pkgPriceInput.value = pkg.base_price;
    basePrice = parseInt(pkg.base_price, 10);

    if (nameEl) nameEl.textContent = pkg.name;
    if (specEl) specEl.textContent = pkg.summary_spec;
    if (photoCrewEl) photoCrewEl.textContent = pkg.photographers_count + ' Fotografer';
    if (videoCrewEl) {
      videoCrewEl.textContent =
        parseInt(pkg.videographers_count, 10) > 0
          ? pkg.videographers_count + ' Videografer'
          : 'Tanpa Videografer';
    }
    updatePrices();
  }

  async function sendConsultation(text) {
    appendBubble('user', text);
    if (!consultEndpoint) return;

    try {
      const res = await fetch(consultEndpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ message: text, csrf_token: csrfToken })
      });
      const json = await res.json();
      if (json.reply) {
        appendBubble('ai', json.reply);
      }
      if (json.package) {
        applyRecommendedPackage(json.package);
      }
    } catch (err) {
      appendBubble('ai', 'Maaf, terjadi gangguan koneksi ke asisten. Silakan pilih paket di kartu rekomendasi.');
    }
  }

  if (chatForm) {
    chatForm.addEventListener('submit', function (e) {
      e.preventDefault();
      const val = chatInput.value.trim();
      if (!val) return;
      chatInput.value = '';
      sendConsultation(val);
    });
  }

  document.querySelectorAll('.quick-chip').forEach(function (chip) {
    chip.addEventListener('click', function () {
      const val = chip.textContent.trim();
      if (val) sendConsultation(val);
    });
  });
})();
