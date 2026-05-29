

document.addEventListener('DOMContentLoaded', function () {

    /* ── Compteurs de caractères ─────────────────────────── */
    function wireCounter(inputId, counterId, max, warnAt) {
        const input   = document.getElementById(inputId);
        const counter = document.getElementById(counterId);
        if (!input || !counter) return;

        const update = () => {
            const n = input.value.length;
            counter.textContent = n + ' / ' + max;
            counter.classList.toggle('warn', n >= warnAt);
        };

        input.addEventListener('input', update);
        update(); // init au chargement
    }

    wireCounter('code', 'codeCounter', 10, 8);
    wireCounter('nom',  'nomCounter',  50, 40);

    /* ── Majuscules automatiques pour le code ────────────── */
    const codeInput = document.getElementById('code');
    if (codeInput) {
        codeInput.addEventListener('input', function () {
            const pos = this.selectionStart;
            this.value = this.value.toUpperCase();
            this.setSelectionRange(pos, pos);
        });
    }

    /* ── Validation côté client avant soumission ─────────── */
    const form = document.getElementById('filiereForm');
    if (form) {
        form.addEventListener('submit', function (e) {
            const code = document.getElementById('code').value.trim();
            const nom  = document.getElementById('nom').value.trim();

            if (!code) {
                e.preventDefault();
                document.getElementById('code').focus();
                showClientMsg('Veuillez saisir le code de la filière.', 'error');
                return;
            }

            if (!nom) {
                e.preventDefault();
                document.getElementById('nom').focus();
                showClientMsg('Veuillez saisir le nom de la filière.', 'error');
            }
        });
    }

    /* ── Affichage d'un message côté client ──────────────── */
    function showClientMsg(text, type) {
        const old = document.getElementById('feedbackMsg');
        if (old) old.remove();

        const div = document.createElement('div');
        div.id = 'feedbackMsg';
        div.className = 'msg msg-' + (type === 'error' ? 'error' : 'success');
        div.innerHTML = `
            <span class="msg-icon">${type === 'error' ? '⚠️' : '✅'}</span>
            <span class="msg-text">${text}</span>
            <span class="msg-close" onclick="this.parentElement.remove()">×</span>`;

        const divider = document.querySelector('.divider');
        if (divider) divider.after(div);

        div.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        scheduleAutoDismiss(div);
    }

    /* ── Auto-disparition après 6 s ──────────────────────── */
    function scheduleAutoDismiss(el) {
        if (!el) return;
        setTimeout(() => {
            el.style.transition = 'opacity .5s';
            el.style.opacity = '0';
            setTimeout(() => el && el.parentElement && el.remove(), 500);
        }, 6000);
    }

    // Appliquer aussi sur les messages PHP injectés côté serveur
    scheduleAutoDismiss(document.getElementById('feedbackMsg'));
});