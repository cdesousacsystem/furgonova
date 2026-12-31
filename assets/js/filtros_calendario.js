/*
 * Filtros desplegables de los calendarios (calendario_tareas y calendario_flota).
 *
 * Cada grupo es un .filtro-desplegable con:
 *   - un botón de cabecera (Bootstrap collapse) con un .filtro-resumen ("Todos", "3 de 5", "Ninguno");
 *   - una casilla .filtro-marcar-todos que marca o desmarca todo el grupo;
 *   - casillas .filtro-item, que son las que filtran;
 *   - opcionalmente casillas .filtro-grupo[data-tipo=X] que marcan sus .filtro-item[data-tipo=X]
 *     (los vehículos de un tipo, por ejemplo).
 * La casilla "Todos" y las de grupo quedan a medias cuando solo hay algunos marcados.
 *
 * Uso: FiltrosCalendario.iniciar('#lateral_tareas', function () { ...recargar... });
 */
var FiltrosCalendario = {
    iniciar: function (contenedor, alCambiar) {
        var $c = $(contenedor);
        $c.find('.filtro-desplegable').each((i, g) => FiltrosCalendario.actualizar(g));

        $c.on('change', '.filtro-marcar-todos', function () {
            var grupo = $(this).closest('.filtro-desplegable');
            grupo.find('.filtro-item, .filtro-grupo').prop('checked', this.checked);
            FiltrosCalendario.actualizar(grupo);
            alCambiar();
        });
        $c.on('change', '.filtro-grupo', function () {
            var grupo = $(this).closest('.filtro-desplegable');
            grupo.find('.filtro-item[data-tipo="' + $(this).data('tipo') + '"]').prop('checked', this.checked);
            FiltrosCalendario.actualizar(grupo);
            alCambiar();
        });
        $c.on('change', '.filtro-item', function () {
            FiltrosCalendario.actualizar($(this).closest('.filtro-desplegable'));
            alCambiar();
        });
    },

    /** Recalcula las casillas "Todos" y de grupo y el resumen de la cabecera. */
    actualizar: function (grupo) {
        var $g = $(grupo);
        var marcar = function ($casilla, $items) {
            var n = $items.filter(':checked').length;
            $casilla.prop({checked: $items.length > 0 && n === $items.length, indeterminate: n > 0 && n < $items.length});
            return n;
        };
        $g.find('.filtro-grupo').each(function () {
            marcar($(this), $g.find('.filtro-item[data-tipo="' + $(this).data('tipo') + '"]'));
        });
        var items = $g.find('.filtro-item');
        var n = marcar($g.find('.filtro-marcar-todos'), items);
        var resumen = n === items.length ? 'Todos' : (n === 0 ? 'Ninguno' : n + ' de ' + items.length);
        $g.find('.filtro-resumen').text(resumen).toggleClass('text-danger', n === 0);
    }
};
