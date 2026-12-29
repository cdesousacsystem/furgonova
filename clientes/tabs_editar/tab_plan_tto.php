<?php require_once __DIR__ . '/../../includes/auth_ajax.php';
$sqlPlanesTratamiento = "
	SELECT 
		p.id_plan_tratamiento,
		p.numero_plan_tratamiento,
		p.fecha,
		p.codigo_cliente,
		p.estado
	FROM planes_tratamiento p
	WHERE p.codigo_cliente = ?
	ORDER BY p.fecha DESC, p.numero_plan_tratamiento DESC
	LIMIT 100
";
$stmtPlanesTratamiento = $conex->prepare($sqlPlanesTratamiento);
$stmtPlanesTratamiento->bind_param("s", $idCliente);
$stmtPlanesTratamiento->execute();
$resultadoPlanesTratamiento = $stmtPlanesTratamiento->get_result();
?>
<div class="accordion" id="accordionPlanesTratamiento">
	<div class="accordion-item">
		<h2 class="accordion-header">
			<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePlanesTratamiento" aria-expanded="false" aria-controls="collapsePlanesTratamiento">
				PLANES DE TRATAMIENTO
			</button>
		</h2>
		<div id="collapsePlanesTratamiento" class="accordion-collapse collapse" data-bs-parent="#accordionPlanesTratamiento">
			<div class="accordion-body">
				<div class="container_contactos p-3">
					<div class="mb-2 text-end">
						<button type="button" class="btn btn-sm btn-outline-primary" onclick="actualizarListadoFichaPaciente('planes', this)">
							<i class="fa-solid fa-rotate"></i> Actualizar
						</button>
					</div>
					<table class="table">
						<thead>
						<tr>
							<th scope="col">Plan</th>
							<th scope="col">Fecha</th>
							<th scope="col">Estado</th>
							<th scope="col">Acciones</th>
						</tr>
						</thead>
						<tbody>
						<?php if ($resultadoPlanesTratamiento && $resultadoPlanesTratamiento->num_rows > 0): ?>
							<?php while ($filaPlan = $resultadoPlanesTratamiento->fetch_assoc()): ?>
								<tr>
									<td><?php echo htmlspecialchars($filaPlan['numero_plan_tratamiento']); ?></td>
									<td><?php echo formatearFechaDmy($filaPlan['fecha']); ?></td>
									<td><?php echo htmlspecialchars($filaPlan['estado']); ?></td>
									<td>
											<button class="btn btn-warning" onClick="sessionStorage.setItem('id_plan_tratamiento', '<?php echo $filaPlan['id_plan_tratamiento']; ?>'); window.open('inicio.php?page=planes_tratamiento/listado', '', 'toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes,width=1200,height=800'); sessionStorage.removeItem('id_plan_tratamiento');"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
										<button class="btn btn-primary" onClick="window.open('planes_tratamiento/acciones/imprimir_plan_tratamiento.php?id_plan_tratamiento=<?php echo $filaPlan['id_plan_tratamiento']; ?>&tipo=plan_tratamiento', 'imprimir_plan_tratamiento', 'width=800,height=600,scrollbars=yes');"><i class="fa-solid fa-print"></i> Imprimir</button>
									</td>
								</tr>
							<?php endwhile; ?>
						<?php else: ?>
							<tr>
								<td colspan="5" class="text-center text-muted">No hay planes de tratamiento para este cliente.</td>
							</tr>
						<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>
<?php if (isset($stmtPlanesTratamiento) && $stmtPlanesTratamiento instanceof mysqli_stmt) { $stmtPlanesTratamiento->close(); } ?>
