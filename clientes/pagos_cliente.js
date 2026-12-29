$(function () {
    const ficha = $('#body_modal_editar_cliente');
    const acciones = {
        editar: '<button title="Editar" type="button" class="btn btn-sm btn-warning" data-accion-pago="editar"><i class="fa-solid fa-pen-to-square"></i></button>',
        realizar: '<button title="Marcar realizado" type="button" class="btn btn-sm btn-outline-primary" data-accion-pago="realizar"><i class="fa-solid fa-check"></i></button>',
        // Ocupa el sitio del tick en las líneas que no lo llevan, para que el resto de botones quede alineado.
        huecoRealizar: '<span class="btn btn-sm btn-outline-primary invisible" aria-hidden="true"><i class="fa-solid fa-check"></i></span>',
        asignar: '<button title="Asignar profesional" type="button" class="btn btn-sm btn-outline-secondary" data-accion-pago="asignar"><i class="fa-solid fa-user-doctor"></i></button>',
        borrar: '<button title="Borrar" type="button" class="btn btn-sm btn-danger" data-accion-pago="borrar"><i class="fa fa-trash"></i></button>',
        anular: '<button title="Anular anticipo" type="button" class="btn btn-sm btn-outline-danger" data-accion-pago="anular"><i class="fa-solid fa-ban"></i> Anular</button>'
    };
    const moneda = new Intl.NumberFormat('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const centimos = valor => Math.round(Number(valor) * 100);
    const saldoPendiente = pago => Math.max(0, centimos(pago.debe) - centimos(pago.paga));
    const formatoImporte = (valor, tipo) => tipo === 'display' ? moneda.format(valor) : Number(valor);
    const mensajeError = xhr => xhr.responseJSON?.message || 'No se pudo completar la operación de pagos.';
    const euros = valorCentimos => moneda.format(valorCentimos / 100) + ' €';
    const escaparHtml = texto => String(texto ?? '').replace(/[&<>"']/g,
        caracter => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[caracter]);
    // Mismo cálculo que el editor de pagos y que el servidor (aplicarDescuentoCentimos).
    const aplicarDescuento = (centimosBase, puntos) => Math.round(centimosBase * (10000 - puntos) / 10000);
    const estadosFecha = {
        p: { clase: 'text-bg-danger', nombre: 'Previsto' },
        r: { clase: 'text-bg-primary', nombre: 'Realizado' },
        anticipado: { clase: 'text-bg-success', nombre: 'Anticipado' },
        anulado: { clase: 'text-bg-secondary', nombre: 'Anulado' }
    };

    // Las líneas de anticipo muestran su propio estado en lugar del guardado en la línea.
    function estadoFecha(pago) {
        if (Number(pago.anticipo) === 1) {
            return estadosFecha[pago.estado === 'a' ? 'anulado' : 'anticipado'];
        }
        return estadosFecha[pago.estado === 'e' ? 'p' : pago.estado];
    }

    function formatoFecha(valor, tipo, pago) {
        const estado = estadoFecha(pago);
        if (tipo === 'filter') {
            return estado ? valor + ' ' + estado.nombre : valor;
        }
        if (tipo !== 'display') {
            return valor;
        }
        if (valor === '0000-00-00') {
            return '';
        }

        const fecha = valor.split('-').reverse().join('/');
        return estado
            ? `<span class="badge ${estado.clase}">${fecha}<span class="visually-hidden"> (${estado.nombre})</span></span>`
            : fecha;
    }

    // Mismo criterio que el servidor (planDescuentoPagosCliente): solo líneas con importe y sin ningún pago.
    function motivoSinDescuento(pago) {
        if (Number(pago.anticipo) === 1) {
            return 'Anticipo';
        }
        if (centimos(pago.paga) !== 0) {
            return centimos(pago.paga) >= centimos(pago.debe) ? 'Pagada' : 'Pagada en parte';
        }
        return centimos(pago.debe) <= 0 ? 'Sin importe' : '';
    }

    function calcularPlanDescuento(lineas, valor) {
        if (!/^\d{1,3}(\.\d{1,2})?$/.test(valor) || Number(valor) > 100 || lineas.length === 0) {
            return null;
        }
        const puntos = Math.round(Number(valor) * 100);
        const plan = { porcentaje: valor, puntos, lineas: [], debeAntes: 0, debeDespues: 0 };
        for (const pago of lineas) {
            // Las líneas de presupuesto no guardan importe: su debe actual hace de importe.
            const importe = pago.importe_tratamiento === null ? 0 : centimos(pago.importe_tratamiento);
            const base = importe > 0 ? importe : centimos(pago.debe);
            const debe = centimos(pago.debe);
            const nuevo = aplicarDescuento(base, puntos);
            plan.lineas.push({ pago, base, debe, nuevo });
            plan.debeAntes += debe;
            plan.debeDespues += nuevo;
        }
        plan.totalDescuento = plan.debeAntes - plan.debeDespues;
        return plan;
    }

    function htmlVistaDescuento(plan, excluidas) {
        const fuera = excluidas.length === 0 ? '' : '<p class="small text-muted mb-0">Quedan fuera: '
            + excluidas.map(pago => 'nº ' + Number(pago.numero_pago) + ' (' + motivoSinDescuento(pago) + ')').join(', ')
            + '</p>';
        if (!plan) {
            return '<p class="text-muted">Escribe un porcentaje entre 0 y 100, con dos decimales como máximo.</p>' + fuera;
        }
        const filas = plan.lineas.map(({ pago, base, debe, nuevo }) => `
            <tr>
                <td>${Number(pago.numero_pago)}</td>
                <td>${escaparHtml(pago.descripcion)}</td>
                <td class="text-end">${euros(base)}</td>
                <td class="text-end text-nowrap">${moneda.format(Number(pago.descuento) || 0)} % → ${moneda.format(plan.puntos / 100)} %</td>
                <td class="text-end text-nowrap">${euros(debe)} → <span class="${nuevo > debe ? 'text-danger fw-semibold' : ''}">${euros(nuevo)}</span></td>
            </tr>`).join('');
        return `
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-2">
                    <thead>
                        <tr>
                            <th scope="col">Nº</th>
                            <th scope="col">Descripción</th>
                            <th scope="col" class="text-end">Importe</th>
                            <th scope="col" class="text-end">Descuento</th>
                            <th scope="col" class="text-end">Debe</th>
                        </tr>
                    </thead>
                    <tbody>${filas}</tbody>
                    <tfoot>
                        <tr class="fw-semibold">
                            <td colspan="4">Total</td>
                            <td class="text-end text-nowrap">${euros(plan.debeAntes)} → ${euros(plan.debeDespues)}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="fw-semibold mb-1">${plan.totalDescuento >= 0
                ? 'Total descontado: ' + euros(plan.totalDescuento)
                : 'El debe total sube ' + euros(-plan.totalDescuento)}</p>` + fuera;
    }

    function solicitar(tabla, datos) {
        return $.ajax({
            url: 'clientes/acciones/pagos_cliente.php',
            method: 'POST',
            dataType: 'json',
            data: { id_cliente: tabla.dataset.cliente, csrf: tabla.dataset.csrf, ...datos }
        });
    }

    function actualizarTotales(tabla, pagos, permisosCobro) {
        let debe = 0;
        let paga = 0;
        for (const pago of pagos) {
            debe += centimos(pago.debe);
            paga += centimos(pago.paga);
        }
        // Lo pagado (también los anticipos, que van en su propia línea) se resta de lo que debe.
        const saldo = Math.max(0, debe - paga);
        const saldoAFavor = Math.max(0, paga - debe);
        ficha.find('#total_debe_pagos_cliente').text(moneda.format(saldo / 100) + ' €');
        ficha.find('#total_paga_pagos_cliente').text(moneda.format(paga / 100) + ' €');
        ficha.find('#saldo_favor_pagos_cliente').prop('hidden', saldoAFavor === 0)
            .children('span').text(moneda.format(saldoAFavor / 100) + ' €');
        const ultimoId = pagos.reduce((ultimo, pago) => Math.max(ultimo, Number(pago.id)), 0);
        const anticipos = pagos.filter(pago => Number(pago.anticipo) === 1 && pago.estado !== 'a');
        $(tabla).data('saldoCobro', { saldo, ultimoId, anticipos, pagos });
        // El pop-up también sirve para anular anticipos, aunque ya no quede saldo por cobrar.
        const puedeCobrarSaldo = permisosCobro.puedeCobrar && saldo > 0;
        const puedeAnular = permisosCobro.puedeAnular && anticipos.length > 0;
        ficha.find('#cobrar_anticipo_cliente').prop({
            hidden: !permisosCobro.puedeCobrar && !puedeAnular,
            disabled: !puedeCobrarSaldo && !puedeAnular
        });
        ficha.find('#aplicar_descuento_cliente').prop({
            hidden: !permisosCobro.puedeEditar,
            disabled: !pagos.some(pago => motivoSinDescuento(pago) === '')
        });
    }

    function abrirDocumentoCobrado(documento) {
        const esCobro = documento.tipo === 'cobro';
        const clave = esCobro ? 'id_cobro' : 'id_factura';
        const pagina = esCobro ? 'cobros/listado' : 'facturas/listado';
        sessionStorage.setItem(clave, documento.id_documento);
        window.open('inicio.php?page=' + pagina, '',
            'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1300,height=800');
        sessionStorage.removeItem(clave);
    }

    function pedirCobro(tabla, datatable, boton, pago = null) {
        const anticipo = pago === null;
        const resumen = $(tabla).data('saldoCobro');
        const permisos = $(tabla).data('permisosCobro');
        const pendiente = anticipo ? resumen.saldo : Math.min(saldoPendiente(pago), resumen.saldo);
        const cobrable = pendiente > 0 && (!anticipo || permisos.puedeCobrar);
        const anulables = anticipo && permisos.puedeAnular ? resumen.anticipos : [];
        if (!cobrable && anulables.length === 0) {
            return;
        }
        let anticipoAnular = null;
        const operacion = Array.from(crypto.getRandomValues(new Uint8Array(16)),
            byte => byte.toString(16).padStart(2, '0')).join('');
        const opciones = (anticipo ? '<option value="nada" selected>Nada (solo registrar el anticipo)</option>' : '')
            + (permisos.puedeCobrar ? '<option value="cobro">Cobro</option>' : '')
            + (permisos.puedeFacturar ? '<option value="factura">Factura</option>' : '');
        const formulario = cobrable ? `
                <form class="text-start">
                    <label class="form-label" for="cantidad_cobrar_pago">Cantidad (€)</label>
                    <input class="form-control mb-2" id="cantidad_cobrar_pago" name="cantidad" type="number" min="0.01" step="0.01" required ${anticipo ? 'readonly' : ''}>
                    <label class="form-label" for="forma_cobrar_pago">Forma de pago</label>
                    <select class="form-select mb-2" id="forma_cobrar_pago" name="forma_pago" required disabled>
                        <option value="">Cargando formas de pago…</option>
                    </select>
                    <label class="form-label" for="tipo_cobrar_pago">Generar</label>
                    <select class="form-select" id="tipo_cobrar_pago" name="tipo" required>${opciones}</select>
                </form>`
            : '<p class="mb-0">No hay saldo pendiente de cobro.</p>';
        const listaAnticipos = anulables.length === 0 ? '' : `
                <div class="text-start mt-3">
                    <div class="fw-semibold mb-1">Anticipos registrados</div>
                    <ul class="list-group">${anulables.map(item => `
                        <li class="list-group-item d-flex justify-content-between align-items-center gap-2">
                            <span>Nº ${Number(item.numero_pago)} · ${String(item.fecha).split('-').reverse().join('/')} · ${moneda.format(Number(item.paga))} €</span>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-anular-anticipo="${Number(item.id)}">
                                <i class="fa-solid fa-ban"></i> Anular
                            </button>
                        </li>`).join('')}
                    </ul>
                </div>`;

        Swal.fire({
            target: document.getElementById('modal_editar_cliente'),
            titleText: anticipo ? 'Cobrar Anticipo' : 'Cobrar pago nº ' + pago.numero_pago,
            html: formulario + listaAnticipos,
            showConfirmButton: cobrable,
            showCancelButton: true,
            cancelButtonText: cobrable ? 'Cancelar' : 'Cerrar',
            confirmButtonText: 'Cobrar',
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !Swal.isLoading(),
            didOpen: function () {
                // Anular cierra este pop-up y abre su confirmación desde el .then().
                Swal.getHtmlContainer().querySelectorAll('[data-anular-anticipo]').forEach(function (botonAnular) {
                    botonAnular.addEventListener('click', function () {
                        if (Swal.isLoading()) {
                            return;
                        }
                        anticipoAnular = anulables.find(item => String(item.id) === botonAnular.dataset.anularAnticipo);
                        Swal.close();
                    });
                });
                if (!cobrable) {
                    return;
                }
                const form = Swal.getHtmlContainer().querySelector('form');
                form.elements.cantidad.max = form.elements.cantidad.value = (pendiente / 100).toFixed(2);
                const selector = form.elements.forma_pago;
                let formas = null;

                // Los cobros y las facturas solo admiten formas de pago de dos dígitos.
                function mostrarFormas() {
                    const admiteTodas = anticipo && form.elements.tipo.value === 'nada';
                    const elegida = selector.value || String(pago?.forma_pago || '');
                    selector.replaceChildren(new Option('Selecciona una forma de pago', ''));
                    for (const forma of formas) {
                        if (Number(forma.id) > 0 && (admiteTodas || Number(forma.id) <= 99)) {
                            selector.add(new Option(forma.text, forma.id));
                        }
                    }
                    selector.value = elegida;
                    if (selector.selectedIndex < 0) {
                        selector.selectedIndex = 0;
                    }
                    selector.disabled = false;
                    Swal.resetValidationMessage();
                    Swal.getConfirmButton().disabled = selector.options.length < 2;
                    if (selector.options.length < 2) {
                        Swal.showValidationMessage('No hay formas de pago activas disponibles.');
                    }
                }

                Swal.getConfirmButton().disabled = true;
                $.getJSON('formas_pago/acciones/select2_formas_pago.php').done(function (respuesta) {
                    if (!form.isConnected) {
                        return;
                    }
                    formas = respuesta;
                    mostrarFormas();
                }).fail(function () {
                    if (form.isConnected) {
                        Swal.showValidationMessage('No se pudieron cargar las formas de pago.');
                    }
                });
                form.elements.tipo.addEventListener('change', function () {
                    if (formas) {
                        mostrarFormas();
                    }
                });
                form.addEventListener('submit', function (evento) {
                    evento.preventDefault();
                    Swal.clickConfirm();
                });
            },
            preConfirm: function () {
                const form = Swal.getHtmlContainer().querySelector('form');
                if (form.elements.forma_pago.disabled || !form.reportValidity()) {
                    return false;
                }
                const peticion = anticipo ? solicitar(tabla, {
                    accion: 'anticipo', forma_pago: form.elements.forma_pago.value, tipo: form.elements.tipo.value,
                    saldo_centimos: pendiente, ultimo_id: resumen.ultimoId
                }) : $.ajax({
                    url: 'clientes/acciones/cobrar_pago_cliente.php',
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        id_cliente: tabla.dataset.cliente, csrf: tabla.dataset.csrf, id_pago: pago.id, operacion,
                        ...Object.fromEntries(new FormData(form))
                    }
                });
                return peticion.then(function (documento) {
                    return documento;
                }, function (xhr) {
                    Swal.showValidationMessage(mensajeError(xhr));
                    if (anticipo && xhr.status === 409 && $.fn.dataTable.isDataTable(tabla)) {
                        Swal.getConfirmButton().disabled = true;
                        datatable.ajax.reload(null, false);
                    }
                    return false;
                });
            }
        }).then(function (resultado) {
            if (anticipoAnular) {
                anularAnticipo(tabla, datatable, anticipoAnular);
                return;
            }
            if (!resultado.isConfirmed) {
                boton.focus();
                return;
            }
            if ($.fn.dataTable.isDataTable(tabla)) {
                datatable.ajax.reload(null, false);
            }
            const documento = resultado.value;
            if (!documento.id_documento) {
                Swal.fire({
                    target: document.getElementById('modal_editar_cliente'),
                    icon: 'success',
                    titleText: 'Anticipo registrado'
                });
                return;
            }
            Swal.fire({
                target: document.getElementById('modal_editar_cliente'),
                icon: 'success',
                titleText: (anticipo ? 'Anticipo registrado' : 'Pago registrado')
                    + (documento.tipo === 'factura' ? ' y factura creada como borrador' : ' y cobro generado'),
                confirmButtonText: 'Abrir documento',
                showCancelButton: true,
                cancelButtonText: 'Cerrar'
            }).then(function (confirmacion) {
                if (confirmacion.isConfirmed) {
                    abrirDocumentoCobrado(documento);
                }
            });
        });
    }

    // Rellena un desplegable con los profesionales activos y deja elegido el actual de la línea, si sigue activo.
    function cargarSelectorProfesionales(tabla, selector, idActual) {
        return solicitar(tabla, { accion: 'listar_profesionales' }).then(function (respuesta) {
            const profesionales = respuesta.data || [];
            if (!selector.isConnected) {
                return profesionales.length;
            }
            selector.replaceChildren(new Option('Selecciona un profesional', ''));
            for (const profesional of profesionales) {
                selector.add(new Option(profesional.nombre, profesional.id));
            }
            selector.value = Number(idActual) > 0 ? String(Number(idActual)) : '';
            if (selector.selectedIndex < 0) {
                selector.selectedIndex = 0;
            }
            selector.disabled = false;
            return profesionales.length;
        });
    }

    function pedirProfesional(tabla, datatable, boton, pago) {
        Swal.fire({
            target: document.getElementById('modal_editar_cliente'),
            titleText: 'Asignar profesional al pago nº ' + pago.numero_pago,
            html: `<form class="text-start">
                       <label class="form-label" for="profesional_asignar_pago">Profesional</label>
                       <select class="form-select" id="profesional_asignar_pago" name="id_colaborador" required disabled>
                           <option value="">Cargando profesionales…</option>
                       </select>
                   </form>`,
            showCancelButton: true,
            cancelButtonText: 'Cancelar',
            confirmButtonText: 'Asignar',
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !Swal.isLoading(),
            didOpen: function () {
                const form = Swal.getHtmlContainer().querySelector('form');
                Swal.getConfirmButton().disabled = true;
                cargarSelectorProfesionales(tabla, form.elements.id_colaborador, pago.id_colaborador).then(function (total) {
                    if (!form.isConnected) {
                        return;
                    }
                    Swal.getConfirmButton().disabled = total === 0;
                    if (total === 0) {
                        Swal.showValidationMessage('No hay profesionales activos.');
                    }
                }, function (xhr) {
                    if (form.isConnected) {
                        Swal.showValidationMessage(mensajeError(xhr));
                    }
                });
                form.addEventListener('submit', function (evento) {
                    evento.preventDefault();
                    Swal.clickConfirm();
                });
            },
            preConfirm: function () {
                const form = Swal.getHtmlContainer().querySelector('form');
                if (form.elements.id_colaborador.disabled || !form.reportValidity()) {
                    return false;
                }
                return solicitar(tabla, {
                    accion: 'asignar_profesional', id_pago: pago.id, id_colaborador: form.elements.id_colaborador.value
                }).then(function (respuesta) {
                    return respuesta;
                }, function (xhr) {
                    Swal.showValidationMessage(mensajeError(xhr));
                    return false;
                });
            }
        }).then(function (resultado) {
            if (!resultado.isConfirmed) {
                boton.focus();
                return;
            }
            if ($.fn.dataTable.isDataTable(tabla)) {
                datatable.ajax.reload(null, false);
            }
            Swal.fire({
                target: document.getElementById('modal_editar_cliente'),
                icon: 'success',
                titleText: 'Profesional asignado: ' + resultado.value.nombre_colaborador
            });
        });
    }

    // Nunca se marca sin profesional: si la línea no tiene, el pop-up obliga a elegir uno.
    function pedirRealizado(tabla, datatable, boton, pago) {
        const idActual = Number(pago.id_colaborador) || 0;
        const tieneProfesional = idActual > 0;
        const html = tieneProfesional
            ? '<p class="mb-0">Profesional: <strong>'
                + escaparHtml(pago.nombre_colaborador || 'Usuario nº ' + idActual) + '</strong></p>'
            : `<form class="text-start">
                   <p>Este pago no tiene profesional. Elige quién lo ha realizado.</p>
                   <label class="form-label" for="profesional_realizar_pago">Profesional</label>
                   <select class="form-select" id="profesional_realizar_pago" name="id_colaborador" required disabled>
                       <option value="">Cargando profesionales…</option>
                   </select>
               </form>`;

        Swal.fire({
            target: document.getElementById('modal_editar_cliente'),
            titleText: '¿Marcar el pago nº ' + pago.numero_pago + ' como realizado?',
            html,
            icon: 'question',
            showCancelButton: true,
            cancelButtonText: 'Cancelar',
            confirmButtonText: 'Marcar realizado',
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !Swal.isLoading(),
            didOpen: function () {
                if (tieneProfesional) {
                    return;
                }
                const form = Swal.getHtmlContainer().querySelector('form');
                Swal.getConfirmButton().disabled = true;
                cargarSelectorProfesionales(tabla, form.elements.id_colaborador, 0).then(function (total) {
                    if (!form.isConnected) {
                        return;
                    }
                    Swal.getConfirmButton().disabled = total === 0;
                    if (total === 0) {
                        Swal.showValidationMessage('No hay profesionales activos.');
                    }
                }, function (xhr) {
                    if (form.isConnected) {
                        Swal.showValidationMessage(mensajeError(xhr));
                    }
                });
                form.addEventListener('submit', function (evento) {
                    evento.preventDefault();
                    Swal.clickConfirm();
                });
            },
            preConfirm: function () {
                const datos = { accion: 'realizar', id_pago: pago.id };
                if (!tieneProfesional) {
                    const form = Swal.getHtmlContainer().querySelector('form');
                    if (form.elements.id_colaborador.disabled || !form.reportValidity()) {
                        return false;
                    }
                    datos.id_colaborador = form.elements.id_colaborador.value;
                }
                return solicitar(tabla, datos).then(function (respuesta) {
                    return respuesta;
                }, function (xhr) {
                    Swal.showValidationMessage(mensajeError(xhr));
                    // Si la línea ya cambió (otro usuario o doble clic), se muestra la lista actualizada.
                    if (xhr.status === 409 && $.fn.dataTable.isDataTable(tabla)) {
                        Swal.getConfirmButton().disabled = true;
                        datatable.ajax.reload(null, false);
                    }
                    return false;
                });
            }
        }).then(function (resultado) {
            if (!resultado.isConfirmed) {
                boton.focus();
                return;
            }
            if ($.fn.dataTable.isDataTable(tabla)) {
                datatable.ajax.reload(null, false);
            }
            Swal.fire({
                target: document.getElementById('modal_editar_cliente'),
                icon: 'success',
                titleText: 'Pago nº ' + pago.numero_pago + ' marcado como realizado',
                text: 'Profesional: ' + resultado.value.nombre_colaborador
            });
        });
    }

    function pedirDescuento(tabla, datatable, boton) {
        const { pagos, anticipos } = $(tabla).data('saldoCobro');
        const lineas = pagos.filter(pago => motivoSinDescuento(pago) === '');
        const excluidas = pagos.filter(pago => Number(pago.anticipo) !== 1 && motivoSinDescuento(pago) !== '');
        // Un anticipo activo cobró el saldo completo: descontar después dejaría saldo a favor del paciente.
        const bloqueado = anticipos.length > 0;
        let plan = null;

        Swal.fire({
            target: document.getElementById('modal_editar_cliente'),
            titleText: 'Aplicar descuento',
            width: '56rem',
            html: bloqueado
                ? '<p class="mb-0">El paciente tiene un anticipo activo. Anúlalo antes de aplicar un descuento.</p>'
                : `<form class="text-start">
                       <label class="form-label" for="porcentaje_descuento_pagos">Descuento (%)</label>
                       <input class="form-control mb-1" id="porcentaje_descuento_pagos" name="porcentaje" type="number"
                              min="0" max="100" step="0.01" required>
                       <div class="form-text mb-3">Se aplica a cada línea sin pagos y sustituye el descuento que tuviera.</div>
                       <div data-vista-descuento></div>
                   </form>`,
            showConfirmButton: !bloqueado,
            showCancelButton: true,
            cancelButtonText: bloqueado ? 'Cerrar' : 'Cancelar',
            confirmButtonText: 'Aplicar descuento',
            focusConfirm: false,
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !Swal.isLoading(),
            didOpen: function () {
                if (bloqueado) {
                    return;
                }
                const form = Swal.getHtmlContainer().querySelector('form');
                const vista = form.querySelector('[data-vista-descuento]');
                function actualizarVista() {
                    plan = calcularPlanDescuento(lineas, form.elements.porcentaje.value);
                    vista.innerHTML = htmlVistaDescuento(plan, excluidas);
                    Swal.getConfirmButton().disabled = plan === null;
                }
                form.elements.porcentaje.addEventListener('input', actualizarVista);
                form.addEventListener('submit', function (evento) {
                    evento.preventDefault();
                    Swal.clickConfirm();
                });
                actualizarVista();
                form.elements.porcentaje.focus();
            },
            preConfirm: function () {
                const form = Swal.getHtmlContainer().querySelector('form');
                if (!plan || !form.reportValidity()) {
                    return false;
                }
                return solicitar(tabla, {
                    accion: 'descuento',
                    porcentaje: plan.porcentaje,
                    lineas: plan.lineas.map(linea => Number(linea.pago.id)).sort((a, b) => a - b).join(','),
                    debe_centimos: plan.debeAntes,
                    total_centimos: plan.totalDescuento
                }).then(function (respuesta) {
                    return respuesta;
                }, function (xhr) {
                    Swal.showValidationMessage(mensajeError(xhr));
                    if (xhr.status === 409 && $.fn.dataTable.isDataTable(tabla)) {
                        Swal.getConfirmButton().disabled = true;
                        datatable.ajax.reload(null, false);
                    }
                    return false;
                });
            }
        }).then(function (resultado) {
            if (!resultado.isConfirmed) {
                boton.focus();
                return;
            }
            if ($.fn.dataTable.isDataTable(tabla)) {
                datatable.ajax.reload(null, false);
            }
            const total = resultado.value.total_centimos;
            Swal.fire({
                target: document.getElementById('modal_editar_cliente'),
                icon: 'success',
                titleText: 'Descuento aplicado a ' + resultado.value.lineas
                    + (resultado.value.lineas === 1 ? ' línea' : ' líneas'),
                text: total >= 0 ? 'Total descontado: ' + euros(total) : 'El debe total sube ' + euros(-total)
            });
        });
    }

    function anularAnticipo(tabla, datatable, pago) {
        Swal.fire({
            target: document.getElementById('modal_editar_cliente'),
            titleText: '¿Anular el anticipo nº ' + pago.numero_pago + '?',
            text: 'También se eliminará el cobro o la factura borrador que generó. Si su factura ya está emitida, no se podrá anular.',
            icon: 'warning',
            showCancelButton: true,
            cancelButtonText: 'Cancelar',
            confirmButtonText: 'Anular',
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !Swal.isLoading(),
            preConfirm: function () {
                return solicitar(tabla, { accion: 'anular_anticipo', id_pago: pago.id }).then(
                    () => true,
                    function (xhr) {
                        Swal.showValidationMessage(mensajeError(xhr));
                        return false;
                    }
                );
            }
        }).then(function (resultado) {
            if (!resultado.isConfirmed) {
                return;
            }
            if ($.fn.dataTable.isDataTable(tabla)) {
                datatable.ajax.reload(null, false);
            }
            Swal.fire({
                target: document.getElementById('modal_editar_cliente'),
                icon: 'success',
                titleText: 'Anticipo anulado'
            });
        });
    }

    ficha.on('shown.bs.tab', '#pagos-tab', function () {
        const tabla = ficha.find('#tabla_pagos_cliente')[0];
        if ($.fn.dataTable.isDataTable(tabla)) {
            $(tabla).DataTable().ajax.reload(null, false);
            return;
        }

        let permisos = {};
        const texto = $.fn.dataTable.render.text();
        $(tabla).DataTable({
            ajax: function (_, mostrarDatos) {
                const error = ficha.find('#error_pagos_cliente');
                error.prop('hidden', true).text('');
                solicitar(tabla, { accion: 'listar' }).done(function (resp) {
                    permisos = resp;
                    const permisosCobro = {
                        puedeCobrar: resp.puedeCobrar, puedeFacturar: resp.puedeFacturar, puedeAnular: resp.puedeBorrar,
                        puedeEditar: resp.puedeEditar
                    };
                    $(tabla).data('permisosCobro', permisosCobro);
                    actualizarTotales(tabla, resp.data, permisosCobro);
                    mostrarDatos({ data: resp.data });
                }).fail(function (xhr) {
                    actualizarTotales(tabla, [], { puedeCobrar: false, puedeFacturar: false, puedeAnular: false, puedeEditar: false });
                    mostrarDatos({ data: [] });
                    error.text(mensajeError(xhr)).prop('hidden', false);
                });
            },
            order: [[0, 'desc']],
            autoWidth: false,
            columns: [
                { data: 'numero_pago', type: 'num' },
                { data: 'fecha', render: formatoFecha },
                { data: 'codigo_articulo', render: texto },
                { data: 'descripcion', render: texto },
                { data: 'piezas', render: texto },
                { data: 'nombre_colaborador', render: texto },
                { data: 'actos', type: 'num' },
                { data: 'debe', className: 'text-end', render: formatoImporte },
                { data: 'paga', className: 'text-end', render: formatoImporte },
                {
                    data: null, orderable: false, searchable: false, className: 'text-nowrap',
                    render: function (_, tipo, pago) {
                        // Los anticipos solo se anulan: editarlos o borrarlos dejaría su cobro o factura sin línea.
                        if (Number(pago.anticipo) === 1) {
                            return pago.estado !== 'a' && permisos.puedeBorrar ? acciones.anular : '';
                        }
                        const cobrar = permisos.puedeCobrar || permisos.puedeFacturar
                            ? '<button type="button" title="Cobrar" class="btn btn-sm btn-primary" data-accion-pago="cobrar"'
                                + (saldoPendiente(pago) > 0 && $(tabla).data('saldoCobro')?.saldo > 0 ? '' : ' disabled')
                                + '><i class="fa-solid fa-euro-sign"></i></button>'
                            : '';
                        // El tick va el primero y solo en líneas previstas (el servidor solo pasa a realizado desde 'p' o 'e');
                        // en las demás queda un hueco invisible para que los botones coincidan en todas las filas.
                        const prevista = pago.estado === 'p' || pago.estado === 'e';
                        const realizar = permisos.puedeEditar ? (prevista ? acciones.realizar : acciones.huecoRealizar) : '';
                        return [
                            realizar, permisos.puedeEditar ? acciones.editar : '', permisos.puedeEditar ? acciones.asignar : '',
                            cobrar, permisos.puedeBorrar ? acciones.borrar : ''
                        ].filter(Boolean).join(' ');
                    }
                }
            ],
            language: {
                emptyTable: 'Este cliente no tiene pagos registrados.',
                zeroRecords: 'No se encontraron pagos.',
                loadingRecords: 'Cargando pagos…',
                search: 'Buscar',
                lengthMenu: 'Mostrar _MENU_ registros',
                info: 'Mostrando _START_–_END_ de _TOTAL_ registros',
                infoEmpty: '0 registros',
                infoFiltered: '(de _MAX_ en total)',
                paginate: { first: 'Primera', last: 'Última', previous: 'Anterior', next: 'Siguiente' }
            }
        });
    });

    ficha.on('click', '#aplicar_descuento_cliente', function () {
        const tabla = ficha.find('#tabla_pagos_cliente')[0];
        pedirDescuento(tabla, $(tabla).DataTable(), this);
    });

    ficha.on('click', '#cobrar_anticipo_cliente', function () {
        const tabla = ficha.find('#tabla_pagos_cliente')[0];
        pedirCobro(tabla, $(tabla).DataTable(), this);
    });

    ficha.on('reiniciarPagosCliente', function () {
        const tabla = ficha.find('#tabla_pagos_cliente')[0];
        if (tabla && $.fn.dataTable.isDataTable(tabla)) {
            $(tabla).DataTable().destroy();
        }
    });

    window.addEventListener('message', function (evento) {
        const tabla = ficha.find('#tabla_pagos_cliente')[0];
        if (evento.origin === window.location.origin && evento.data?.tipo === 'pagoClienteGuardado'
            && tabla && evento.data.cliente === tabla.dataset.cliente && $.fn.dataTable.isDataTable(tabla)) {
            $(tabla).DataTable().ajax.reload(null, false);
        }
    });

    ficha.on('click', '#tabla_pagos_cliente [data-accion-pago]', function () {
        const tabla = this.closest('table');
        const datatable = $(tabla).DataTable();
        const pago = datatable.row(this.closest('tr')).data();
        const accion = this.dataset.accionPago;

        if (accion === 'cobrar') {
            pedirCobro(tabla, datatable, this, pago);
            return;
        }

        if (accion === 'editar') {
            modalEditarPagoCliente(pago.id, tabla.dataset.cliente, false);
            return;
        }

        if (accion === 'asignar') {
            pedirProfesional(tabla, datatable, this, pago);
            return;
        }

        if (accion === 'realizar') {
            pedirRealizado(tabla, datatable, this, pago);
            return;
        }

        if (accion === 'anular') {
            anularAnticipo(tabla, datatable, pago);
            return;
        }

        Swal.fire({
            target: document.getElementById('modal_editar_cliente'),
            titleText: '¿Borrar el pago nº ' + pago.numero_pago + '?',
            icon: 'warning',
            showCancelButton: true,
            cancelButtonText: 'Cancelar',
            confirmButtonText: 'Borrar',
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !Swal.isLoading(),
            preConfirm: function () {
                return solicitar(tabla, { accion: 'borrar', id_pago: pago.id }).then(
                    () => true,
                    function (xhr) {
                        Swal.showValidationMessage(mensajeError(xhr));
                        return false;
                    }
                );
            }
        }).then(function (resultado) {
            if (resultado.isConfirmed && $.fn.dataTable.isDataTable(tabla)) {
                datatable.ajax.reload(null, false);
            }
        });
    });
});
