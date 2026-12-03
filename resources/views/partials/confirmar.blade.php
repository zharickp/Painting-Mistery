{{-- Ventana de confirmación con el estilo del sistema (en vez del confirm() del navegador).
     Uso en formularios:  <form ... data-confirmar="¿Eliminar esta copia?" data-boton="Eliminar">
     Uso en JavaScript:   if (! await pmConfirmar('¿Eliminar esta foto?', 'Eliminar')) return; --}}
<div id="pmConfirmar" class="fixed inset-0 z-[100] hidden items-center justify-center bg-black/40 px-4" role="dialog" aria-modal="true" aria-labelledby="pmConfirmarTexto">
    <div class="w-full max-w-sm rounded-2xl bg-white dark:bg-slate-900 shadow-xl p-6">
        <p id="pmConfirmarTexto" class="text-sm text-slate-700 dark:text-slate-200 whitespace-pre-line"></p>
        <div class="mt-6 flex justify-end gap-2">
            <button type="button" id="pmConfirmarNo"
                    class="px-4 py-2 rounded-lg border border-slate-200 dark:border-slate-700 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-800 transition">Volver</button>
            <button type="button" id="pmConfirmarSi"
                    class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-sm font-bold transition">Aceptar</button>
        </div>
    </div>
</div>

<script>
(() => {
    const caja  = document.getElementById('pmConfirmar');
    const texto = document.getElementById('pmConfirmarTexto');
    const si    = document.getElementById('pmConfirmarSi');
    const no    = document.getElementById('pmConfirmarNo');
    let responder = null;

    function cerrar(valor) {
        caja.classList.add('hidden');
        caja.classList.remove('flex');
        if (responder) { responder(valor); responder = null; }
    }

    window.pmConfirmar = (mensaje, boton = 'Aceptar') => new Promise(resolve => {
        texto.textContent = mensaje;
        si.textContent = boton;
        responder = resolve;
        caja.classList.remove('hidden');
        caja.classList.add('flex');
        si.focus();
    });

    si.addEventListener('click', () => cerrar(true));
    no.addEventListener('click', () => cerrar(false));
    caja.addEventListener('click', e => { if (e.target === caja) cerrar(false); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !caja.classList.contains('hidden')) cerrar(false); });

    // Formularios con data-confirmar: se pregunta antes de enviarlos.
    document.addEventListener('submit', async e => {
        const form = e.target;
        if (!form.dataset || !form.dataset.confirmar || form.dataset.confirmado) return;
        e.preventDefault();
        if (await window.pmConfirmar(form.dataset.confirmar, form.dataset.boton || 'Aceptar')) {
            form.dataset.confirmado = '1';
            form.requestSubmit ? form.requestSubmit(e.submitter || undefined) : form.submit();
        }
    }, true);
})();
</script>
