/**
 * e-Campus — JS commun
 */
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

async function api(endpoint, action, payload = {}) {
    const body = new FormData();
    body.append('csrf_token', csrf());
    body.append('action', action);
    for (const k in payload) {
        const v = payload[k];
        if (v !== undefined && v !== null) body.append(k, v);
    }
    const res = await fetch(`api/${endpoint}.php`, { method: 'POST', body });
    let data;
    try { data = await res.json(); }
    catch(e) { throw new Error('Réponse serveur invalide'); }
    if (!res.ok || !data.success) throw new Error(data.error || 'Erreur inconnue');
    return data;
}

function toast(msg, type = 'info') {
    let box = document.getElementById('toast-box');
    if (!box) {
        box = document.createElement('div');
        box.id = 'toast-box';
        box.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:200;display:flex;flex-direction:column;gap:8px';
        document.body.appendChild(box);
    }
    const el = document.createElement('div');
    const bg = type === 'error' ? '#E63946' : type === 'success' ? '#22C55E' : '#1D1D1F';
    el.style.cssText = `background:${bg};color:#fff;padding:12px 18px;border-radius:12px;font-size:.9rem;box-shadow:0 20px 40px rgba(0,0,0,.15);animation:slideIn .3s`;
    el.textContent = msg;
    box.appendChild(el);
    setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity .3s'; setTimeout(() => el.remove(), 300); }, 3400);
}

function openModal(id) { document.getElementById(id)?.classList.add('open'); }
function closeModal(id) { document.getElementById(id)?.classList.remove('open'); }

// Fermer modal au click hors
document.addEventListener('click', e => {
    if (e.target.classList.contains('modal-overlay')) e.target.classList.remove('open');
});

// Tabs
document.addEventListener('click', e => {
    const t = e.target.closest('.tab');
    if (!t) return;
    const group = t.dataset.tabGroup;
    document.querySelectorAll(`.tab[data-tab-group="${group}"]`).forEach(x => x.classList.remove('active'));
    document.querySelectorAll(`.tab-content[data-tab-group="${group}"]`).forEach(x => x.classList.remove('active'));
    t.classList.add('active');
    document.querySelector(`.tab-content[data-tab-group="${group}"][data-tab="${t.dataset.tab}"]`)?.classList.add('active');
});

// Confirm delete
document.addEventListener('click', async e => {
    const btn = e.target.closest('[data-delete]');
    if (!btn) return;
    e.preventDefault();
    if (!confirm(btn.dataset.confirm || 'Confirmer la suppression ?')) return;
    const [endpoint, action, id] = btn.dataset.delete.split('|');
    try {
        await api(endpoint, action, { id });
        btn.closest('tr, li, .post-card')?.remove();
        toast('Supprimé', 'success');
    } catch (err) { toast(err.message, 'error'); }
});
