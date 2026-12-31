/*
 * Mini calendario del mes para la barra lateral de los calendarios (tareas y flota).
 *
 *   var mini = new MiniCalendario('#mini_calendario', {
 *       alElegir: function (fecha) {...},          // Date del día pulsado
 *       diasMarcados: function (desde, hasta) {...} // opcional: Promise/jqXHR con ['Y-m-d', ...] (en negrita)
 *   });
 *   mini.verRango(inicio, fin);   // resalta los días que muestra el calendario grande (fin no incluido)
 *   mini.recargarMarcados();      // vuelve a pedir los días marcados (p. ej. al cambiar un filtro)
 */
function MiniCalendario(contenedor, opciones) {
    this.caja = $(contenedor);
    this.opciones = opciones || {};
    var hoy = new Date();
    this.mes = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
    this.rango = null;
    this.marcados = {};
    this.peticion = 0;
    var self = this;
    this.caja.on('click', '[data-mini-mes]', function () {
        self.mes = new Date(self.mes.getFullYear(), self.mes.getMonth() + parseInt($(this).data('miniMes'), 10), 1);
        self.pintar();
        self.recargarMarcados();
    });
    this.caja.on('click', '[data-mini-dia]', function () {
        var p = String($(this).data('miniDia')).split('-');
        if (typeof self.opciones.alElegir === 'function') {
            self.opciones.alElegir(new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10)));
        }
    });
    this.pintar();
    this.recargarMarcados();
}

MiniCalendario.ymd = function (d) {
    var z = n => String(n).padStart(2, '0');
    return d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate());
};

/** Rejilla visible: del lunes de la semana del día 1 al domingo de la semana del último día. */
MiniCalendario.prototype.limites = function () {
    var primero = new Date(this.mes);
    var inicio = new Date(primero);
    inicio.setDate(1 - ((primero.getDay() + 6) % 7));
    var ultimo = new Date(this.mes.getFullYear(), this.mes.getMonth() + 1, 0);
    var fin = new Date(ultimo);
    fin.setDate(ultimo.getDate() + (7 - ((ultimo.getDay() + 6) % 7)));
    return [inicio, fin]; // fin no incluido
};

MiniCalendario.prototype.pintar = function () {
    var meses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    var [inicio, fin] = this.limites();
    var hoy = MiniCalendario.ymd(new Date());
    var html = '<div class="mini-cal-cabecera">' +
        '<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-mini-mes="-1" title="Mes anterior">‹</button>' +
        '<b>' + meses[this.mes.getMonth()] + ' ' + this.mes.getFullYear() + '</b>' +
        '<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" data-mini-mes="1" title="Mes siguiente">›</button></div>' +
        '<table class="mini-cal"><thead><tr>' + ['L', 'M', 'X', 'J', 'V', 'S', 'D'].map(d => '<th>' + d + '</th>').join('') + '</tr></thead><tbody>';
    for (var d = new Date(inicio); d < fin; d.setDate(d.getDate() + 1)) {
        if (((d.getDay() + 6) % 7) === 0) {
            html += '<tr>';
        }
        var clave = MiniCalendario.ymd(d);
        var clases = ['mini-cal-dia'];
        if (d.getMonth() !== this.mes.getMonth()) {
            clases.push('otro-mes');
        }
        if (clave === hoy) {
            clases.push('hoy');
        }
        if (this.marcados[clave]) {
            clases.push('marcado');
        }
        if (this.rango && clave >= this.rango[0] && clave < this.rango[1]) {
            clases.push('en-vista');
        }
        html += '<td><span class="' + clases.join(' ') + '" data-mini-dia="' + clave + '">' + d.getDate() + '</span></td>';
        if (((d.getDay() + 6) % 7) === 6) {
            html += '</tr>';
        }
    }
    this.caja.html(html + '</tbody></table>');
};

/** Resalta lo que muestra el calendario grande y, si hace falta, cambia de mes. */
MiniCalendario.prototype.verRango = function (inicio, fin) {
    this.rango = [MiniCalendario.ymd(inicio), MiniCalendario.ymd(fin)];
    // En la vista de mes el calendario empieza en la semana anterior: el mes es el del medio.
    var centro = new Date((inicio.getTime() + fin.getTime()) / 2);
    var mes = new Date(centro.getFullYear(), centro.getMonth(), 1);
    if (mes.getTime() !== this.mes.getTime()) {
        this.mes = mes;
        this.pintar();
        this.recargarMarcados();
    } else {
        this.pintar();
    }
};

MiniCalendario.prototype.recargarMarcados = function () {
    if (typeof this.opciones.diasMarcados !== 'function') {
        return;
    }
    var self = this, numero = ++this.peticion;
    var [inicio, fin] = this.limites();
    $.when(this.opciones.diasMarcados(MiniCalendario.ymd(inicio), MiniCalendario.ymd(fin))).done(function (dias) {
        if (numero !== self.peticion) {
            return; // llegó tarde: ya se pidió otro mes
        }
        self.marcados = {};
        (dias || []).forEach(d => { self.marcados[d] = true; });
        self.pintar();
    });
};

/**
 * Días ocupados por una lista de eventos de FullCalendar en formato JSON (start, end, allDay):
 * todos los días entre el inicio y el fin (en los de todo el día, el fin no se incluye).
 */
MiniCalendario.diasDeEventos = function (eventos) {
    var dias = {};
    (eventos || []).forEach(function (e) {
        var inicio = new Date(String(e.start).substring(0, 10) + 'T00:00:00');
        var fin = e.end ? new Date(String(e.end).substring(0, 10) + 'T00:00:00') : null;
        if (!fin || fin <= inicio || (!e.allDay && fin.getTime() === inicio.getTime())) {
            dias[MiniCalendario.ymd(inicio)] = true;
            return;
        }
        if (!e.allDay) {
            fin.setDate(fin.getDate() + 1); // con hora, el día del fin también cuenta
        }
        for (var d = new Date(inicio); d < fin; d.setDate(d.getDate() + 1)) {
            dias[MiniCalendario.ymd(d)] = true;
        }
    });
    return Object.keys(dias);
};
