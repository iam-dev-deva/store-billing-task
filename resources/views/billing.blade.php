@extends('layout')
@section('title', 'New Order')
@section('content')
  <style>
    #lines .product-search {
      width: 100%;
      min-width: 170px;
    }

    #product-options {
      position: fixed;
      z-index: 60;
      overflow: auto;
      overscroll-behavior: contain;
      background: white;
      border: 1px solid var(--line);
      border-radius: 6px;
      box-shadow: 0 8px 22px #14253a26;
      padding: 4px;
    }

    #product-options>div {
      padding: 9px 10px;
      border-radius: 4px;
      cursor: pointer;
    }

    #product-options small {
      display: block;
      color: var(--muted);
    }

    #product-options [aria-disabled="true"] {
      opacity: .65;
      cursor: not-allowed;
    }

    #product-options [aria-selected="true"],
    #product-options [aria-disabled="false"]:hover {
      background: #e5efff;
    }
  </style>
  <div id="product-options" role="listbox" aria-label="Products" hidden></div>
  <main>
    <div style="min-width:0">
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <button type="button" id="newOrder">+ New order</button>
        <button type="button" id="refreshStock" style="background:var(--ink)">Refresh stock</button>
      </div>
      <h2>Customer</h2>
      <div class="row2">
        <div><label for="email">Email</label><input id="email" type="email" required placeholder="e.g. thomas@example.com"
            autocomplete="off"></div>
        <div><label for="name">Name</label><input id="name" placeholder="Filled in automatically if the email exists">
        </div>
      </div>

      <div class="muted" role="status" id="lookup"></div>
      <h2>Products</h2>
      <div class="scroll">
        <table class="checkout-lines">
          <thead>
            <tr>
              <th>Product</th>
              <th>Qty</th>
              <th class="num">Price</th>
              <th class="num">Line total</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="lines"></tbody>
        </table>
      </div>
      <div class="actions"><button type="button" id="add">+ Add product</button></div>

      <h2>Payment</h2>
      <div class="actions" style="margin-top:0">
        <div class="panel totals" style="min-width:300px">
          <div><span>Subtotal</span><span id="subtotal">₹0.00</span></div>
          <div><span>Tax</span><span id="tax">₹0.00</span></div>
          <div class="grand"><span>Grand total</span><span id="grand">₹0.00</span></div>
          <label for="tendered" style="margin-top:12px">Amount received (optional)</label>
          <input id="tendered" type="number" min="0" step="0.01" placeholder="₹250">
          <div style="margin-top:8px"><span>Balance to return</span><span id="change">–</span></div>
          <button type="button" id="exact" disabled>Exact amount</button>
          <p class="error" role="status" id="notes"></p>
        </div>
        <div>
          <button type="button" class="go" id="bill">Generate bill</button>
          <div class="muted" style="margin-top:6px">Opens the receipt and queues a simulated email with the PDF attached.
          </div>
        </div>
      </div>
    </div>

    <aside>
      <div class="panel"><strong>Low stock</strong>
        <ul id="low">
          <li>Loading stock…</li>
        </ul>
        <a class="forward" href="{{ route('low-stock') }}">View low stock</a>
      </div>
    </aside>
  </main>
  <dialog id="discard" aria-labelledby="discard-title" aria-describedby="discard-description">
    <form method="dialog">
      <h2 id="discard-title">Discard unfinished order?</h2>
      <p id="discard-description">The customer details, items and payment you entered will be cleared.</p>
      <div class="actions">
        <button value="cancel" autofocus>Keep editing</button>
        <button value="discard" style="background:var(--err)">Discard order</button>
      </div>
    </form>
  </dialog>

  <script>
    const $ = id => document.getElementById(id);
    const rupees = p => '₹' + (p / 100).toFixed(2);
    const DENOMS = [500, 200, 100, 50, 20, 10, 5, 2, 1];
    let products = [];

    // Same half-up integer maths as the server; the server's numbers are the ones that count.
    const taxOf = (sub, pct) => Math.floor((sub * Math.round(pct * 100) + 5000) / 10000);

    function changeText(paise) {
      let r = Math.floor(paise / 100), parts = [];
      for (const d of DENOMS) { const n = Math.floor(r / d); if (n) { parts.push(`${n}×${d}`); r -= n * d; } }
      return parts.join(' + ');
    }

    async function api(path, opts = {}) {
      const res = await fetch('/api' + path, { headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' }, ...opts });
      const body = await res.json().catch(() => null);
      if (!body || res.status >= 500) throw new Error('Server response unavailable.');
      if (!res.ok) throw Object.assign(new Error(body.message || 'Request failed'), { body, status: res.status });
      return body;
    }

    const options = $('product-options');
    let activeSearch = null;
    let highlighted = -1;

    function closeProducts() {
      if (!activeSearch) return;
      activeSearch.setAttribute('aria-expanded', 'false');
      activeSearch.removeAttribute('aria-activedescendant');
      options.hidden = true;
      activeSearch = null;
    }

    function selectProduct(field, product) {
      field.dataset.id = product ? String(product.id) : '';
      field.value = product ? `${product.name} · ${product.code} (${product.stock_on_hand} in stock)` : '';
      field.setCustomValidity('');
    }

    function positionProducts() {
      if (!activeSearch) return;
      const rect = activeSearch.getBoundingClientRect();
      const width = Math.min(Math.max(300, rect.width), innerWidth - 24);
      const above = innerHeight - rect.bottom < 180 && rect.top > innerHeight - rect.bottom;
      Object.assign(options.style, {
        width: width + 'px',
        left: Math.max(12, Math.min(rect.left, innerWidth - width - 12)) + 'px',
        top: above ? 'auto' : rect.bottom + 4 + 'px',
        bottom: above ? innerHeight - rect.top + 4 + 'px' : 'auto',
        maxHeight: Math.max(60, Math.min(260, (above ? rect.top : innerHeight - rect.bottom) - 16)) + 'px'
      });
    }
    window.addEventListener('resize', positionProducts);
    window.addEventListener('scroll', positionProducts, true);

    function highlight(index) {
      highlighted = index;
      const item = options.children[index];
      for (const option of options.children) option.setAttribute('aria-selected', String(option === item));
      if (item) {
        activeSearch.setAttribute('aria-activedescendant', item.id);
        item.scrollIntoView({ block: 'nearest' });
      } else activeSearch.removeAttribute('aria-activedescendant');
    }

    function showProducts(field) {
      activeSearch = field;
      const query = field.dataset.id ? '' : field.value.trim().toLowerCase();
      const matches = products.filter(p => (p.name + ' ' + p.code).toLowerCase().includes(query));
      options.replaceChildren();
      matches.forEach((product, index) => {
        const item = document.createElement('div');
        item.id = 'product-option-' + index;
        item.setAttribute('role', 'option');
        item.setAttribute('aria-disabled', String(!product.stock_on_hand));
        const details = document.createElement('small');
        details.textContent = `${product.code} · ₹${product.price} · ${product.stock_on_hand || 'None'} in stock`;
        item.append(product.name, details);
        item.onmousedown = event => event.preventDefault();
        item.onclick = () => {
          if (!product.stock_on_hand) return;
          selectProduct(field, product);
          closeProducts();
          recalc();
          field.closest('tr')._refs.qty.focus();
        };
        options.append(item);
      });
      if (!matches.length) options.textContent = 'No matching products';
      options.hidden = false;
      field.setAttribute('aria-expanded', 'true');
      positionProducts();
      options.scrollTop = 0;
      highlight(query ? matches.findIndex(p => p.stock_on_hand) : -1);
    }

    function productSearch() {
      const field = Object.assign(document.createElement('input'), {
        type: 'search', className: 'product-search', placeholder: 'Search name or code', autocomplete: 'off', required: true
      });
      field.setAttribute('role', 'combobox');
      field.setAttribute('aria-label', 'Product');
      field.setAttribute('aria-controls', options.id);
      field.setAttribute('aria-autocomplete', 'list');
      field.setAttribute('aria-expanded', 'false');
      field.onfocus = field.onclick = () => {
        if (field.dataset.id) field.select();
        showProducts(field);
      };
      field.onblur = () => { if (activeSearch === field) closeProducts(); };
      field.oninput = () => {
        field.dataset.id = '';
        field.setCustomValidity(field.value ? 'Choose a product from the list.' : '');
        showProducts(field);
      };
      field.onkeydown = event => {
        if (event.key === 'Escape') { event.preventDefault(); closeProducts(); return; }
        if (event.key === 'Enter' && activeSearch === field && highlighted >= 0) {
          event.preventDefault();
          options.children[highlighted].click();
          return;
        }
        if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
        event.preventDefault();
        if (options.hidden) showProducts(field);
        const step = event.key === 'ArrowDown' ? 1 : -1;
        let index = highlighted < 0 && step < 0 ? options.children.length : highlighted;
        while (options.children[index += step]) {
          if (options.children[index].getAttribute('aria-disabled') === 'false') { highlight(index); break; }
        }
      };
      return field;
    }

    function addLine() {
      const tr = document.createElement('tr');
      const sel = productSearch();
      const qty = Object.assign(document.createElement('input'), { type: 'number', min: 1, max: 10000, required: true, value: 1 });
      qty.setAttribute('aria-label', 'Quantity');
      const tdP = Object.assign(document.createElement('td'), { className: 'num' });
      const tdT = Object.assign(document.createElement('td'), { className: 'num' });
      const rm = Object.assign(document.createElement('button'), { type: 'button', className: 'link', textContent: 'Remove' });
      rm.onclick = () => { tr.remove(); recalc(); };
      [sel, qty].forEach(el => el.addEventListener('input', recalc));
      const td = el => { const c = document.createElement('td'); c.append(el); return c; };
      tr.append(td(sel), td(qty), tdP, tdT, td(rm));
      tr._refs = { sel, qty, tdP, tdT };
      $('lines').append(tr);
    }

    function lineData() {
      return [...$('lines').children].map(tr => {
        const { sel, qty } = tr._refs;
        const product = products.find(p => String(p.id) === sel.dataset.id);
        return { tr, product, quantity: qty.valueAsNumber || 0 };
      });
    }

    function recalc() {
      let sub = 0, tax = 0, warn = [];
      const counts = new Map();
      for (const { tr, product, quantity } of lineData()) {
        if (!product || quantity < 1 || !Number.isInteger(quantity)) { tr._refs.tdP.textContent = ''; tr._refs.tdT.textContent = ''; continue; }
        // The server rounds tax once per product, even across repeated rows.
        const previous = counts.get(product) || 0;
        counts.set(product, previous + quantity);
        const s = product.price_paise * quantity;
        const taxAt = qty => taxOf(product.price_paise * qty, Number(product.tax_percent));
        const t = taxAt(previous + quantity) - taxAt(previous);
        tr._refs.tdP.textContent = rupees(product.price_paise);
        tr._refs.tdT.textContent = rupees(s + t);
        sub += s; tax += t;
      }
      for (const [product, quantity] of counts) {
        if (quantity > product.stock_on_hand) warn.push(`${product.name}: ${quantity} requested, only ${product.stock_on_hand} in stock`);
      }
      const grand = sub + tax;
      $('exact').disabled = !grand;
      $('exact').value = (grand / 100).toFixed(2);
      $('subtotal').textContent = rupees(sub); $('tax').textContent = rupees(tax); $('grand').textContent = rupees(grand);
      const given = Math.round(parseFloat($('tendered').value || 'NaN') * 100);
      if (Number.isNaN(given)) { $('change').textContent = '–'; }
      else if (given < grand) { $('change').textContent = rupees(grand - given) + ' short'; }
      else { $('change').textContent = `${rupees(given - grand)}  ${changeText(given - grand) ? '→ ' + changeText(given - grand) : ''}`; }
      $('notes').textContent = warn.join('\n');
    }

    async function loadProducts() { products = (await api('/products')).data; }
    async function loadLowStock() {
      const { data } = await api('/products/low-stock');
      const ul = $('low'); ul.replaceChildren();
      if (!data.length) { ul.append(Object.assign(document.createElement('li'), { textContent: 'Nothing running low.' })); return; }
      data.forEach(p => ul.append(Object.assign(document.createElement('li'), { textContent: `${p.name}: ${p.stock_on_hand} left` })));
    }

    $('exact').onclick = () => { $('tendered').value = $('exact').value; recalc(); };
    let lookupVersion = 0;
    function resetCustomer() {
      lookupVersion++;
      $('lookup').textContent = $('name').value = '';
      $('name').readOnly = $('name').required = false;
    }
    $('email').addEventListener('input', resetCustomer);
    $('email').addEventListener('blur', async () => {
      const email = $('email').value.trim(); if (!$('email').validity.valid) return;
      const version = ++lookupVersion;
      $('lookup').textContent = 'Checking customer…';
      try {
        const customer = await api('/customers/lookup?email=' + encodeURIComponent(email));
        if (version !== lookupVersion) return;
        $('name').value = customer.name;
        $('name').readOnly = true;
        $('lookup').textContent = 'Returning customer · Name filled from order records.';
      } catch (e) {
        if (version !== lookupVersion) return;
        $('name').required = e.status === 404;
        $('lookup').textContent = e.status === 404 ? 'New customer · Enter a name to continue.' : 'Customer lookup unavailable.';
        if (e.status !== 404) toast('failure', 'Customer lookup failed. Check the email and connection.');
      }
    });
    $('add').onclick = () => { addLine(); $('lines').lastElementChild._refs.sel.focus(); };
    function hasDraft() {
      return $('email').value || $('name').value || $('tendered').value ||
        lineData().some(line => line.product || line.quantity !== 1);
    }
    const draftKey = 'billing.reloadDraft';
    window.addEventListener('pagehide', () => {
      if (!hasDraft() || document.querySelector('main').inert) return;
      try {
        sessionStorage.setItem(draftKey, JSON.stringify({
          email: $('email').value, name: $('name').value, paid: $('tendered').value,
          rows: lineData().map(({ tr }) => [tr._refs.sel.dataset.id, tr._refs.qty.value])
        }));
      } catch { /* The browser may block tab storage. */ }
    });
    function restoreDraft() {
      const saved = sessionStorage.getItem(draftKey);
      sessionStorage.removeItem(draftKey);
      if (!saved || performance.getEntriesByType('navigation')[0]?.type !== 'reload') return;
      const draft = JSON.parse(saved);
      $('email').value = draft.email;
      $('name').value = draft.name;
      $('tendered').value = draft.paid;
      $('lines').replaceChildren();
      for (const [id, qty] of draft.rows) {
        addLine();
        const refs = $('lines').lastElementChild._refs;
        selectProduct(refs.sel, products.find(p => String(p.id) === id));
        refs.qty.value = qty;
      }
      $('email').dispatchEvent(new Event('blur'));
      toast('info', 'Unfinished order restored. Check stock and totals before billing.');
    }
    function discardIfNeeded(action) {
      if (!hasDraft()) return action();
      const dialog = $('discard');
      dialog.returnValue = 'cancel';
      dialog.onclose = () => {
        if (dialog.returnValue === 'discard') action();
      };
      dialog.showModal();
    }
    document.addEventListener('click', event => {
      const link = event.target.closest('a[href]');
      if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey ||
        event.shiftKey || event.altKey || link.target || !hasDraft()) return;
      event.preventDefault();
      if (document.querySelector('main').inert) return;
      discardIfNeeded(() => {
        clearOrder();
        location.assign(link.href);
      });
    });
    function clearOrder() {
      resetCustomer();
      $('email').value = $('name').value = $('tendered').value = '';
      $('toasts').replaceChildren();
      $('lines').replaceChildren();
      addLine();
      recalc();
    }
    $('newOrder').onclick = () => discardIfNeeded(() => {
      clearOrder();
      $('email').focus();
      refreshStock();
    });
    $('refreshStock').onclick = refreshStock;

    async function refreshStock() {
      $('refreshStock').textContent = 'Refreshing…';
      $('refreshStock').disabled = $('newOrder').disabled = $('bill').disabled = true;
      try {
        await loadProducts();
        $('add').disabled = false;
        if (!$('lines').children.length) addLine();
        for (const row of $('lines').children) {
          const field = row._refs.sel;
          if (field.dataset.id) selectProduct(field, products.find(p => String(p.id) === field.dataset.id));
        }
        if (activeSearch) showProducts(activeSearch);
        recalc();
        await loadLowStock();
        toast('success', 'Stock refreshed.');
      } catch {
        toast('failure', 'Could not refresh all stock information. Please try again.');
      } finally {
        $('refreshStock').textContent = 'Refresh stock';
        $('refreshStock').disabled = $('newOrder').disabled = false;
        $('bill').disabled = $('add').disabled;
      }
    }
    $('tendered').addEventListener('input', recalc);

    $('bill').onclick = async () => {
      for (const field of document.querySelectorAll('main input, main select')) {
        if (!field.checkValidity()) return;
      }
      const items = lineData().map(l => ({ product_id: l.product.id, quantity: l.quantity }));
      if (!items.length) return toast('warning', 'Add at least one product to the bill.');
      const payload = { email: $('email').value.trim(), name: $('name').value.trim() || null, items };
      if ($('tendered').value !== '') payload.amount_tendered = $('tendered').value;
      $('newOrder').disabled = $('refreshStock').disabled = $('bill').disabled = true;
      $('bill').textContent = 'Saving…';
      document.querySelector('main').inert = true;
      try {
        const { data } = await api('/orders', { method: 'POST', body: JSON.stringify(payload) });
        resetCustomer();
        $('lines').replaceChildren();
        $('email').value = $('tendered').value = '';
        window.location.replace(data.receipt_url + '#created');
      } catch (e) {
        const b = e.body || {};
        const msgs = b.shortages ? b.shortages.map(s => `${s.name}: wanted ${s.requested}, only ${s.available} in stock`)
          : b.errors ? Object.values(b.errors).flat() : [e.status ? e.message : 'Could not confirm the order. Check Order History before retrying.'];
        toast(e.status === 422 ? 'warning' : 'failure', msgs.join('\n'));
      } finally {
        document.querySelector('main').inert = false;
        $('bill').textContent = 'Generate bill';
        $('newOrder').disabled = $('refreshStock').disabled = $('bill').disabled = false;
      }
    };

    (async () => {
      $('newOrder').disabled = $('refreshStock').disabled = $('bill').disabled = $('add').disabled = true;
      try {
        await loadProducts(); addLine();
        try { restoreDraft(); } catch { toast('info', 'Draft recovery is unavailable.'); }
        recalc();
        $('bill').disabled = $('add').disabled = false;
      } catch {
        $('newOrder').disabled = $('refreshStock').disabled = false;
        return toast('failure', 'Could not load products. Try Refresh stock.');
      }
      try { await loadLowStock(); }
      catch {
        $('low').textContent = 'Unavailable. Try Refresh stock.';
        toast('failure', 'Could not load the low-stock list.');
      }
      finally { $('newOrder').disabled = $('refreshStock').disabled = false; }
    })();
  </script>
@endsection