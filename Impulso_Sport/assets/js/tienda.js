/* =========================================================
   IMPULSO DEPORTES · Tienda · carrito + filtros + checkout WhatsApp
   ========================================================= */
(function () {
  'use strict';

  var CFG = window.IMPULSO || { whatsapp: '', tienda: 'Impulso Deportes', moneda: '$' };
  var KEY = 'impulso_cart_v1';

  /* ---------- utilidades ---------- */
  function money(n) { return CFG.moneda + Number(n).toFixed(2); }

  function leerCarrito() {
    try { return JSON.parse(localStorage.getItem(KEY)) || []; }
    catch (e) { return []; }
  }
  function guardarCarrito(c) {
    localStorage.setItem(KEY, JSON.stringify(c));
    pintarContador();
    pintarDrawer();
    pintarCheckout();
  }
  function lineaKey(it) {
    return it.id + '|' + it.talla + '|' + (it.personalizacion || '');
  }
  function totalCarrito(c) {
    return c.reduce(function (s, it) { return s + it.precio * it.cantidad; }, 0);
  }
  function cantidadCarrito(c) {
    return c.reduce(function (s, it) { return s + it.cantidad; }, 0);
  }

  function toast(msg, ok) {
    var t = document.getElementById('toast');
    if (!t) return;
    t.innerHTML = (ok ? '<span class="ok">✓</span> ' : '') + msg;
    t.classList.add('visible');
    clearTimeout(window._toastT);
    window._toastT = setTimeout(function () { t.classList.remove('visible'); }, 2400);
  }

  /* ---------- contador navbar ---------- */
  function pintarContador() {
    var el = document.getElementById('cartCount');
    if (!el) return;
    var n = cantidadCarrito(leerCarrito());
    el.textContent = n;
    el.setAttribute('data-n', n);
  }

  /* ---------- agregar al carrito (API compartida) ---------- */
  function agregar(item) {
    var c = leerCarrito();
    var k = lineaKey(item);
    var existe = c.find(function (it) { return lineaKey(it) === k; });
    if (existe) existe.cantidad += item.cantidad;
    else c.push(item);
    guardarCarrito(c);
    toast('Agregado al carrito', true);
    abrirDrawer();
  }
  window.Carrito = { agregar: agregar, abrirDrawer: abrirDrawer };

  /* ---------- DRAWER ---------- */
  var drawer = document.getElementById('drawer');
  var drawerOv = document.getElementById('drawerOverlay');

  function abrirDrawer() {
    if (!drawer) return;
    drawer.classList.add('abierto');
    if (drawerOv) drawerOv.classList.add('abierto');
  }
  function cerrarDrawer() {
    if (!drawer) return;
    drawer.classList.remove('abierto');
    if (drawerOv) drawerOv.classList.remove('abierto');
  }

  function pintarDrawer() {
    var cont = document.getElementById('drawerItems');
    var foot = document.getElementById('drawerFoot');
    if (!cont) return;
    var c = leerCarrito();
    if (!c.length) {
      cont.innerHTML = '<div class="drawer-vacio"><span class="em">🛒</span>Tu carrito está vacío.<br>¡Agregá tu camiseta favorita!</div>';
      if (foot) foot.style.display = 'none';
      return;
    }
    cont.innerHTML = c.map(function (it, i) {
      var perso = it.personalizacion
        ? '<div class="ci-meta perso">✍️ ' + escapeHtml(it.personalizacion) + '</div>'
        : '';
      return '<div class="ci">' +
        '<img src="' + escapeAttr(it.imagen) + '" alt="">' +
        '<div class="ci-info">' +
          '<div class="ci-nombre">' + escapeHtml(it.nombre) + '</div>' +
          '<div class="ci-meta">Talla: <strong>' + escapeHtml(it.talla) + '</strong></div>' +
          perso +
          '<div class="ci-bottom">' +
            '<div class="ci-qty">' +
              '<button data-act="menos" data-i="' + i + '">−</button>' +
              '<span>' + it.cantidad + '</span>' +
              '<button data-act="mas" data-i="' + i + '">+</button>' +
            '</div>' +
            '<span class="ci-precio">' + money(it.precio * it.cantidad) + '</span>' +
          '</div>' +
          '<button class="ci-del" data-act="del" data-i="' + i + '">Quitar</button>' +
        '</div>' +
      '</div>';
    }).join('');
    document.getElementById('drawerTotal').textContent = money(totalCarrito(c));
    if (foot) foot.style.display = 'block';
  }

  if (drawerOv) drawerOv.addEventListener('click', cerrarDrawer);
  var dClose = document.getElementById('drawerClose');
  if (dClose) dClose.addEventListener('click', cerrarDrawer);
  var cartBtn = document.getElementById('cartBtn');
  if (cartBtn) cartBtn.addEventListener('click', abrirDrawer);

  var drawerItems = document.getElementById('drawerItems');
  if (drawerItems) {
    drawerItems.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-act]');
      if (!b) return;
      var i = parseInt(b.dataset.i, 10);
      var c = leerCarrito();
      if (!c[i]) return;
      if (b.dataset.act === 'mas') c[i].cantidad++;
      else if (b.dataset.act === 'menos') { c[i].cantidad--; if (c[i].cantidad < 1) c.splice(i, 1); }
      else if (b.dataset.act === 'del') c.splice(i, 1);
      guardarCarrito(c);
    });
  }

  /* ---------- MODAL OPCIONES (index) ---------- */
  var modalOv = document.getElementById('modalOverlay');
  var estadoModal = { producto: null, talla: null, vid: null, qty: 1 };

  function abrirModal(prod) {
    if (!modalOv) return;
    estadoModal = { producto: prod, talla: null, vid: null, qty: 1 };
    document.getElementById('mImg').src = prod.imagen;
    document.getElementById('mCat').textContent = prod.categoria;
    document.getElementById('mNombre').textContent = prod.nombre;
    document.getElementById('mDesc').textContent = prod.descripcion || '';
    var precioEl = document.getElementById('mPrecio');
    var tachEl = document.getElementById('mPrecioTachado');
    if (prod.oferta != null) {
      precioEl.textContent = money(prod.oferta);
      tachEl.textContent = money(prod.precio);
      tachEl.style.display = 'inline';
    } else {
      precioEl.textContent = money(prod.precio);
      tachEl.style.display = 'none';
    }
    // tallas
    var cont = document.getElementById('mTallas');
    cont.innerHTML = prod.tallas.map(function (t) {
      var ago = t.stock <= 0;
      return '<button type="button" class="talla-pill ' + (ago ? 'agotada' : '') + '" ' +
        'data-talla="' + escapeAttr(t.talla) + '" data-vid="' + t.id + '" ' + (ago ? 'disabled' : '') + '>' +
        escapeHtml(t.talla) + '</button>';
    }).join('');
    document.getElementById('mAvisoTalla').classList.remove('visible');
    // reset perso
    document.getElementById('mPersoCheck').checked = false;
    document.getElementById('mPersoCampos').classList.remove('abierto');
    document.getElementById('mPersoNombre').value = '';
    document.getElementById('mPersoDorsal').value = '';
    document.getElementById('mQty').value = '1';
    modalOv.classList.add('abierto');
  }
  function cerrarModal() { if (modalOv) modalOv.classList.remove('abierto'); }

  if (modalOv) {
    document.getElementById('modalCerrar').addEventListener('click', cerrarModal);
    modalOv.addEventListener('click', function (e) { if (e.target === modalOv) cerrarModal(); });

    document.getElementById('mTallas').addEventListener('click', function (e) {
      var b = e.target.closest('.talla-pill');
      if (!b || b.disabled) return;
      this.querySelectorAll('.talla-pill').forEach(function (x) { x.classList.remove('active'); });
      b.classList.add('active');
      estadoModal.talla = b.dataset.talla;
      estadoModal.vid = parseInt(b.dataset.vid, 10);
      document.getElementById('mAvisoTalla').classList.remove('visible');
    });

    document.getElementById('mPersoCheck').addEventListener('change', function () {
      document.getElementById('mPersoCampos').classList.toggle('abierto', this.checked);
    });
    document.getElementById('mQtyMas').addEventListener('click', function () {
      estadoModal.qty++; document.getElementById('mQty').value = estadoModal.qty;
    });
    document.getElementById('mQtyMenos').addEventListener('click', function () {
      if (estadoModal.qty > 1) { estadoModal.qty--; document.getElementById('mQty').value = estadoModal.qty; }
    });

    document.getElementById('mAgregar').addEventListener('click', function () {
      if (!estadoModal.talla) { document.getElementById('mAvisoTalla').classList.add('visible'); return; }
      var perso = construirPerso(
        document.getElementById('mPersoCheck').checked,
        document.getElementById('mPersoNombre').value,
        document.getElementById('mPersoDorsal').value
      );
      var p = estadoModal.producto;
      agregar({
        id: p.id, variante_id: estadoModal.vid, nombre: p.nombre,
        imagen: p.imagen, precio: (p.oferta != null ? p.oferta : p.precio),
        talla: estadoModal.talla, personalizacion: perso, cantidad: estadoModal.qty
      });
      cerrarModal();
    });
  }

  // abrir modal desde las cards
  document.querySelectorAll('.abrir-opciones').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var prod = (window.IMPULSO_PRODUCTOS || {})[this.dataset.id];
      if (prod) abrirModal(prod);
    });
  });

  function construirPerso(check, nombre, dorsal) {
    if (!check) return '';
    nombre = (nombre || '').trim().toUpperCase();
    dorsal = (dorsal || '').trim();
    if (!nombre && !dorsal) return '';
    if (nombre && dorsal) return nombre + ' #' + dorsal;
    if (nombre) return nombre;
    return '#' + dorsal;
  }

  /* ---------- PRODUCTO.PHP (selectores inline) ---------- */
  var pAgregar = document.getElementById('pAgregar');
  if (pAgregar && window.PRODUCTO_ACTUAL) {
    var pEstado = { talla: null, vid: null, qty: 1 };
    var pTallas = document.getElementById('pTallas');
    pTallas.addEventListener('click', function (e) {
      var b = e.target.closest('.talla-pill');
      if (!b || b.disabled) return;
      this.querySelectorAll('.talla-pill').forEach(function (x) { x.classList.remove('active'); });
      b.classList.add('active');
      pEstado.talla = b.dataset.talla;
      pEstado.vid = parseInt(b.dataset.vid, 10);
      document.getElementById('pAvisoTalla').classList.remove('visible');
    });
    document.getElementById('pPersoCheck').addEventListener('change', function () {
      document.getElementById('pPersoCampos').classList.toggle('abierto', this.checked);
    });
    document.getElementById('pQtyMas').addEventListener('click', function () {
      pEstado.qty++; document.getElementById('pQty').value = pEstado.qty;
    });
    document.getElementById('pQtyMenos').addEventListener('click', function () {
      if (pEstado.qty > 1) { pEstado.qty--; document.getElementById('pQty').value = pEstado.qty; }
    });
    pAgregar.addEventListener('click', function () {
      if (!pEstado.talla) { document.getElementById('pAvisoTalla').classList.add('visible'); return; }
      var perso = construirPerso(
        document.getElementById('pPersoCheck').checked,
        document.getElementById('pPersoNombre').value,
        document.getElementById('pPersoDorsal').value
      );
      var p = window.PRODUCTO_ACTUAL;
      agregar({
        id: p.id, variante_id: pEstado.vid, nombre: p.nombre, imagen: p.imagen,
        precio: p.precio, talla: pEstado.talla, personalizacion: perso, cantidad: pEstado.qty
      });
    });
  }

  /* ---------- FILTROS + BÚSQUEDA (index) ---------- */
  var grid = document.getElementById('gridProductos');
  if (grid) {
    var chips = document.querySelectorAll('.filtro-chip');
    var buscador = document.getElementById('buscador');
    var sinRes = document.getElementById('sinResultados');
    var contador = document.getElementById('contadorProductos');
    var filtroCat = '';

    function aplicarFiltros() {
      var q = (buscador && buscador.value || '').trim().toLowerCase();
      var visibles = 0;
      document.querySelectorAll('.producto-item').forEach(function (card) {
        var okCat = !filtroCat || card.dataset.cat === filtroCat;
        var okQ = !q || card.dataset.nombre.indexOf(q) !== -1;
        var show = okCat && okQ;
        card.style.display = show ? '' : 'none';
        if (show) visibles++;
      });
      if (sinRes) sinRes.style.display = visibles ? 'none' : 'block';
      if (contador) contador.textContent = visibles + (visibles === 1 ? ' producto' : ' productos');
    }

    chips.forEach(function (chip) {
      chip.addEventListener('click', function () {
        chips.forEach(function (c) { c.classList.remove('active'); });
        this.classList.add('active');
        filtroCat = this.dataset.cat;
        aplicarFiltros();
      });
    });
    if (buscador) buscador.addEventListener('input', aplicarFiltros);

    // categoría desde la URL (?cat=)
    var params = new URLSearchParams(location.search);
    var catUrl = params.get('cat');
    if (catUrl) {
      var chip = document.querySelector('.filtro-chip[data-cat="' + catUrl + '"]');
      if (chip) {
        chips.forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');
        filtroCat = catUrl;
      }
    }
    aplicarFiltros();
  }

  // buscador en páginas sin grid → redirige al index
  var buscadorGlobal = document.getElementById('buscador');
  if (buscadorGlobal && !grid) {
    buscadorGlobal.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') location.href = '/?buscar=' + encodeURIComponent(this.value) + '#catalogo';
    });
  }

  /* ---------- NAV TOGGLE (móvil) ---------- */
  var navToggle = document.getElementById('navToggle');
  var navCats = document.getElementById('navCats');
  if (navToggle && navCats) {
    navToggle.addEventListener('click', function () { navCats.classList.toggle('abierto'); });
  }

  /* ---------- CHECKOUT (carrito.php) ---------- */
  var checkoutItems = document.getElementById('checkoutItems');

  function pintarCheckout() {
    if (!checkoutItems) return;
    var c = leerCarrito();
    var vacio = document.getElementById('carritoVacio');
    var contenido = document.getElementById('carritoContenido');
    if (!c.length) {
      if (vacio) vacio.style.display = 'block';
      if (contenido) contenido.style.display = 'none';
      return;
    }
    if (vacio) vacio.style.display = 'none';
    if (contenido) contenido.style.display = 'grid';

    checkoutItems.innerHTML = c.map(function (it, i) {
      var perso = it.personalizacion
        ? '<div class="ci-meta perso">✍️ ' + escapeHtml(it.personalizacion) + '</div>'
        : '<div class="ci-meta">Sin personalización (lisa)</div>';
      return '<div class="ci">' +
        '<img src="' + escapeAttr(it.imagen) + '" alt="">' +
        '<div class="ci-info">' +
          '<div class="ci-nombre">' + escapeHtml(it.nombre) + '</div>' +
          '<div class="ci-meta">Talla: <strong>' + escapeHtml(it.talla) + '</strong></div>' +
          perso +
          '<div class="ci-bottom">' +
            '<div class="ci-qty">' +
              '<button data-act="menos" data-i="' + i + '">−</button>' +
              '<span>' + it.cantidad + '</span>' +
              '<button data-act="mas" data-i="' + i + '">+</button>' +
            '</div>' +
            '<span class="ci-precio">' + money(it.precio * it.cantidad) + '</span>' +
          '</div>' +
          '<button class="ci-del" data-act="del" data-i="' + i + '">Quitar</button>' +
        '</div>' +
      '</div>';
    }).join('');
    document.getElementById('checkoutTotal').textContent = money(totalCarrito(c));
  }

  if (checkoutItems) {
    checkoutItems.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-act]');
      if (!b) return;
      var i = parseInt(b.dataset.i, 10);
      var c = leerCarrito();
      if (!c[i]) return;
      if (b.dataset.act === 'mas') c[i].cantidad++;
      else if (b.dataset.act === 'menos') { c[i].cantidad--; if (c[i].cantidad < 1) c.splice(i, 1); }
      else if (b.dataset.act === 'del') c.splice(i, 1);
      guardarCarrito(c);
    });
  }

  // método de entrega → dirección requerida solo si es envío
  var formPedido = document.getElementById('formPedido');
  if (formPedido) {
    var campoDir = document.getElementById('campoDireccion');
    var inputDir = document.getElementById('cDireccion');
    function toggleDireccion() {
      var entrega = formPedido.querySelector('input[name="entrega"]:checked').value;
      var esEnvio = entrega.indexOf('Envío') === 0;
      campoDir.style.display = esEnvio ? 'block' : 'none';
      inputDir.required = esEnvio;
      if (!esEnvio) inputDir.value = '';
    }
    formPedido.querySelectorAll('input[name="entrega"]').forEach(function (r) {
      r.addEventListener('change', toggleDireccion);
    });
    toggleDireccion();

    formPedido.addEventListener('submit', function (e) {
      e.preventDefault();
      var c = leerCarrito();
      if (!c.length) { toast('Tu carrito está vacío'); return; }

      var nombre = document.getElementById('cNombre').value.trim();
      var telefono = document.getElementById('cTelefono').value.trim();
      var direccion = document.getElementById('cDireccion').value.trim();
      var notas = document.getElementById('cNotas').value.trim();
      var entrega = formPedido.querySelector('input[name="entrega"]:checked').value;

      if (!nombre || !telefono) { toast('Completá tu nombre y teléfono'); return; }

      var msg = construirMensajeWhatsApp(c, { nombre: nombre, telefono: telefono, entrega: entrega });
      var url = 'https://wa.me/' + CFG.whatsapp + '?text=' + encodeURIComponent(msg);

      var payload = {
        nombre: nombre, telefono: telefono, direccion: direccion,
        entrega: entrega, notas: notas,
        items: c.map(function (it) {
          return { variante_id: it.variante_id, cantidad: it.cantidad, personalizacion: it.personalizacion || '' };
        })
      };

      var btn = formPedido.querySelector('button[type="submit"]');
      btn.disabled = true; btn.textContent = 'Generando pedido...';

      function irAWhatsApp() {
        localStorage.removeItem(KEY);
        window.location.href = url;
      }

      // Guardar pedido (best-effort); el WhatsApp se abre igual
      fetch('/pedido.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      }).then(function (r) { return r.json(); })
        .then(function () { irAWhatsApp(); })
        .catch(function () { irAWhatsApp(); });
    });
  }

  function construirMensajeWhatsApp(items, cli) {
    var L = [];
    L.push('*👤 Datos del Cliente:*');
    L.push('• *Nombre:* ' + cli.nombre);
    L.push('• *Teléfono:* ' + cli.telefono);
    L.push('');
    L.push('*📦 Detalle del Pedido:*');
    L.push('');
    var subtotal = 0;
    items.forEach(function (it) {
      subtotal += it.precio * it.cantidad;
      L.push('- *' + it.cantidad + 'x* ' + it.nombre);
      L.push('*Talla:* ' + it.talla);
      L.push('*Personalización:* ' + (it.personalizacion ? it.personalizacion : 'Sin número (Lisa)'));
      L.push('*Precio unitario:* ' + money(it.precio));
    });
    L.push('');
    L.push('*📊 Resumen:*');
    L.push('• *Subtotal:* ' + money(subtotal));
    L.push('• *Método de entrega:* ' + cli.entrega);
    L.push('');
    L.push('*💰 TOTAL A PAGAR:* *' + money(subtotal) + '*');
    return L.join('\n');
  }

  /* ---------- escape helpers ---------- */
  function escapeHtml(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }
  function escapeAttr(s) {
    return escapeHtml(s).replace(/"/g, '&quot;');
  }

  /* ---------- init ---------- */
  pintarContador();
  pintarDrawer();
  pintarCheckout();
})();
