/* =========================================================
   ALMADA · Admin · stock + pedidos AJAX + toasts
   ========================================================= */

function mostrarToast(msg, color = 'verde') {
  const bg = color === 'verde' ? '#2ecc71' : color === 'rojo' ? '#e63946' : '#ff0033';
  let t = document.getElementById('admin-toast');
  if (!t) {
    t = document.createElement('div');
    t.id = 'admin-toast';
    t.style.cssText = 'position:fixed;top:80px;right:20px;padding:12px 18px;border-radius:8px;color:#fff;font-size:13px;font-weight:600;z-index:1000;opacity:0;transition:opacity .25s, transform .25s;transform:translateY(-10px);box-shadow:0 6px 16px rgba(0,0,0,.4)';
    document.body.appendChild(t);
  }
  t.style.background = bg;
  t.textContent = msg;
  t.style.opacity = '1';
  t.style.transform = 'translateY(0)';
  clearTimeout(window._adminToastT);
  window._adminToastT = setTimeout(() => { t.style.opacity = '0'; t.style.transform = 'translateY(-10px)'; }, 2500);
}

document.addEventListener('DOMContentLoaded', () => {

  // Stock por variante
  document.querySelectorAll('.stock-input').forEach(inp => {
    inp.addEventListener('change', async () => {
      const id = inp.dataset.varianteId;
      const valor = parseInt(inp.value);
      if (isNaN(valor) || valor < 0) { alert('Valor inválido'); return; }
      try {
        const fd = new FormData();
        fd.append('id', id);
        fd.append('stock', valor);
        fd.append('csrf', document.querySelector('meta[name="csrf"]').content);
        const res = await fetch('/admin/stock.php?ajax=1', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.ok) {
          inp.style.borderColor = '#2ecc71';
          const pill = inp.closest('tr').querySelector('.stock-pill');
          if (pill) {
            pill.className = 'stock-pill ' + (valor === 0 ? 'rojo' : valor <= 10 ? 'amber' : 'verde');
            pill.textContent = valor === 0 ? 'Agotado' : valor <= 10 ? 'Bajo' : 'OK';
          }
          mostrarToast('✓ Stock actualizado');
          setTimeout(() => inp.style.borderColor = '', 1200);
        } else {
          alert('Error: ' + (data.error || 'desconocido'));
          inp.style.borderColor = '#e63946';
        }
      } catch (err) { alert('Error de red'); }
    });
  });

  // Preview de imagen
  document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
    input.addEventListener('change', e => {
      const file = e.target.files[0];
      const target = document.querySelector(input.dataset.preview);
      if (!file || !target) return;
      const reader = new FileReader();
      reader.onload = ev => { target.src = ev.target.result; target.style.display = 'block'; };
      reader.readAsDataURL(file);
    });
  });

  // Confirmaciones
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
      if (!confirm(el.dataset.confirm)) e.preventDefault();
    });
  });

  // Cambio de estado de pedido
  document.querySelectorAll('.cambio-estado').forEach(sel => {
    sel.addEventListener('change', async () => {
      const pedidoId = sel.dataset.pedidoId;
      const fd = new FormData();
      fd.append('id', pedidoId);
      fd.append('estado', sel.value);
      fd.append('csrf', document.querySelector('meta[name="csrf"]').content);
      try {
        const res = await fetch('/admin/pedidos.php?ajax=estado', { method:'POST', body: fd });
        const data = await res.json();
        if (data.ok) {
          const pill = sel.closest('tr')?.querySelector('.estado-pill') ||
                       sel.closest('.dash-card')?.querySelector('.estado-pill');
          if (pill) {
            pill.className = 'estado-pill estado-' + sel.value;
            pill.textContent = sel.value;
          }
          sel.style.borderColor = '#2ecc71';
          setTimeout(() => sel.style.borderColor = '', 1200);

          const enLista = !!sel.closest('tbody');
          const estaFiltrandoCancelados = location.search.includes('estado=cancelado');
          if (sel.value === 'cancelado' && enLista && !estaFiltrandoCancelados) {
            const tr = sel.closest('tr');
            tr.style.transition = 'opacity .35s ease, transform .35s ease';
            tr.style.opacity = '0';
            tr.style.transform = 'translateX(-20px)';
            setTimeout(() => tr.remove(), 360);
          }
          if (data.stock_restaurado) mostrarToast('✓ Stock devuelto al inventario');
          else if (data.stock_descontado) mostrarToast('✓ Pedido confirmado · stock descontado');
          else mostrarToast('✓ Estado actualizado');
        } else {
          alert('Error: ' + (data.error || ''));
        }
      } catch (err) { alert('Error de red'); }
    });
  });

});
