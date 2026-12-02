document.addEventListener('DOMContentLoaded', () => {
    // Pide confirmación en los enlaces con data-confirmar
    document.querySelectorAll('[data-confirmar]').forEach(el => {
        el.addEventListener('click', e => {
            if (!confirm(el.dataset.confirmar)) e.preventDefault();
        });
    });

    // Select dependiente: <select data-depende="idDelPadre"> con opciones data-padre="valor"
    document.querySelectorAll('select[data-depende]').forEach(hijo => {
        const padre = document.getElementById(hijo.dataset.depende);
        if (!padre) return;
        const filtrar = () => {
            hijo.querySelectorAll('option[data-padre]').forEach(op => {
                const visible = op.dataset.padre === padre.value;
                op.hidden = !visible;
                if (!visible && op.selected) hijo.value = '';
            });
        };
        padre.addEventListener('change', filtrar);
        filtrar();
    });

    // Autocompletado: <input data-autocompletar="url que responde [{id, texto}]" data-campo="idDelHidden">
    // Muestra la lista debajo del input; al elegir guarda el id en el campo oculto
    document.querySelectorAll('input[data-autocompletar]').forEach(input => {
        const oculto = document.getElementById(input.dataset.campo);
        const lista = document.createElement('div');
        lista.className = 'list-group position-absolute w-100 shadow';
        lista.style.zIndex = 10;
        input.parentElement.classList.add('position-relative');
        input.after(lista);
        let espera;

        input.addEventListener('input', () => {
            if (oculto) oculto.value = '';
            clearTimeout(espera);
            espera = setTimeout(async () => {
                lista.innerHTML = '';
                const q = input.value.trim();
                if (q.length < 2) return;
                // Ruta limpia (ej. /historia/cie10/buscar): agrega ?q= o &q= según corresponda
                const base = input.dataset.autocompletar;
                const resp = await fetch(base + (base.includes('?') ? '&' : '?') + 'q=' + encodeURIComponent(q));
                const datos = await resp.json();
                datos.forEach(d => {
                    const item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'list-group-item list-group-item-action small';
                    item.textContent = d.texto;
                    item.addEventListener('click', () => {
                        if (oculto) oculto.value = d.id;
                        input.value = d.texto;
                        lista.innerHTML = '';
                    });
                    lista.appendChild(item);
                });
                if (!datos.length) lista.innerHTML = '<div class="list-group-item small text-muted">Sin resultados</div>';
            }, 300);
        });
    });

    // Solo los mensajes de éxito (.alert-auto) se ocultan, a los 8 segundos; los de error quedan hasta cerrarlos
    setTimeout(() => {
        document.querySelectorAll('.alert-auto').forEach(a => bootstrap.Alert.getOrCreateInstance(a).close());
    }, 8000);
});