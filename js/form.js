
/* ── Compteurs de caractères ─────────────────── */
function wireCounter(inputId, counterId, max, warnAt) {
    var inp = document.getElementById(inputId);
    var ctr = document.getElementById(counterId);
    if (!inp || !ctr) return;

    function update() {
        var n = inp.value.length;
        ctr.textContent = n + ' / ' + max;
        ctr.classList.toggle('warn', n >= warnAt);
    }

    inp.addEventListener('input', update);
    update(); // initialiser avec la valeur pré-remplie
}

wireCounter('code', 'codeCounter', 10, 8);
wireCounter('nom',  'nomCounter',  50, 40);

/* ── Majuscules automatiques pour le code ─────── */
var codeInput = document.getElementById('code');
if (codeInput) {
    codeInput.addEventListener('input', function () {
        var pos = this.selectionStart;
        this.value = this.value.toUpperCase();
        this.setSelectionRange(pos, pos);
    });
}

/* ── Validation légère côté client ───────────── */
function showClientMsg(text, type) {
    var old = document.getElementById('feedbackMsg');
    if (old) old.remove();

    var div = document.createElement('div');
    div.id        = 'feedbackMsg';
    div.className = 'msg msg-' + (type === 'error' ? 'error' : 'success');
    div.innerHTML =
        '<span class="msg-icon">' + (type === 'error' ? '⚠️' : '✅') + '</span>' +
        '<span class="msg-text">' + text + '</span>' +
        '<span class="msg-close" onclick="this.parentElement.remove()">×</span>';

    var divider = document.querySelector('.divider');
    if (divider) divider.after(div);

    div.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

var formEl = document.getElementById('filiereFom') || document.getElementById('editForm');
if (formEl) {
    formEl.addEventListener('submit', function (e) {
        var code = document.getElementById('code').value.trim();
        var nom  = document.getElementById('nom').value.trim();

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

/* ── Auto-disparition du message serveur ─────── */
(function () {
    var msg = document.getElementById('feedbackMsg');
    if (!msg) return;
    setTimeout(function () {
        msg.style.transition = 'opacity .5s';
        msg.style.opacity    = '0';
        setTimeout(function () { if (msg) msg.remove(); }, 500);
    }, 6000);
})();