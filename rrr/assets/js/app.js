// Dark mode toggle with localStorage
document.addEventListener('DOMContentLoaded', function(){
  const toggle = document.getElementById('darkToggle');
  const root = document.documentElement;
  const body = document.body;
  function applyMode(mode){
    if(mode === 'dark'){
      body.classList.add('dark-mode');
      toggle.textContent = 'Light';
      toggle.classList.remove('btn-outline-dark');
      toggle.classList.add('btn-outline-light');
      toggle.setAttribute('aria-pressed','true');
    } else {
      body.classList.remove('dark-mode');
      toggle.textContent = 'Dark';
      toggle.classList.remove('btn-outline-light');
      toggle.classList.add('btn-outline-dark');
      toggle.setAttribute('aria-pressed','false');
    }
  }
  const saved = localStorage.getItem('theme') || 'light';
  // apply immediately
  applyMode(saved);
  toggle.addEventListener('click', function(){
    const cur = body.classList.contains('dark-mode') ? 'dark' : 'light';
    const next = cur === 'dark' ? 'light' : 'dark';
    localStorage.setItem('theme', next);
    applyMode(next);
  });

  // Edit modal handling: fill values when edit button clicked
  document.querySelectorAll('.edit-btn').forEach(function(btn){
    btn.addEventListener('click', function(e){
      const id = this.dataset.id || '';
      const sale_date = this.dataset.sale_date || '';
      const item = this.dataset.item || '';
      const amount = this.dataset.amount || '';
      const profit = this.dataset.profit || '';
      const modalEl = document.getElementById('editModal');
      if (!modalEl) return;
      modalEl.querySelector('input[name="id"]').value = id;
      modalEl.querySelector('input[name="sale_date"]').value = sale_date;
      modalEl.querySelector('input[name="item"]').value = item;
      modalEl.querySelector('input[name="amount"]').value = amount;
      const profitEl = modalEl.querySelector('input[name="profit"]');
      if (profitEl) profitEl.value = profit;
      const modal = new bootstrap.Modal(modalEl);
      modal.show();
    });
  });

  // Delete modal handling: show confirmation modal and set id
  document.querySelectorAll('.delete-btn').forEach(function(btn){
    btn.addEventListener('click', function(e){
      const id = this.dataset.id || '';
      const item = this.dataset.item || '';
      const modalEl = document.getElementById('deleteModal');
      if (!modalEl) return;
      const idInput = modalEl.querySelector('#delete-id-input');
      if (idInput) idInput.value = id;
      const body = modalEl.querySelector('#delete-modal-body');
      if (body) body.textContent = item ? `คุณแน่ใจที่จะลบ: "${item}" ?` : 'คุณแน่ใจที่จะลบรายการนี้หรือไม่?';
      const modal = new bootstrap.Modal(modalEl);
      modal.show();
    });
  });
});
