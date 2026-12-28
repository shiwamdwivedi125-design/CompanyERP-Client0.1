/* LedgerCore ERP — Interactive UI Helpers */
(function () {
  // Mobile Sidebar Toggle
  const sidebar = document.getElementById('erpSidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const toggleBtn = document.getElementById('mobileSidebarBtn');
  if (toggleBtn && sidebar && backdrop) {
    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('open');
      backdrop.classList.toggle('open');
    });
    backdrop.addEventListener('click', () => {
      sidebar.classList.remove('open');
      backdrop.classList.remove('open');
    });
  }

  // Dropdown Menus
  document.querySelectorAll('[data-dropdown-toggle]').forEach(btn => {
    btn.addEventListener('click', e => {
      e.stopPropagation();
      const target = document.getElementById(btn.dataset.dropdownToggle);
      document.querySelectorAll('.dropdown-menu.open').forEach(m => {
        if (m !== target) m.classList.remove('open');
      });
      if (target) target.classList.toggle('open');
    });
  });
  document.addEventListener('click', () => {
    document.querySelectorAll('.dropdown-menu.open, .search-dropdown.open').forEach(m => m.classList.remove('open'));
  });

  // Global AJAX Search
  const gSearch = document.getElementById('globalSearchInput');
  const gBox = document.getElementById('globalSearchResults');
  let searchTimer = null;
  if (gSearch && gBox) {
    gSearch.addEventListener('input', () => {
      clearTimeout(searchTimer);
      const q = gSearch.value.trim();
      if (q.length < 2) { gBox.classList.remove('open'); return; }
      searchTimer = setTimeout(async () => {
        try {
          const res = await fetch('/search?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
          const json = await res.json();
          if (!json.results || json.results.length === 0) {
            gBox.innerHTML = '<div class="search-item text-muted">No matching records found.</div>';
          } else {
            gBox.innerHTML = json.results.map(it =>
              `<a class="search-item" href="${it.url}"><div><strong>${escapeHtml(it.title)}</strong><div style="font-size:11.5px;color:#64748b">${escapeHtml(it.meta)}</div></div><span class="badge badge-info">${escapeHtml(it.type)}</span></a>`
            ).join('');
          }
          gBox.classList.add('open');
        } catch (err) {
          gBox.classList.remove('open');
        }
      }, 220);
    });
  }

  // Confirmation Dialogs
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('submit', e => {
      if (!window.confirm(el.dataset.confirm)) e.preventDefault();
    });
    if (el.tagName === 'A' || el.tagName === 'BUTTON') {
      el.addEventListener('click', e => {
        if (!window.confirm(el.dataset.confirm)) e.preventDefault();
      });
    }
  });

  // Invoice / Quotation / Purchase Live Preview Calculator (Backend always recalculates authoritatively!)
  const lineTable = document.getElementById('lineItemsTable');
  if (lineTable) {
    const tbody = lineTable.querySelector('tbody');
    const addBtn = document.getElementById('addLineRowBtn');
    const discInput = document.getElementById('docDiscountInput');
    const interToggle = document.getElementById('isInterstateCheck');

    function recalcPreview() {
      let sub = 0, lineDisc = 0, tax = 0;
      tbody.querySelectorAll('tr').forEach(tr => {
        const qty = parseFloat(tr.querySelector('.li-qty')?.value || 0);
        const price = parseFloat(tr.querySelector('.li-price')?.value || 0);
        const disc = parseFloat(tr.querySelector('.li-disc')?.value || 0);
        const taxSel = tr.querySelector('.li-tax');
        const rate = parseFloat(taxSel?.selectedOptions[0]?.dataset.rate || 0);
        const gross = qty * price;
        const net = Math.max(0, gross - disc);
        const lTax = net * (rate / 100);
        sub += gross; lineDisc += disc; tax += lTax;
        const out = tr.querySelector('.li-total');
        if (out) out.textContent = (net + lTax).toFixed(2);
      });
      const hdrDisc = parseFloat(discInput?.value || 0);
      const totalDisc = lineDisc + hdrDisc;
      const taxable = Math.max(0, sub - totalDisc);
      const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v.toFixed(2); };
      set('prevSubtotal', sub);
      set('prevDiscount', totalDisc);
      set('prevTaxable', taxable);
      set('prevTax', tax);
      set('prevGrand', taxable + tax);
      if (interToggle && interToggle.checked) {
        set('prevCgst', 0); set('prevSgst', 0); set('prevIgst', tax);
      } else {
        const half = Math.round((tax / 2) * 100) / 100;
        set('prevCgst', half); set('prevSgst', tax - half); set('prevIgst', 0);
      }
    }

    tbody.addEventListener('input', recalcPreview);
    tbody.addEventListener('change', e => {
      if (e.target.classList.contains('li-product')) {
        const opt = e.target.selectedOptions[0];
        const tr = e.target.closest('tr');
        if (opt && opt.value) {
          tr.querySelector('.li-desc').value = opt.dataset.name || '';
          tr.querySelector('.li-hsn').value = opt.dataset.hsn || '';
          tr.querySelector('.li-price').value = opt.dataset.price || 0;
          if (opt.dataset.tax) tr.querySelector('.li-tax').value = opt.dataset.tax;
        }
      }
      recalcPreview();
    });
    tbody.addEventListener('click', e => {
      if (e.target.closest('.li-remove') && tbody.querySelectorAll('tr').length > 1) {
        e.target.closest('tr').remove();
        recalcPreview();
      }
    });
    if (addBtn) {
      addBtn.addEventListener('click', () => {
        const clone = tbody.querySelector('tr').cloneNode(true);
        clone.querySelectorAll('input').forEach(inp => {
          if (inp.classList.contains('li-qty')) inp.value = '1';
          else if (inp.classList.contains('li-price') || inp.classList.contains('li-disc')) inp.value = '0';
          else inp.value = '';
        });
        clone.querySelectorAll('select').forEach(s => s.selectedIndex = 0);
        const tot = clone.querySelector('.li-total');
        if (tot) tot.textContent = '0.00';
        tbody.appendChild(clone);
        recalcPreview();
      });
    }
    if (discInput) discInput.addEventListener('input', recalcPreview);
    if (interToggle) interToggle.addEventListener('change', recalcPreview);
    recalcPreview();
  }

  // Manual Journal Entry Live Balance Check
  const jeTable = document.getElementById('journalLinesTable');
  if (jeTable) {
    const tbody = jeTable.querySelector('tbody');
    const recalcJe = () => {
      let dr = 0, cr = 0;
      tbody.querySelectorAll('.je-dr').forEach(i => dr += parseFloat(i.value || 0));
      tbody.querySelectorAll('.je-cr').forEach(i => cr += parseFloat(i.value || 0));
      const dEl = document.getElementById('jeTotalDr');
      const cEl = document.getElementById('jeTotalCr');
      const sEl = document.getElementById('jeBalStatus');
      if (dEl) dEl.textContent = dr.toFixed(2);
      if (cEl) cEl.textContent = cr.toFixed(2);
      if (sEl) {
        const ok = Math.abs(dr - cr) < 0.005 && dr > 0;
        sEl.className = 'badge ' + (ok ? 'badge-success' : 'badge-danger');
        sEl.textContent = ok ? 'BALANCED' : 'DIFF: ' + Math.abs(dr - cr).toFixed(2);
      }
    };
    tbody.addEventListener('input', recalcJe);
    const addJe = document.getElementById('addJeLineBtn');
    if (addJe) {
      addJe.addEventListener('click', () => {
        const clone = tbody.querySelector('tr').cloneNode(true);
        clone.querySelectorAll('input').forEach(i => i.value = i.type === 'number' ? '0.00' : '');
        clone.querySelector('select').selectedIndex = 0;
        tbody.appendChild(clone);
      });
    }
    recalcJe();
  }

  // Auto-dismiss alerts after 6 seconds
  document.querySelectorAll('.alert-dismiss').forEach(btn => {
    btn.addEventListener('click', () => btn.closest('.alert').remove());
  });

  // Loading indicator on form submissions
  document.querySelectorAll('form').forEach(form => {
    form.addEventListener('submit', e => {
      if (e.defaultPrevented) return;
      const btn = form.querySelector('button[type="submit"]:not([data-no-loading])');
      if (btn && !btn.disabled) {
        btn.dataset.origText = btn.textContent;
        setTimeout(() => {
          btn.disabled = true;
          btn.style.opacity = '0.72';
          btn.textContent = 'Processing...';
        }, 10);
      }
    });
  });

  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
  }
})();
