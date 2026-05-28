<?php
require_once __DIR__ . '/includes/funciones.php';
$tituloPagina = 'Carrito · ' . NOMBRE_TIENDA;
require __DIR__ . '/includes/header.php';
?>

<section class="seccion">
  <div class="contenedor">
    <div class="seccion-head">
      <h2>Finalizar <span class="rojo">compra</span></h2>
    </div>

    <div id="carritoVacio" class="panel" style="text-align:center;padding:60px 20px;display:none">
      <span style="font-size:50px;display:block;margin-bottom:14px">🛒</span>
      <h3 style="margin-bottom:8px">Tu carrito está vacío</h3>
      <p style="color:var(--gris-tx);margin-bottom:22px">Agregá tus camisetas favoritas y volvé acá para finalizar.</p>
      <a href="/" class="btn btn-rojo">Ver colección</a>
    </div>

    <div class="checkout-grid" id="carritoContenido">
      <!-- Items + resumen -->
      <div class="panel">
        <h3>Tu pedido</h3>
        <div id="checkoutItems"></div>
        <div class="resumen-row total">
          <span>Total a pagar</span>
          <span id="checkoutTotal">$0.00</span>
        </div>
      </div>

      <!-- Formulario cliente -->
      <div class="panel">
        <h3>Tus datos</h3>
        <form id="formPedido">
          <div class="form-campo">
            <label for="cNombre">Nombre completo *</label>
            <input type="text" class="input-txt" id="cNombre" name="nombre" required placeholder="Ej. Juan Pérez">
          </div>
          <div class="form-campo">
            <label for="cTelefono">Teléfono / WhatsApp *</label>
            <input type="tel" class="input-txt" id="cTelefono" name="telefono" required placeholder="Ej. 0412-1234567">
          </div>

          <label class="form-campo" style="display:block">
            <span style="display:block;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;margin-bottom:7px">Método de entrega *</span>
          </label>
          <div class="entrega-ops">
            <label class="entrega-op">
              <input type="radio" name="entrega" value="Envío Nacional" checked>
              🚚 Envío Nacional (encomienda)
            </label>
            <label class="entrega-op">
              <input type="radio" name="entrega" value="Retiro en Tienda San Cristóbal">
              🏬 Retiro en Tienda San Cristóbal
            </label>
          </div>

          <div class="form-campo" id="campoDireccion">
            <label for="cDireccion">Dirección de envío *</label>
            <textarea class="input-txt" id="cDireccion" name="direccion" rows="3" placeholder="Estado, ciudad, dirección y agencia de encomienda"></textarea>
          </div>

          <div class="form-campo">
            <label for="cNotas">Notas (opcional)</label>
            <textarea class="input-txt" id="cNotas" name="notas" rows="2" placeholder="Algún detalle adicional de tu pedido"></textarea>
          </div>

          <button type="submit" class="btn btn-rojo btn-block" style="background:#25d366;box-shadow:0 8px 22px rgba(37,211,102,.4)">
            💬 Enviar pedido por WhatsApp
          </button>
          <p class="wa-note">Se abrirá WhatsApp con el resumen de tu pedido listo para enviar.</p>
        </form>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
