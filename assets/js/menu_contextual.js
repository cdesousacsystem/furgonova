/*
 * Menú contextual pequeño (clic derecho) de los calendarios.
 *
 * MenuContextual.abrir(eventoRaton, {
 *     titulo: 'Texto de cabecera',
 *     opciones: [
 *         {texto: 'Editar', icono: 'fa-pen', accion: fn},
 *         {texto: 'Eliminar', icono: 'fa-trash-can', accion: fn, peligro: true, deshabilitado: false, aviso: 'motivo'},
 *         '-',  // separador
 *         {etiqueta: 'Estado', select: [{valor, texto}], valor: 'abierto', alCambiar: fn(valor), deshabilitado: false}
 *     ]
 * });
 * Se cierra al elegir, al pulsar fuera, con Esc, al hacer scroll o al cambiar el tamaño de la ventana.
 */
var MenuContextual = {
    abrir: function (e, config) {
        e.preventDefault();
        MenuContextual.cerrar();
        var menu = $('<div class="menu-contextual" role="menu">');
        if (config.titulo) {
            menu.append($('<div class="menu-contextual-titulo">').text(config.titulo));
        }
        (config.opciones || []).forEach(function (o) {
            if (!o) {
                return;
            }
            if (o === '-') {
                menu.append('<div class="menu-contextual-separador"></div>');
                return;
            }
            if (o.select) {
                var caja = $('<label class="menu-contextual-select">').append($('<span>').text(o.etiqueta || ''));
                var select = $('<select class="form-select form-select-sm">').prop('disabled', !!o.deshabilitado);
                o.select.forEach(op => select.append($('<option>').val(op.valor).text(op.texto)));
                select.val(o.valor).on('change', function () {
                    var valor = this.value;
                    MenuContextual.cerrar();
                    o.alCambiar(valor);
                });
                menu.append(caja.append(select));
                return;
            }
            var boton = $('<button type="button" class="menu-contextual-opcion" role="menuitem">')
                .toggleClass('peligro', !!o.peligro)
                .prop('disabled', !!o.deshabilitado)
                .attr('title', o.aviso || '')
                .append(o.icono ? $('<i class="fa-solid fa-fw">').addClass(o.icono) : '')
                .append($('<span>').text(o.texto));
            boton.on('click', function () {
                MenuContextual.cerrar();
                o.accion();
            });
            menu.append(boton);
        });
        $('body').append(menu);

        // Dentro de la ventana aunque se pulse cerca del borde.
        var x = Math.min(e.clientX, window.innerWidth - menu.outerWidth() - 8);
        var y = Math.min(e.clientY, window.innerHeight - menu.outerHeight() - 8);
        menu.css({left: Math.max(4, x), top: Math.max(4, y)});

        setTimeout(function () {
            $(document).on('mousedown.menuContextual contextmenu.menuContextual', function (ev) {
                if (!$(ev.target).closest('.menu-contextual').length) {
                    MenuContextual.cerrar();
                }
            }).on('keydown.menuContextual', ev => ev.key === 'Escape' && MenuContextual.cerrar());
            $(window).on('scroll.menuContextual resize.menuContextual blur.menuContextual', MenuContextual.cerrar);
        }, 0);
        menu.find('button:enabled, select:enabled').first().trigger('focus');
    },

    cerrar: function () {
        $('.menu-contextual').remove();
        $(document).off('.menuContextual');
        $(window).off('.menuContextual');
    }
};
