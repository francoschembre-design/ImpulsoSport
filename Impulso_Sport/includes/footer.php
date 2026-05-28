<footer class="footer">
  <div class="footer-inner">
    <div>
      <div class="logo"><span class="bolt">⚡</span>IMPULSO<b>DEPORTES</b></div>
      <p><?= e(TAGLINE) ?>.<br>
      Camisetas de fútbol, NBA, MLB y ropa deportiva. Réplicas de alta calidad con personalización de nombre y dorsal.</p>
      <p style="margin-top:12px">📍 <?= e(CIUDAD_TIENDA) ?></p>
    </div>
    <div>
      <h4>Categorías</h4>
      <a href="/?cat=futbol#catalogo">Fútbol</a>
      <a href="/?cat=nba#catalogo">NBA</a>
      <a href="/?cat=mlb#catalogo">MLB</a>
      <a href="/?cat=f1#catalogo">Fórmula 1</a>
    </div>
    <div>
      <h4>Contacto</h4>
      <a href="https://wa.me/<?= e(WHATSAPP_NUMERO) ?>" target="_blank" rel="noopener">💬 WhatsApp <?= e(WHATSAPP_DISPLAY) ?></a>
      <a href="<?= e(INSTAGRAM_URL) ?>" target="_blank" rel="noopener">📸 <?= e(INSTAGRAM_USER) ?></a>
      <a href="mailto:<?= e(EMAIL_CONTACTO) ?>">✉️ <?= e(EMAIL_CONTACTO) ?></a>
    </div>
  </div>
  <div class="footer-bottom">
    <span>© <?= date('Y') ?> <?= e(NOMBRE_TIENDA) ?>. Todos los derechos reservados.</span>
    <span>Hecho con pasión deportiva ⚡</span>
  </div>
</footer>

<!-- Drawer carrito -->
<div class="drawer-overlay" id="drawerOverlay"></div>
<aside class="drawer" id="drawer" aria-label="Carrito de compras">
  <div class="drawer-head">
    <h3>Tu carrito</h3>
    <button id="drawerClose" aria-label="Cerrar">×</button>
  </div>
  <div class="drawer-items" id="drawerItems"></div>
  <div class="drawer-foot" id="drawerFoot" style="display:none">
    <div class="drawer-total">
      <span class="lbl">Subtotal</span>
      <span class="val" id="drawerTotal">$0.00</span>
    </div>
    <a href="/carrito.php" class="btn btn-rojo btn-block">Finalizar compra</a>
  </div>
</aside>

<!-- Modal selección de opciones -->
<div class="modal-overlay" id="modalOverlay">
  <div class="modal">
    <button class="modal-cerrar" id="modalCerrar" aria-label="Cerrar">×</button>
    <div class="modal-img"><img id="mImg" src="" alt=""></div>
    <div class="modal-body">
      <span class="cat" id="mCat"></span>
      <h3 id="mNombre"></h3>
      <p class="desc" id="mDesc"></p>
      <div class="modal-precio">
        <span class="actual" id="mPrecio"></span>
        <span class="tachado" id="mPrecioTachado" style="display:none"></span>
      </div>

      <span class="campo-label">Talla</span>
      <div class="tallas" id="mTallas"></div>
      <div class="aviso-talla" id="mAvisoTalla">⚠️ Selecciona una talla</div>

      <label class="perso-toggle">
        <input type="checkbox" id="mPersoCheck">
        <span>Personalizar con nombre y dorsal</span>
      </label>
      <div class="perso-campos" id="mPersoCampos">
        <input type="text" class="input-txt" id="mPersoNombre" placeholder="Nombre (ej. MBAPPÉ)" maxlength="20">
        <input type="text" class="input-txt" id="mPersoDorsal" placeholder="N° (ej. 9)" maxlength="3" inputmode="numeric">
      </div>

      <span class="campo-label">Cantidad</span>
      <div class="qty-row">
        <div class="qty">
          <button type="button" id="mQtyMenos">−</button>
          <input type="text" id="mQty" value="1" readonly>
          <button type="button" id="mQtyMas">+</button>
        </div>
      </div>

      <button class="btn btn-rojo btn-block" id="mAgregar">Agregar al carrito</button>
    </div>
  </div>
</div>

<a href="https://wa.me/<?= e(WHATSAPP_NUMERO) ?>" class="wa-float" target="_blank" rel="noopener" aria-label="Escríbenos por WhatsApp">💬</a>

<div class="toast" id="toast"></div>

<script>
window.IMPULSO = {
  whatsapp: <?= json_encode(WHATSAPP_NUMERO) ?>,
  tienda:   <?= json_encode(NOMBRE_TIENDA) ?>,
  moneda:   <?= json_encode(MONEDA) ?>
};
</script>
<script src="/assets/js/tienda.js"></script>
</body>
</html>
