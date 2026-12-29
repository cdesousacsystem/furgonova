<div class="card">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <h5 class="card-title">Listado de Formas de pago</h5>
        </div>
        <table id="tabla_formas_pago" class="table table-striped align-middle">
            <thead>
            <tr>
                <th style="width: 90px;">Orden</th>
                <th>Nombre</th>
                <th style="width: 100px;">Activo</th>
                <th style="width: 120px;">Mover</th>
            </tr>
            </thead>
        </table>
    </div>
</div>

<script>
    let table = $('#tabla_formas_pago');

    $(document).ready(function () {
        iniciarTabla();
    });

    function iniciarTabla() {
        table.DataTable({
            ajax: "formas_pago/acciones/listar_formas_pago.php",
            order: [[0, 'asc']],
            columns: [
                {
                    data: "orden",
                    className: "text-center",
                    render: function (data) {
                        return parseInt(data || 0);
                    }
                },
                {
                    data: "nombre",
                    render: function (data) {
                        return escaparHtml(data || '');
                    }
                },
                {
                    data: "activo",
                    className: "text-center",
                    render: function (data, type, row) {
                        if (type !== 'display') {
                            return parseInt(data || 0);
                        }

                        let checked = parseInt(data) === 1 ? 'checked' : '';
                        return '<div class="form-check form-switch d-flex justify-content-center">' +
                            '<input class="form-check-input js-forma-pago-activo" type="checkbox" ' +
                            'data-id="' + row.forma_pago + '" ' + checked + '>' +
                            '</div>';
                    }
                },
                {
                    data: null,
                    orderable: false,
                    searchable: false,
                    className: "text-center",
                    render: function (data, type, row) {
                        return '<button type="button" class="btn btn-light btn-sm me-1" title="Subir" onclick="moverFormaPago(' + row.forma_pago + ', \'arriba\')">' +
                            '<i class="fa-solid fa-arrow-up"></i>' +
                            '</button>' +
                            '<button type="button" class="btn btn-light btn-sm" title="Bajar" onclick="moverFormaPago(' + row.forma_pago + ', \'abajo\')">' +
                            '<i class="fa-solid fa-arrow-down"></i>' +
                            '</button>';
                    }
                }
            ],
            language: {
                "sProcessing": "Procesando...",
                "sLengthMenu": "Mostrar _MENU_ registros",
                "sZeroRecords": "No se encontraron resultados",
                "sEmptyTable": "Ningun dato disponible en esta tabla",
                "sInfo": "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
                "sInfoEmpty": "Mostrando registros del 0 al 0 de un total de 0 registros",
                "sInfoFiltered": "(filtrado de un total de _MAX_ registros)",
                "sSearch": "Buscar:",
                "sInfoThousands": ",",
                "sLoadingRecords": "Cargando...",
                "oPaginate": {
                    "sFirst": "Primero",
                    "sLast": "Ultimo",
                    "sNext": "Siguiente",
                    "sPrevious": "Anterior"
                },
                "oAria": {
                    "sSortAscending": ": Activar para ordenar la columna de manera ascendente",
                    "sSortDescending": ": Activar para ordenar la columna de manera descendente"
                }
            }
        });

        table.on('change', '.js-forma-pago-activo', function () {
            let input = $(this);
            actualizarCampoFormaPago(input, 'activo', input.is(':checked') ? 1 : 0);
        });
    }

    function refrescarTabla(resetPagina = false) {
        table.DataTable().ajax.reload(null, resetPagina);
    }

    function escaparHtml(texto) {
        return String(texto)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    function actualizarCampoFormaPago(input, campoForzado, valorForzado) {
        let campo = campoForzado || input.data('campo');
        let valor = valorForzado !== undefined ? valorForzado : input.val();

        $.ajax({
            url: 'formas_pago/acciones/actualizar_campo_formas_pago.php',
            method: 'POST',
            data: {
                forma_pago: input.data('id'),
                campo: campo,
                valor: valor
            },
            success: function (resp) {
                let data = JSON.parse(resp);
                if (!data.success) {
                    Swal.fire({
                        title: data.message,
                        icon: 'error',
                        confirmButtonText: 'Ok'
                    });
                    refrescarTabla(false);
                }
            },
            error: function () {
                Swal.fire({
                    title: 'Error al actualizar la forma de pago.',
                    icon: 'error',
                    confirmButtonText: 'Ok'
                });
                refrescarTabla(false);
            }
        });
    }

    function moverFormaPago(id, direccion) {
        $.ajax({
            url: 'formas_pago/acciones/mover_formas_pago.php',
            method: 'POST',
            data: {
                forma_pago: id,
                direccion: direccion
            },
            success: function (resp) {
                let data = JSON.parse(resp);
                if (data.success) {
                    refrescarTabla(false);
                } else {
                    Swal.fire({
                        title: data.message,
                        icon: 'error',
                        confirmButtonText: 'Ok'
                    });
                }
            }
        });
    }

</script>
