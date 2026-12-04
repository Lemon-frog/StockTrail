'use strict';
const toggle = document.querySelector('.menu-toggle');
const overlay = document.querySelector('.nav-overlay');
const mobile = window.matchMedia('(max-width: 800px)');
function syncNav() {
  if (!toggle) return;
  const open = mobile.matches ? document.body.classList.contains('nav-open') : !document.body.classList.contains('nav-collapsed');
  toggle.setAttribute('aria-expanded', String(open));
  if (overlay) overlay.hidden = !(mobile.matches && open);
  document.querySelector('.sidebar').inert = !open;
}
function closeMobile() { document.body.classList.remove('nav-open'); syncNav(); }
if (toggle) {
  toggle.addEventListener('click', () => { document.body.classList.toggle(mobile.matches ? 'nav-open' : 'nav-collapsed'); syncNav(); });
  overlay.addEventListener('click', () => { closeMobile(); toggle.focus(); });
  mobile.addEventListener('change', closeMobile);
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && document.body.classList.contains('nav-open')) { closeMobile(); toggle.focus(); } });
  syncNav();
}
const passwordToggle = document.querySelector('[data-password-toggle]');
if (passwordToggle) {
  passwordToggle.addEventListener('click', () => {
    const input = document.querySelector('#password');
    const shown = input.type === 'password';
    input.type = shown ? 'text' : 'password';
    passwordToggle.setAttribute('aria-label', shown ? 'Hide password' : 'Show password');
    passwordToggle.setAttribute('aria-pressed', String(shown));
    passwordToggle.querySelector('.show-icon').hidden = shown;
    passwordToggle.querySelector('.hide-icon').hidden = !shown;
  });
}
// Preview is advisory only; PHP validates the actual balance under a database lock.
(() => {
 const form=document.getElementById('stock-form'); if(!form)return;
 const p=document.getElementById('stock-product'),q=document.getElementById('stock-quantity');
 const current=document.getElementById('stock-current'),reorder=document.getElementById('stock-reorder'),after=document.getElementById('stock-after'),note=document.getElementById('stock-preview-note');
 function refresh(){const opt=p.selectedOptions[0]; if(!opt||!opt.value){current.textContent=reorder.textContent=after.textContent='—';note.textContent='Select a product to see its stock level.';return;}
 const n=Number(opt.dataset.stock),r=Number(opt.dataset.reorder),v=Number(q.value); current.textContent=n.toLocaleString();reorder.textContent=r.toLocaleString();after.textContent='—';
 if(!q.value||!Number.isInteger(v)||v<1||v>4294967295){note.textContent='Enter a valid positive quantity.';return;}
 const result=form.dataset.type==='in'?n+v:n-v; if(result<0||result>4294967295){note.textContent=result<0?'Insufficient stock for this transaction.':'Quantity exceeds the supported limit.';return;}
 after.textContent=result.toLocaleString();note.textContent=result===0?'This transaction would leave the product out of stock.':result<=r?'This transaction would leave the product at or below its reorder level.':'The resulting stock is above the reorder level.';}
 p.addEventListener('change',refresh);q.addEventListener('input',refresh);refresh();
})();
