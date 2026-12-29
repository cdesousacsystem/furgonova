<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
$sqlPropuestasTratamiento = "
	SELECT 
		p.id_propuesta_tratamiento,
		p.numero_propuesta_tratamiento,
		p.fecha,
		p.codigo_cliente,
		p.estado
	FROM propuestas_tratamiento p
	WHERE p.codigo_cliente = ?
	ORDER BY p.fecha DESC, p.numero_propuesta_tratamiento DESC
	LIMIT 100
";
$stmtPropuestasTratamiento = $conex->prepare($sqlPropuestasTratamiento);
$stmtPropuestasTratamiento->bind_param("s", $idCliente);
$stmtPropuestasTratamiento->execute();
$resultadoPropuestasTratamiento = $stmtPropuestasTratamiento->get_result();
?>
<div class="accordion" id="accordionPropuestasTratamiento">
	<div class="accordion-item">
		<h2 class="accordion-header">
			<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePropuestasTratamiento" aria-expanded="false" aria-controls="collapsePropuestasTratamiento">
				PROPUESTAS DE TRATAMIENTO
			</button>
		</h2>
		<div id="collapsePropuestasTratamiento" class="accordion-collapse collapse" data-bs-parent="#accordionPropuestasTratamiento">
			<div class="accordion-body">
				<div class="container_contactos p-3">
					<div class="mb-2 text-end">
						<button type="button" class="btn btn-sm btn-outline-primary" onclick="actualizarListadoFichaPaciente('propuestas', this)">
							<i class="fa-solid fa-rotate"></i> Actualizar
						</button>
						<?php if (comprobarPermiso('crear_propuesta-desde-cliente')): ?>
						<button type="button" class="btn btn-success" onclick="crearPropuestaTratamientoDesdeCliente(<?php echo (int)$idCliente; ?>)">
							<i class="fa-solid fa-plus"></i> Nuevo
						</button>
						<?php endif; ?>
					</div>
					<table class="table">
						<thead>
						<tr>
							<th scope="col">Propuesta</th>
							<th scope="col">Fecha</th>
							<th scope="col">Estado</th>
							<th scope="col">Acciones</th>
						</tr>
						</thead>
						<tbody>
						<?php if ($resultadoPropuestasTratamiento && $resultadoPropuestasTratamiento->num_rows > 0): ?>
							<?php while ($filaPropuesta = $resultadoPropuestasTratamiento->fetch_assoc()): ?>
								<tr>
									<td><?php echo htmlspecialchars($filaPropuesta['numero_propuesta_tratamiento']); ?></td>
									<td><?php echo formatearFechaDmy($filaPropuesta['fecha']); ?></td>
									<td><?php echo htmlspecialchars($filaPropuesta['estado']); ?></td>
									<td>
											<button class="btn btn-warning" onClick="sessionStorage.setItem('id_propuesta_tratamiento', '<?php echo $filaPropuesta['id_propuesta_tratamiento']; ?>'); window.open('inicio.php?page=propuestas_tratamiento/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800'); sessionStorage.removeItem('id_propuesta_tratamiento');"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
										<button class="btn btn-primary" onClick="window.open('propuestas_tratamiento/acciones/imprimir_propuesta_tratamiento.php?id_propuesta_tratamiento=<?php echo $filaPropuesta['id_propuesta_tratamiento']; ?>&tipo=propuestas_tratamiento', 'imprimir_propuesta_tratamiento', 'width=800,height=600,scrollbars=yes');"><i class="fa-solid fa-print"></i> Imprimir</button>
										<button class="btn btn-info" onClick="crearPresupuestoDesdePropuestaCliente(<?php echo (int)$filaPropuesta['id_propuesta_tratamiento']; ?>)"><i class="fa-solid fa-file-invoice-dollar"></i> Presupuesto</button>
									</td>
								</tr>
							<?php endwhile; ?>
						<?php else: ?>
							<tr>
								<td colspan="4" class="text-center text-muted">No hay propuestas de tratamiento para este cliente.</td>
							</tr>
						<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>
<?php if (isset($stmtPropuestasTratamiento) && $stmtPropuestasTratamiento instanceof mysqli_stmt) { $stmtPropuestasTratamiento->close(); } ?>
