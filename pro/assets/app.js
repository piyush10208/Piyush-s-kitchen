function newRequestId() {
  if (globalThis.crypto && typeof globalThis.crypto.randomUUID === 'function') {
    return globalThis.crypto.randomUUID();
  }
  return 'req_' + Math.random().toString(16).slice(2) + Date.now().toString(16);
}

async function postForm(form, kind) {
  const toast = form.querySelector('[data-toast]');
  const show = (ok, msg) => {
    if (!toast) return;
    toast.classList.remove('ok', 'err');
    toast.classList.add(ok ? 'ok' : 'err');
    toast.textContent = msg;
    toast.style.display = 'block';
  };

  const fd = new FormData(form);
  fd.set('kind', kind);
  const btn = form.querySelector('button[type="submit"]');
  if (btn) {
    if (btn.dataset.loading === '1') return; // prevent double submit
    btn.dataset.loading = '1';
    btn.disabled = true;
  }

  try {
    const res = await fetch('/api/submit', {
      method: 'POST',
      body: fd,
      headers: { 'X-Request-Id': newRequestId() }
    });
    const data = await res.json().catch(() => null);
    if (!res.ok || !data || data.ok !== true) {
      show(false, (data && data.error) ? data.error : 'Something went wrong. Please try again.');
      return;
    }
    // If an order form, keep cart logic to clear separately.
    if (kind !== 'order') form.reset();
    show(true, 'Saved. We’ll get back to you shortly.');
  } catch (e) {
    show(false, 'Network error. Please try again.');
  } finally {
    if (btn) {
      btn.dataset.loading = '0';
      btn.disabled = false;
    }
  }
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('form[data-kind]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const kind = form.getAttribute('data-kind');
      if (kind === 'order') {
        // Order submission is handled by cart logic below.
        return;
      }
      postForm(form, kind);
    });
  });

  // Simple cart for menu ordering
  const CART_KEY = 'dingo_cart_v1';
  const getCart = () => {
    try { return JSON.parse(localStorage.getItem(CART_KEY) || '[]'); } catch { return []; }
  };
  const setCart = (items) => localStorage.setItem(CART_KEY, JSON.stringify(items));
  const fmt = (n) => '₹' + Number(n || 0).toFixed(0);

  function renderCart() {
    const items = getCart();
    const list = document.querySelector('[data-cart-items]');
    const totalEl = document.querySelector('[data-cart-total]');
    const emptyEl = document.querySelector('[data-cart-empty]');
    if (!list || !totalEl || !emptyEl) return;

    if (items.length === 0) {
      list.innerHTML = '';
      emptyEl.style.display = 'block';
      totalEl.textContent = fmt(0);
      return;
    }

    emptyEl.style.display = 'none';
    let total = 0;
    list.innerHTML = items.map((it, idx) => {
      const line = (it.price * it.qty);
      total += line;
      return `
        <div class="menuItem" style="align-items:center;">
          <div>
            <strong>${it.name}</strong>
            <small>${fmt(it.price)} × ${it.qty}</small>
          </div>
          <div style="display:flex; gap:8px; align-items:center;">
            <div class="price">${fmt(line)}</div>
            <button class="btn" type="button" data-cart-minus="${idx}" style="height:34px;padding:0 10px;">−</button>
            <button class="btn" type="button" data-cart-plus="${idx}" style="height:34px;padding:0 10px;">+</button>
            <button class="btn ghost" type="button" data-cart-remove="${idx}" style="height:34px;padding:0 10px;">×</button>
          </div>
        </div>
      `;
    }).join('');
    totalEl.textContent = fmt(total);
  }

  document.body.addEventListener('click', (e) => {
    const add = e.target.closest('[data-add-item]');
    if (add) {
      const name = add.getAttribute('data-name');
      const price = Number(add.getAttribute('data-price') || '0');
      const items = getCart();
      const idx = items.findIndex(x => x.name === name);
      if (idx >= 0) items[idx].qty += 1;
      else items.push({ name, price, qty: 1 });
      setCart(items);
      renderCart();
      return;
    }
    const m = e.target.closest('[data-cart-minus]');
    const p = e.target.closest('[data-cart-plus]');
    const r = e.target.closest('[data-cart-remove]');
    if (m || p || r) {
      const items = getCart();
      const idx = Number((m || p || r).getAttribute(m ? 'data-cart-minus' : p ? 'data-cart-plus' : 'data-cart-remove'));
      if (Number.isNaN(idx) || !items[idx]) return;
      if (m) items[idx].qty = Math.max(1, items[idx].qty - 1);
      if (p) items[idx].qty += 1;
      if (r) items.splice(idx, 1);
      setCart(items);
      renderCart();
      return;
    }
    const clear = e.target.closest('[data-cart-clear]');
    if (clear) {
      setCart([]);
      renderCart();
    }
  });

  const orderForm = document.querySelector('form[data-kind="order"]');
  if (orderForm) {
    orderForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const items = getCart();
      const fd = new FormData(orderForm);
      fd.set('kind', 'order');
      fd.set('items_json', JSON.stringify(items));
      // Store cart JSON in DB (server saves items_json into message field)
      const toast = orderForm.querySelector('[data-toast]');
      const show = (ok, msg) => {
        if (!toast) return;
        toast.classList.remove('ok', 'err');
        toast.classList.add(ok ? 'ok' : 'err');
        toast.textContent = msg;
        toast.style.display = 'block';
      };
      const btn = orderForm.querySelector('button[type="submit"]');
      if (btn) { btn.disabled = true; btn.dataset.loading = '1'; }
      try {
        const res = await fetch('/api/submit', { method: 'POST', body: fd, headers: { 'X-Request-Id': newRequestId() } });
        const data = await res.json().catch(() => null);
        if (!res.ok || !data || data.ok !== true) {
          show(false, (data && data.error) ? data.error : 'Order failed. Try again.');
          return;
        }
        setCart([]);
        renderCart();
        orderForm.reset();
        show(true, 'Order saved. We’ll call to confirm.');
      } catch {
        show(false, 'Network error. Please try again.');
      } finally {
        if (btn) { btn.disabled = false; btn.dataset.loading = '0'; }
      }
    });
  }

  renderCart();
});

