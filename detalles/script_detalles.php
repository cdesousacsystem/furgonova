<?php require_once __DIR__ . '/../includes/auth_ajax.php'; ?><script>
    function completarDetalle(nuevo) {
        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        const id_articulo = document.getElementById('select-articulo' + editar).value;

        // Limpiar los campos y el select si no hay un artículo seleccionado
        if (!id_articulo) {
            document.getElementById('id_articulo' + editar).value = '';
            document.getElementById('codigo_articulo' + editar).value = '';
            document.getElementById('descripcion_articulo' + editar).value = '';
            document.getElementById('coste_articulo' + editar).value = '';
            document.getElementById('precio_articulo' + editar).value = '';

            var unidadVentaSelect = document.getElementById('unidad_venta' + editar);
            // unidadVentaSelect.innerHTML = '';
            return; // Salir de la función si no hay un artículo seleccionado
        }

        // Realizar una petición AJAX para obtener los datos del artículo seleccionado
        $.ajax({
            url: 'tratamientos/acciones/obtener_datos_tratamiento.php', // Cambia esta URL al endpoint que devuelve los datos del artículo
            type: 'GET',
            data: {
                id: id_articulo,
            },
            dataType: 'json',
            success: function (articulo) {
                if (articulo) {
                    // Asignar los valores a los campos
                    document.getElementById('id_articulo' + editar).value = articulo.id_articulo || '';
                    document.getElementById('codigo_articulo' + editar).value = articulo.codigo_articulo || '';
                    document.getElementById('descripcion_articulo' + editar).value = articulo.descripcion1 || '';
                    document.getElementById('coste_articulo' + editar).value = articulo.coste || '';
                    document.getElementById('precio_articulo' + editar).value = articulo.pvp1 || '';
                    //focus en cantidad articulo
                    document.getElementById('cantidad_articulo' + editar).focus();
                }

                codigocliente = document.getElementById('select-cliente' + editar).value;
            }
        });
    }

    function calcimp(cant, precio, dto, importe) {
        // Obtener los elementos por su ID
        let cantidad = parseFloat(document.getElementById(cant).value) || 0;
        let descuento = parseFloat(document.getElementById(dto).value) || 0;
        let valorUnitario = parseFloat(document.getElementById(precio).value) || 0;

        // Cálculo del importe con o sin descuento
        const valorBruto = cantidad * valorUnitario;
        const importeFinal = descuento !== 0 ? valorBruto * (1 - descuento / 100) : valorBruto;

        // Asignar el importe calculado al campo correspondiente
        document.getElementById(importe).value = importeFinal.toFixed(2); // Redondear a dos decimales
    }

    function suma2(nuevo) {
        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        canti = parseInt(document.getElementById('cantidad_articulo' + editar).value) || 0;
        precio = parseFloat(document.getElementById('precio_articulo' + editar).value) || 0;
        descuento = parseFloat(document.getElementById('dto_articulo' + editar).value) || 0;
        vdesc = (canti * precio) * (descuento / 100);
        vdesc = parseFloat(vdesc);
        total = (canti * precio) - vdesc;

        document.getElementById('importe_articulo' + editar).value = total;

    }

    function addDetalle(e, nuevo) {
        e.preventDefault();

        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        let id = $('#select-articulo' + editar).val();

        if (id == null) {
            id = $('#id_articulo' + editar).val();
        }

        let campos = [
            {nombre: 'ID del artículo', valor: id},
            {nombre: 'Código del artículo', valor: $('#codigo_articulo' + editar).val()},
            {nombre: 'Nombre del artículo', valor: $('#descripcion_articulo' + editar).val()},
            {nombre: 'Cantidad del artículo', valor: $('#cantidad_articulo' + editar).val()},
            {nombre: 'Coste del artículo', valor: $('#coste_articulo' + editar).val()},
            {nombre: 'Precio del artículo', valor: $('#precio_articulo' + editar).val()},
            {nombre: 'Descuento del artículo', valor: $('#dto_articulo' + editar).val() || 0},
            {nombre: 'Importe del artículo', valor: $('#importe_articulo' + editar).val()},
        ];

        let camposAComprobar = campos.filter(
            campo => campo.nombre !== 'Código del artículo' && campo.nombre !== 'ID del artículo'
        );
        // si campo id articulo esta vacio poner el valor a 0
        if (!campos[0].valor) {
            campos[0].valor = 0;
        }

        let campoVacio = camposAComprobar.find(campo => !campo.valor);

        if (campoVacio) {
            Swal.fire({
                title: 'Rellene todos los campos.',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
            return;
        }
        //SI EL CODIGO DEL ARTICULO ES 0 PONEMOS EL COSTE PRECIO DESCUENTO E IMPORTE A 0 ESTO ES PARA LOS SUBDETALLES
        //EN LA CARCEL TE TENDRIAN QUE METER POR ESTO
        // if (campos[1].valor == 0) {
        //     campos[5].valor = 0;
        //     campos[6].valor = 0;
        //     campos[7].valor = 0;
        //     campos[8].valor = 0;
        // }
        let idArticulo = campos[0].valor;
        let codArticulo = campos[1].valor;
        let nomArticulo = campos[2].valor;
        let cantArticulo = campos[3].valor;
        let costeArticulo = campos[4].valor;
        let precioArticulo = campos[5].valor;
        let dtoArticulo = campos[6].valor;
        let impoOrteArticulo = campos[7].valor;

        var detalle = {
            id_articulo: idArticulo,
            cod_articulo: codArticulo,
            descripcion: nomArticulo,
            cantidad: cantArticulo,
            coste: costeArticulo,
            precio: precioArticulo,
            dto: dtoArticulo,
            importe: impoOrteArticulo,
        };

        $.ajax({
            url: 'detalles/acciones/insertar_detalle.php',
            method: 'POST',
            data: {
                "detalle": JSON.stringify(detalle),
                "tipo": $('#tipo_documento').val(),
                "id": $('#id_documento').val(),
                "iva": $('#select-iva' + editar).val()
            },
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    $('#select-articulo' + editar).val(null).trigger('change');
                    document.getElementById('id_articulo' + editar).value = '';
                    document.getElementById('codigo_articulo' + editar).value = '';
                    document.getElementById('descripcion_articulo' + editar).value = '';
                    document.getElementById('cantidad_articulo' + editar).value = '';
                    document.getElementById('coste_articulo' + editar).value = '0';
                    document.getElementById('precio_articulo' + editar).value = '';
                    document.getElementById('dto_articulo' + editar).value = '0';
                    document.getElementById('importe_articulo' + editar).value = '';

                    document.getElementById('codigo_articulo' + editar).focus();

                    renderDetalles2(nuevo, response.tabla, response.columna, response.columna2, response.id);
                    setTimeout(function () {
                        // calcularTotales(false);
                    }, 500);
                } else {
                    Swal.fire({
                        title: 'Error al insertar línea.',
                        text: response.message,
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            }
        });
    }

    function renderDetalles2(nuevo, tabla, columna, columna2, id) {
        var editar = "";

        if (!nuevo) {
            editar = "_e";
        }

        $.ajax({
            url: 'detalles/acciones/listar_detalles.php',
            method: 'POST',
            data: {
                "tabla": tabla,
                "columna": columna,
                "columna2": columna2,
                "id": id
            },
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    $('#div_detalle' + editar).empty();
                    $('#div_detalle' + editar).append(response.detalles);
                    setTimeout(function () {
                        // calcularTotales(false);
                        calcularTotalDocumento();
                    }, 500);
                }
            }
        });
    }

    function asignarEventosCalculo(index, subDetalle, llevaDiente) {
        // Buscar la fila correspondiente por el índice
        var $fila;
        if (subDetalle) {
            $fila = $('#div_detalle_sub tr').eq(index);
        } else {
            $fila = $('#div_detalle_e tr').eq(index);
        }

        var detalle;

        if (llevaDiente) {
            // Recoger los datos editados de la fila
            detalle = {
                index: index,
                cod_articulo: $fila.find('td').eq(0).find('input').val(),
                descripcion: $fila.find('td').eq(1).find('input').val(),
                cantidad: $fila.find('td').eq(2).find('input').val(),
                coste: $fila.find('td').eq(4).find('input').val(),
                precio: $fila.find('td').eq(5).find('input').val(),
                descuento: $fila.find('td').eq(6).find('input').val(),
                importe: $fila.find('td').eq(7).find('input').val()
            };
        } else {
            // Recoger los datos editados de la fila
            detalle = {
                index: index,
                cod_articulo: $fila.find('td').eq(0).find('input').val(),
                descripcion: $fila.find('td').eq(1).find('input').val(),
                cantidad: $fila.find('td').eq(2).find('input').val(),
                coste: $fila.find('td').eq(3).find('input').val(),
                precio: $fila.find('td').eq(4).find('input').val(),
                descuento: $fila.find('td').eq(5).find('input').val(),
                importe: $fila.find('td').eq(6).find('input').val()
            };
        }

        // Función para convertir el valor a número
        function parseNumber(value) {
            if (typeof value === 'string') {
                value = value.replace(/\./g, ''); // Eliminar puntos de miles
                value = value.replace(/,/g, '.'); // Reemplazar comas por puntos decimales
            }
            return parseFloat(value) || 0;
        }

        var cantidad = detalle.cantidad;
        var precio = detalle.precio;
        var descuento = detalle.descuento;

        // Calcular importe
        var importe = cantidad * precio;
        if (descuento > 0) {
            importe -= importe * (descuento / 100);
        }

        if (llevaDiente) {
            // Actualizar el campo importe en la fila
            $fila.find('td').eq(7).find('input').val(importe.toFixed(2));
        } else {
            $fila.find('td').eq(6).find('input').val(importe.toFixed(2));
        }
    }

    function saveDetalleEdicion(e, index, idDetalle) {
        e.preventDefault();

        var editar = "_e";
        var $fila = $('#div_detalle' + editar + ' tr').eq(index);
        if ($('#tipo_documento').val() == 'presupuesto') {
            var detalle = {
                cod_articulo: $fila.find('td').eq(0).find('input').val(),
                descripcion: $fila.find('td').eq(1).find('input').val(),
                cantidad: $fila.find('td').eq(2).find('input').val(),
                coste: $fila.find('td').eq(4).find('input').val(),
                precio: $fila.find('td').eq(5).find('input').val(),
                descuento: $fila.find('td').eq(6).find('input').val(),
                importe: $fila.find('td').eq(7).find('input').val()
            };
        } else {
            // Recoger los datos editados de la fila
            var detalle = {
                cod_articulo: $fila.find('td').eq(0).find('input').val(),
                descripcion: $fila.find('td').eq(1).find('input').val(),
                cantidad: $fila.find('td').eq(2).find('input').val(),
                coste: $fila.find('td').eq(3).find('input').val(),
                precio: $fila.find('td').eq(4).find('input').val(),
                descuento: $fila.find('td').eq(5).find('input').val(),
                importe: $fila.find('td').eq(6).find('input').val()
            };
        }


        // Validar campos obligatorios
        if (!detalle.descripcion || !detalle.cantidad || !detalle.precio || !detalle.importe) {
            Swal.fire({
                title: 'Rellene los campos obligatorios',
                icon: 'error',
                confirmButtonText: 'Cerrar'
            });
            return;
        }

        // Enviar los datos al servidor para guardar la edición
        $.ajax({
            type: 'POST',
            url: 'detalles/acciones/editar_detalle.php',
            data: {
                "detalle": JSON.stringify(detalle),
                "tipo": $('#tipo_documento').val(),
                "id_detalle": idDetalle
            },
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    Swal.fire({
                        title: 'Línea editada correctamente.',
                        icon: 'success',
                        confirmButtonText: 'Cerrar'
                    });
                    
                    setTimeout(function () {
                        renderDetalles2(false, response.tabla, response.columna, response.columna2, response.id);
                        // calcularTotales(false);
                        Swal.close();
                    }, 1000);
                } else {
                    Swal.fire({
                        title: 'Error al editar línea.',
                        text: response.message,
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            }
        });
    }
    function calcularTotalDocumento() {
        $.ajax({
            url: 'detalles/acciones/calcular_total_documento.php',
            method: 'POST',
            data: {
                "tipo": $('#tipo_documento').val(),
                "id": $('#id_documento').val(),
                "iva": $('#select-iva_e').val()
            },
            success: function (resp) {
                var response = JSON.parse(resp);

                var totalMateriales = response.total_materiales.toFixed(2);
                var totalDescuentos = response.total_descuentos.toFixed(2);
                var baseImponible = response.base_imponible.toFixed(2);
                var iva = response.iva.toFixed(2);
                var total = response.total.toFixed(2);

                document.getElementById('ma10_e').value = totalMateriales;
                document.getElementById('dto10_e').value = totalDescuentos;
                document.getElementById('base10_e').value = baseImponible;
                document.getElementById('tiva10_e').value = iva;
                document.getElementById('tot10_e').value = total;

                if ($('#tipo_documento').val() === 'albaran') {
                    var recibido = document.getElementById('recibido').value;
                    document.getElementById('cambio').value = (parseFloat(recibido) - parseFloat(total)).toFixed(2);
                }
            }
        });
    }

    function sugerirArticuloPorCodigo(nuevo) {
        if (nuevo) {
            nuevo = "";
        } else {
            nuevo = "_e";
        }
        var codigo = $('#codigo_articulo' + nuevo).val();
        if (codigo) {
            $.ajax({
                url: 'tratamientos/acciones/buscar_tratamientos_por_codigo.php',
                type: 'POST',
                data: {
                    codigo: codigo,
                },
                dataType: 'json',
                success: function (articulos) {
                    //vaciamos primero el div de sugerencias
                    $('#suggestions-list' + nuevo).empty();
                    if (articulos.data.length > 0) {
                        $('#suggestions' + nuevo).show();
                        $('#suggestions-list' + nuevo).empty();
                        articulos.data.forEach(function (articulo) {
                            $('#suggestions-list' + nuevo).append(`
                                    <li class="suggestion-item" data-id="${articulo.id_articulo}" onclick="rellenarDatosDetalle(${articulo.id_articulo},'${nuevo}')">
                                        ${articulo.codigo_articulo} - ${articulo.descripcion1}
                                    </li>
                                `);
                        });
                    }
                }
            });
        } else {
            $('#suggestions' + nuevo).hide();
        }

        $(document).on('click', '.suggestion-item', function () {
            var id_articulo = $(this).data('id');
            $('#select-articulo').val(id_articulo).trigger('change');
            $('#suggestions').hide();
        });
    }

    $(document).on('keypress', '#codigo_articulo, #codigo_articulo_e', function (e) {
        if (e.which == 13) { // Enter key pressed
            e.preventDefault();
            var nuevo = $(this).attr('id').endsWith('_e') ? '_e' : '';
            var firstSuggestion = $('#suggestions-list' + nuevo + ' .suggestion-item').first();
            if (firstSuggestion.length) {
                firstSuggestion.click();
            }
        }
    });

    function rellenarDatosDetalle(idArticulo, editar) {
        $.ajax({
            url: 'tratamientos/acciones/obtener_detalle_tratamiento.php',
            type: 'GET',
            data: {
                id: idArticulo
            },
            dataType: 'json',
            success: function (articulo) {
                if (articulo) {
                    // Asignar los valores a los campos
                    document.getElementById('id_articulo' + editar).value = articulo.id_articulo || '';
                    document.getElementById('codigo_articulo' + editar).value = articulo.codigo_articulo || '';
                    document.getElementById('descripcion_articulo' + editar).value = articulo.descripcion1 || '';
                    document.getElementById('precio_articulo' + editar).value = articulo.pvp1 || '';
                    document.getElementById('dto_articulo' + editar).value = '0';
                }
                $('#suggestions' + editar).hide();
                document.getElementById('cantidad_articulo' + editar).focus();
                document.body.addEventListener("keydown", function (event) {
                    if (event.code === 'Escape' || event.keyCode === 27) {

                        // Establece el foco en el input deseado
                        setTimeout(function () {
                            $('#recibido').focus();
                        }, 55);

                    }

                });
            }
        });
    }

    //FUNCIONES IMPORTAR DATOS
    function modalImportar(tipo) {
        var modal = $('#modal_importar');

        $.ajax({
            url: 'detalles/body_importar.php',
            method: 'POST',
            data: {
                "tipo": tipo
            },
            success: function (response) {
                $('#body_modal_importar').html(response);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function modalImportarLineas(tipo, id) {
        if (id == null) {
            id = $('#id_documento').val();
        }
        var modal = $('#modal_importar');

        $.ajax({
            url: 'detalles/body_importar.php',
            method: 'POST',
            data: {
                "tipo": tipo,
                "id_documento": id
            },
            success: function (response) {
                $('#body_modal_importar').html(response);
                // Mostrar el modal
                modal.modal('show');
            }
        });
    }

    function importarDatos(e) {
        e.preventDefault();
        // Obtener el formulario
        var form = document.getElementById('form_importar_datos');
        // Crear un nuevo objeto FormData
        var formData = new FormData(form);

        $.ajax({
            url: 'detalles/acciones/importar_datos.php',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function (resp) {
                var response = JSON.parse(resp);

                if (response.success) {
                    Swal.fire({
                        title: '¡Importación realizada correctamente!',
                        icon: 'success',
                        confirmButtonText: 'Ok!'
                    });
                    $('#modal_importar').modal('hide');
                    setTimeout(function () {
                        Swal.close();
                        switch (response.tipo) {
                            case 'albaran':
                                if (response.nueva_ventana) {
                                    modalEditarAlbaran(response.id, 'abierto', false);
                                } else {
                                    renderDetalles2(false, 'albaranes_det', 'id_albaran', 'id_albaran_det', response.id);
                                }
                                break;
                            case 'presupuesto':
                                if (response.nueva_ventana) {
                                    modalEditarPresupuesto(response.id, false);
                                } else {
                                    renderDetalles2(false, 'presupuestos_det', 'id_presupuesto', 'id_presupuesto_det', response.id);
                                }
                                break;
                            case 'factura':
                                if (response.nueva_ventana) {
                                    modalEditarFactura(response.id, false);
                                } else {
                                    renderDetalles2(false, 'facturas_det', 'id_factura', 'id_factura_det', response.id);
                                }
                                break;
                        }
                    }, 1000);
                } else {
                    Swal.fire({
                        title: '¡Error!',
                        text: response.message,
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            }
        });
    }

    function modalOdontograma(e, id_detalle, tipo_det) {
        e.preventDefault();
        var modal = $('#modal_odontograma');
        $.ajax({
            url: 'detalles/body_odontograma.php',
            method: 'POST',
            data: {
                "id_detalle": id_detalle,
                "tabla": tipo_det
            },
            success: function (resp) {
                $('#body_modal_odontograma').html(resp);
                modal.modal('show');
            }
        });
    }

    function guardarPiezaOdontograma(e, pieza, id_detalle, tipo_detalle) {
        e.preventDefault();
        $.ajax({
            url: 'detalles/acciones/guardar_pieza_tratamiento.php',
            method: 'POST',
            data: {
                "id_detalle": id_detalle,
                "tabla": tipo_detalle,
                "pieza": pieza
            },
            success: function (resp) {
                response = JSON.parse(resp);
                if (response.success) {
                    modalOdontograma(e, id_detalle, tipo_detalle);
                    id_presupuesto = $('#id_documento').val();
                    //renderizamos los detalles del propuesta de tratamiento para que se vea el cambio en la pieza
                    renderDetalles2(false, 'presupuestos_det', 'id_presupuesto', 'id_presupuesto_det', id_presupuesto);
                } else {
                    Swal.fire({
                        title: 'Error al guardar la pieza',
                        text: response.message,
                        icon: 'error',
                        confirmButtonText: 'Cerrar'
                    });
                }
            }
        });
    }
</script>