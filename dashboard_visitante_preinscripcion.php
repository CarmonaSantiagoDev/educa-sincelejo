<!-- Header Moderno -->
<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 1.5rem; padding: 2.5rem; margin-bottom: 2.5rem; box-shadow: 0 20px 25px -5px rgba(102, 126, 234, 0.2), 0 10px 10px -5px rgba(102, 126, 234, 0.1); position: relative; overflow: hidden;">
    <div style="position: absolute; top: -50%; right: -20%; width: 200px; height: 200px; background: rgba(255,255,255,0.1); border-radius: 50%; filter: blur(40px);"></div>
    <div style="position: absolute; bottom: -30%; left: -10%; width: 150px; height: 150px; background: rgba(255,255,255,0.05); border-radius: 50%; filter: blur(30px);"></div>
    
    <div style="position: relative; z-index: 1;">
        <h3 style="margin: 0 0 1rem 0; font-size: 2.25rem; font-weight: 700; color: white; line-height: 1.2;">
            <i class="fas fa-calendar-check" style="color: rgba(255,255,255,0.9); margin-right: 0.75rem; font-size: 2rem;"></i> 
            Nuevo Agendamiento
        </h3>
        <p style="margin: 0; font-size: 1.125rem; color: rgba(255,255,255,0.9); font-weight: 300;">
            Completa el formulario para solicitar tu visita al colegio
        </p>
    </div>
</div>

<?php
// Usar la nueva lógica de límite de 24 horas
if (!$puedeHacerPreinscripcion): ?>
    <div class="alert alert-error" style="background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%); border: 2px solid #dc2626; border-radius: 1rem; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 10px 15px -3px rgba(220, 38, 38, 0.2);">
        <div style="display: flex; align-items: center; gap: 0.75rem; color: #991b1b; font-weight: 600; font-size: 1.1rem;">
            <i class="fas fa-exclamation-triangle"></i>
            Has alcanzado el límite máximo de 2 agendamientos en 24 horas.
        </div>
    </div>
    <?php if (isset($hoursRemaining)): ?>
    <div class="limit-timer" style="background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border: 2px solid #f59e0b; border-radius: 1rem; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 10px 15px -3px rgba(245, 158, 11, 0.2);">
        <div style="display: flex; align-items: center; gap: 0.75rem; color: #92400e; font-weight: 600; margin-bottom: 0.5rem;">
            <i class="fas fa-clock"></i>
            Próximo agendamiento disponible en:
        </div>
        <div style="font-size: 1.5rem; font-weight: 700; color: #92400e; text-align: center; background: rgba(255,255,255,0.3); padding: 1rem; border-radius: 0.75rem;">
            <?php echo $hoursRemaining; ?> horas y <?php echo $minutesRemaining; ?> minutos
        </div>
    </div>
    <?php endif; ?>
            <button type="button" class="btn-login" style="width: auto; margin-bottom: 2rem; background: linear-gradient(135deg, #cbd5e0 0%, #a0aec0 100%); cursor: not-allowed; padding: 1rem 2rem; border-radius: 1rem; font-weight: 600; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);" disabled>
            <i class="fas fa-ban"></i>
            Límite de Agendamientos Alcanzado
        </button>
<?php else: ?>
    <div style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 2px solid #16a34a; border-radius: 1rem; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 10px 15px -3px rgba(22, 163, 74, 0.2);">
        <div style="display: flex; align-items: center; gap: 0.75rem; color: #166534; font-weight: 600; font-size: 1rem;">
            <i class="fas fa-info-circle"></i>
            Puedes crear hasta 2 agendamientos cada 24 horas. Has usado <?php echo $stats24h['total_24h']; ?> de 2 en las últimas 24 horas.
        </div>
    </div>
    <form id="form-agendamiento-dashboard" enctype="multipart/form-data" style="max-width: 900px; background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%); border: 1px solid #e2e8f0; border-radius: 1.5rem; padding: 2.5rem; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); position: relative; overflow: hidden;">
        <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);"></div>
        
        <h4 style="margin: 0 0 2rem 0; color: #1e293b; font-size: 1.5rem; font-weight: 700; display: flex; align-items: center; gap: 0.75rem;">
            <i class="fas fa-user-graduate" style="color: #667eea;"></i>
            Información del Estudiante
        </h4>
        
        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
            <div class="form-group">
                <label for="nombre-estudiante" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                    <i class="fas fa-user" style="color: #667eea; margin-right: 0.5rem;"></i>
                    Nombre del Estudiante:
                </label>
                <input type="text" id="nombre-estudiante" name="nombre_estudiante" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
            </div>
            <div class="form-group">
                <label for="documento-estudiante" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                    <i class="fas fa-id-card" style="color: #10b981; margin-right: 0.5rem;"></i>
                    Documento de Identidad:
                </label>
                <input type="text" id="documento-estudiante" name="documento_estudiante" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
            </div>
        </div>
        <h4 style="margin: 2rem 0 1.5rem 0; color: #1e293b; font-size: 1.5rem; font-weight: 700; display: flex; align-items: center; gap: 0.75rem;">
            <i class="fas fa-calendar-check" style="color: #10b981;"></i>
            Selección de Colegio y Fecha
        </h4>
        
        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
            <div class="form-group">
                                        <label for="colegio-agendamiento" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                            <i class="fas fa-school" style="color: #10b981; margin-right: 0.5rem;"></i>
                            Colegio de Interés:
                        </label>
                        <select id="colegio-agendamiento" name="colegio_id" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
                    <option value="">Selecciona un colegio</option>
                    <?php foreach (getColegios() as $c): ?>
                        <option value="<?php echo $c['id']; ?>" 
                                data-nombre="<?php echo htmlspecialchars($c['nombre']); ?>"
                                data-tipo="<?php echo htmlspecialchars($c['tipo']); ?>"
                                data-zona="<?php echo htmlspecialchars($c['zona']); ?>"
                                data-jornada="<?php echo htmlspecialchars($c['jornada']); ?>"
                                data-direccion="<?php echo htmlspecialchars($c['direccion']); ?>"
                                data-email="<?php echo htmlspecialchars($c['email'] ?? ''); ?>"
                                data-telefono="<?php echo htmlspecialchars($c['telefono'] ?? ''); ?>"
                                data-imagen="<?php echo htmlspecialchars($c['imagen'] ?? ''); ?>"
                                data-valor-matricula="<?php echo htmlspecialchars($c['valor_matricula'] ?? '0'); ?>"
                                data-costo-mensual="<?php echo htmlspecialchars($c['costo_mensual'] ?? '0'); ?>"
                                data-fecha-inicio="<?php echo htmlspecialchars($c['fecha_inicio_inscripcion'] ?? ''); ?>"
                                data-fecha-fin="<?php echo htmlspecialchars($c['fecha_fin_inscripcion'] ?? ''); ?>"
                                data-inscripciones-activas="<?php echo htmlspecialchars($c['inscripciones_activas'] ?? '0'); ?>">
                            <?php echo htmlspecialchars($c['nombre']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="fecha-visita" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                    <i class="fas fa-calendar" style="color: #667eea; margin-right: 0.5rem;"></i>
                    Fecha de Visita:
                </label>
                <input type="date" id="fecha-visita" name="fecha_visita" required min="<?php echo date('Y-m-d'); ?>" style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
            </div>
        </div>
        
        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
            <div class="form-group">
                <label for="hora-visita" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                    <i class="fas fa-clock" style="color: #f59e0b; margin-right: 0.5rem;"></i>
                    Hora de Visita:
                </label>
                <input type="time" id="hora-visita" name="hora_visita" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
            </div>
            <div class="form-group">
                <label for="grado-interes" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                    <i class="fas fa-graduation-cap" style="color: #16a34a; margin-right: 0.5rem;"></i>
                    Grado de Interés:
                </label>
                <select id="grado-interes" name="grado" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
                    <option value="">Selecciona un grado</option>
                    <option value="Transición">Transición</option>
                    <option value="1">Primer Grado</option>
                    <option value="2">Segundo Grado</option>
                    <option value="3">Tercer Grado</option>
                    <option value="4">Cuarto Grado</option>
                    <option value="5">Quinto Grado</option>
                    <option value="6">Sexto Grado</option>
                    <option value="7">Séptimo Grado</option>
                    <option value="8">Octavo Grado</option>
                    <option value="9">Noveno Grado</option>
                    <option value="10">Décimo Grado</option>
                    <option value="11">Undécimo Grado</option>
                </select>
            </div>
        </div>
        
        <!-- Información del colegio seleccionado -->
        <div id="info-colegio-seleccionado" style="display: none; margin-bottom: 2rem;">
            <div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); border: 2px solid #e2e8f0; border-radius: 1rem; padding: 2rem; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);">
                <div style="display: grid; grid-template-columns: auto 1fr; gap: 2rem; align-items: start;">
                    <!-- Imagen del colegio -->
                    <div id="colegio-imagen-container" style="min-width: 200px; text-align: center;">
                        <div id="colegio-imagen" style="width: 200px; height: 150px; background: #e2e8f0; border-radius: 0.75rem; display: flex; align-items: center; justify-content: center; margin: 0 auto; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                            <i class="fas fa-school" style="font-size: 3rem; color: #64748b;"></i>
                        </div>
                    </div>
                    
                    <!-- Información del colegio -->
                    <div style="flex: 1;">
                        <h3 id="colegio-nombre" style="color: #1e293b; margin: 0 0 1rem 0; font-size: 1.5rem; font-weight: 700; border-bottom: 2px solid #3b82f6; padding-bottom: 0.5rem;"></h3>
                        
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
                            <div style="background: #fff; padding: 0.75rem; border-radius: 0.5rem; border-left: 4px solid #3b82f6;">
                                <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 0.25rem;">Tipo</div>
                                <div id="colegio-tipo" style="font-weight: 600; color: #1e293b;"></div>
                            </div>
                            <div style="background: #fff; padding: 0.75rem; border-radius: 0.5rem; border-left: 4px solid #10b981;">
                                <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 0.25rem;">Zona</div>
                                <div id="colegio-zona" style="font-weight: 600; color: #1e293b;"></div>
                            </div>
                            <div style="background: #fff; padding: 0.75rem; border-radius: 0.5rem; border-left: 4px solid #f59e0b;">
                                <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 0.25rem;">Jornada</div>
                                <div id="colegio-jornada" style="font-weight: 600; color: #1e293b;"></div>
                            </div>
                            <div style="background: #fff; padding: 0.75rem; border-radius: 0.5rem; border-left: 4px solid #8b5cf6;">
                                <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 0.25rem;">Dirección</div>
                                <div id="colegio-direccion" style="font-weight: 600; color: #1e293b; font-size: 0.9rem;"></div>
                            </div>
                        </div>
                        
                        <!-- Información de contacto -->
                        <div id="colegio-contacto" style="display: none; background: #f0f9ff; padding: 1rem; border-radius: 0.5rem; border: 1px solid #0ea5e9; margin-bottom: 1rem;">
                            <h4 style="color: #0c4a6e; margin: 0 0 0.5rem 0; font-size: 1rem;">
                                <i class="fas fa-address-book"></i> Información de Contacto
                            </h4>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.5rem; font-size: 0.9rem;">
                                <div id="colegio-email-container" style="display: none;">
                                    <strong>Email:</strong> <span id="colegio-email"></span>
                                </div>
                                <div id="colegio-telefono-container" style="display: none;">
                                    <strong>Teléfono:</strong> <span id="colegio-telefono"></span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Información de estado de agendamientos -->
                        <div id="colegio-agendamientos" style="display: none; background: #f0fdf4; padding: 1rem; border-radius: 0.5rem; border: 1px solid #10b981; margin-bottom: 1rem;">
                            <h4 style="color: #065f46; margin: 0 0 0.5rem 0; font-size: 1rem;">
                                <i class="fas fa-calendar-check"></i> Estado de Agendamientos
                            </h4>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.5rem; font-size: 0.9rem;">
                                <div><strong>Estado:</strong> <span id="colegio-estado-agendamientos"></span></div>
                                <div><strong>Disponibilidad:</strong> <span id="colegio-disponibilidad"></span></div>
                            </div>
                        </div>
                        
                        <!-- Información de costos para colegios privados -->
                        <div id="colegio-costos" style="display: none; background: #fef3c7; padding: 1rem; border-radius: 0.5rem; border: 1px solid #f59e0b;">
                            <h4 style="color: #92400e; margin: 0 0 0.5rem 0; font-size: 1rem;">
                                <i class="fas fa-dollar-sign"></i> Información de Costos
                            </h4>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.5rem; font-size: 0.9rem;">
                                <div id="colegio-matricula-container" style="display: none;">
                                    <strong>Matrícula:</strong> <span id="colegio-matricula"></span>
                                </div>
                                <div id="colegio-mensualidad-container" style="display: none;">
                                    <strong>Mensualidad:</strong> <span id="colegio-mensualidad"></span>
                                </div>
                            </div>
                            <div style="margin-top: 0.5rem; font-size: 0.8rem; color: #92400e; font-style: italic;">
                                <i class="fas fa-info-circle"></i> Ten en cuenta que este colegio requiere pago de matrícula y/o mensualidad.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <h4 style="margin: 2rem 0 1.5rem 0; color: #1e293b; font-size: 1.5rem; font-weight: 700; display: flex; align-items: center; gap: 0.75rem;">
            <i class="fas fa-users" style="color: #8b5cf6;"></i>
            Información del Acudiente
        </h4>
        
        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
            <div class="form-group">
                <label for="grado-preinscripcion" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                    <i class="fas fa-graduation-cap" style="color: #8b5cf6; margin-right: 0.5rem;"></i>
                    Grado:
                </label>
                <select id="grado-preinscripcion" name="grado" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
                    <option value="">Primero selecciona una etapa</option>
                </select>
            </div>
            <div class="form-group">
                <label for="nombre-acudiente" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                    <i class="fas fa-user" style="color: #667eea; margin-right: 0.5rem;"></i>
                    Nombre del Acudiente:
                </label>
                <input type="text" id="nombre-acudiente" name="nombre_acudiente" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
            </div>
        </div>
        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
            <div class="form-group">
                <label for="telefono-acudiente" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                    <i class="fas fa-phone" style="color: #10b981; margin-right: 0.5rem;"></i>
                    Teléfono del Acudiente:
                </label>
                <input type="tel" id="telefono-acudiente" name="telefono_acudiente" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
            </div>
            <div class="form-group">
                <label for="email-acudiente" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                    <i class="fas fa-envelope" style="color: #f59e0b; margin-right: 0.5rem;"></i>
                    Correo Electrónico:
                </label>
                <input type="email" id="email-acudiente" name="email_acudiente" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
            </div>
        </div>
        <div class="form-group" style="margin-bottom: 1.5rem;">
            <label for="direccion" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                <i class="fas fa-map-marker-alt" style="color: #dc2626; margin-right: 0.5rem;"></i>
                Dirección:
            </label>
            <input type="text" id="direccion" name="direccion" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
        </div>
        <h4 style="margin: 2rem 0 1.5rem 0; color: #1e293b; font-size: 1.5rem; font-weight: 700; display: flex; align-items: center; gap: 0.75rem;">
            <i class="fas fa-file-upload" style="color: #dc2626;"></i>
            Documentos y Observaciones
        </h4>
        
        <div class="form-group" style="margin-bottom: 1.5rem;">
            <label for="documentos" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                <i class="fas fa-file-upload" style="color: #dc2626; margin-right: 0.5rem;"></i>
                Documentos (PDF, JPG, PNG):
            </label>
            <input type="file" id="documentos" name="documentos[]" multiple accept=".pdf,.jpg,.jpeg,.png" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
            <small style="display: block; margin-top: 0.5rem; color: #64748b; font-size: 0.875rem; line-height: 1.5;">
                <i class="fas fa-info-circle" style="color: #667eea; margin-right: 0.5rem;"></i>
                Sube los siguientes documentos: (copía de la cédula del acudiente, copia de cédula o tarjeta de identidad del estudiante, carnet de vacunas, certificados, sisben, etc.
                Observación: adjuntar en un solo archivo preferiblemente pdf)
            </small>
        </div>
        <div class="form-group" style="margin-bottom: 2rem;">
            <label for="observaciones" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                <i class="fas fa-comment" style="color: #f59e0b; margin-right: 0.5rem;"></i>
                Observaciones:
            </label>
            <textarea id="observaciones" name="observaciones" rows="4" style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); resize: vertical;"></textarea>
        </div>
        <div style="display: flex; gap: 1rem; margin-top: 2rem;">
            <button type="submit" class="btn-login" style="flex: 1; padding: 1rem 2rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 1rem; font-weight: 600; font-size: 1.1rem; cursor: pointer; box-shadow: 0 10px 15px -3px rgba(102, 126, 234, 0.3); transition: transform 0.3s ease; display: flex; align-items: center; justify-content: center; gap: 0.75rem;">
                <i class="fas fa-paper-plane"></i>
                Enviar Preinscripción
            </button>
        </div>
                            <div id="agendamiento-msg" style="margin-top: 1rem;"></div>
    </form>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Limpiar todos los campos del formulario al cargar la página
    function limpiarFormulario() {
        const form = document.getElementById('form-preinscripcion-dashboard');
        if (form) {
            form.reset();
            
            // Limpiar campos específicos que podrían tener valores por defecto
            const campos = [
                'nombre-estudiante',
                'documento-estudiante',
                'nombre-acudiente',
                'telefono-acudiente',
                'email-acudiente',
                'direccion',
                'observaciones'
            ];
            
            campos.forEach(campoId => {
                const campo = document.getElementById(campoId);
                if (campo) {
                    campo.value = '';
                }
            });
            
            // Limpiar selects
            const selects = [
                'colegio-preinscripcion',
                'etapa-preinscripcion',
                'grado-preinscripcion'
            ];
            
            selects.forEach(selectId => {
                const select = document.getElementById(selectId);
                if (select) {
                    select.selectedIndex = 0;
                }
            });
            
            // Ocultar información del colegio
            const infoColegio = document.getElementById('info-colegio-seleccionado');
            if (infoColegio) {
                infoColegio.style.display = 'none';
            }
        }
    }
    
    // Ejecutar limpieza al cargar la página
    limpiarFormulario();
    
    // Configuración de grados por etapa
    const gradosPorEtapa = {
        'Preescolar': ['Transición', '1'],
        'Primaria': ['2', '3', '4', '5', '6'],
        'Secundaria': ['7', '8', '9', '10', '11']
    };

            // Event listener para mostrar información del colegio seleccionado
        document.getElementById('colegio-agendamiento').addEventListener('change', mostrarInfoColegio);
        
        // Función para mostrar información del colegio seleccionado
        function mostrarInfoColegio() {
            const select = document.getElementById('colegio-agendamiento');
        const option = select.options[select.selectedIndex];
        const infoContainer = document.getElementById('info-colegio-seleccionado');
        
        if (select.value === '') {
            infoContainer.style.display = 'none';
            return;
        }
        
        // Obtener datos del colegio
        const nombre = option.dataset.nombre;
        const tipo = option.dataset.tipo;
        const zona = option.dataset.zona;
        const jornada = option.dataset.jornada;
        const direccion = option.dataset.direccion;
        const email = option.dataset.email;
        const telefono = option.dataset.telefono;
        const imagen = option.dataset.imagen;
        const valorMatricula = parseFloat(option.dataset.valorMatricula);
        const costoMensual = parseFloat(option.dataset.costoMensual);
        const fechaInicio = option.dataset.fechaInicio;
        const fechaFin = option.dataset.fechaFin;
        const inscripcionesActivas = option.dataset.inscripcionesActivas === '1';
        
        // Actualizar información básica
        document.getElementById('colegio-nombre').textContent = nombre;
        document.getElementById('colegio-tipo').textContent = tipo.charAt(0).toUpperCase() + tipo.slice(1);
        document.getElementById('colegio-zona').textContent = zona.charAt(0).toUpperCase() + zona.slice(1);
        document.getElementById('colegio-jornada').textContent = jornada.charAt(0).toUpperCase() + jornada.slice(1);
        document.getElementById('colegio-direccion').textContent = direccion;
        
        // Actualizar imagen
        const imagenContainer = document.getElementById('colegio-imagen');
        if (imagen && imagen.trim() !== '') {
            imagenContainer.innerHTML = `<img src="${imagen}" alt="${nombre}" style="width: 100%; height: 100%; object-fit: cover; border-radius: 0.75rem;">`;
        } else {
            imagenContainer.innerHTML = '<i class="fas fa-school" style="font-size: 3rem; color: #64748b;"></i>';
        }
        
        // Mostrar información de contacto si está disponible
        const contactoContainer = document.getElementById('colegio-contacto');
        const emailContainer = document.getElementById('colegio-email-container');
        const telefonoContainer = document.getElementById('colegio-telefono-container');
        
        if (email || telefono) {
            contactoContainer.style.display = 'block';
            
            if (email && email.trim() !== '') {
                emailContainer.style.display = 'block';
                document.getElementById('colegio-email').textContent = email;
            } else {
                emailContainer.style.display = 'none';
            }
            
            if (telefono && telefono.trim() !== '') {
                telefonoContainer.style.display = 'block';
                document.getElementById('colegio-telefono').textContent = telefono;
            } else {
                telefonoContainer.style.display = 'none';
            }
        } else {
            contactoContainer.style.display = 'none';
        }
        
        // Mostrar información de agendamientos si está disponible
        const agendamientosContainer = document.getElementById('colegio-agendamientos');
        const agendamientosActivos = option.dataset.agendamientosActivos === '1';
        
        if (agendamientosContainer) {
            agendamientosContainer.style.display = 'block';
            
            if (agendamientosActivos) {
                document.getElementById('colegio-estado-agendamientos').textContent = 'Habilitados';
                document.getElementById('colegio-estado-agendamientos').style.color = '#16a34a';
                document.getElementById('colegio-disponibilidad').textContent = 'Puedes solicitar una visita';
                document.getElementById('colegio-disponibilidad').style.color = '#16a34a';
            } else {
                document.getElementById('colegio-estado-agendamientos').textContent = 'Deshabilitados';
                document.getElementById('colegio-estado-agendamientos').style.color = '#dc2626';
                document.getElementById('colegio-disponibilidad').textContent = 'Los agendamientos están temporalmente deshabilitados';
                document.getElementById('colegio-disponibilidad').style.color = '#dc2626';
            }
        }
        
        // Mostrar información de costos para colegios privados
        const costosContainer = document.getElementById('colegio-costos');
        const matriculaContainer = document.getElementById('colegio-matricula-container');
        const mensualidadContainer = document.getElementById('colegio-mensualidad-container');
        
        if (tipo === 'privado' && (valorMatricula > 0 || costoMensual > 0)) {
            costosContainer.style.display = 'block';
            
            if (valorMatricula > 0) {
                matriculaContainer.style.display = 'block';
                document.getElementById('colegio-matricula').textContent = `$${valorMatricula.toLocaleString('es-CO')}`;
            } else {
                matriculaContainer.style.display = 'none';
            }
            
            if (costoMensual > 0) {
                mensualidadContainer.style.display = 'block';
                document.getElementById('colegio-mensualidad').textContent = `$${costoMensual.toLocaleString('es-CO')}`;
            } else {
                mensualidadContainer.style.display = 'none';
            }
        } else {
            costosContainer.style.display = 'none';
        }
        
        // Mostrar el contenedor con animación
        infoContainer.style.display = 'block';
        infoContainer.style.opacity = '0';
        infoContainer.style.transform = 'translateY(-10px)';
        
        setTimeout(() => {
            infoContainer.style.transition = 'all 0.3s ease';
            infoContainer.style.opacity = '1';
            infoContainer.style.transform = 'translateY(0)';
        }, 10);
    }

    // Manejo del formulario de agendamiento
    document.getElementById('form-agendamiento-dashboard').addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const msgDiv = document.getElementById('agendamiento-msg');
        
        console.log('Enviando agendamiento desde dashboard...');
        console.log('FormData:', formData);
        
        // Mostrar loader con animación
        msgDiv.innerHTML = `
            <div style="color: #059669; text-align: center; font-size: 1.1rem; font-weight: 600; padding: 2rem;">
                <div style="margin-bottom: 1rem;">
                    <div class="loader-spinner" style="display: inline-block; width: 40px; height: 40px; border: 4px solid #e5e7eb; border-top: 4px solid #059669; border-radius: 50%; animation: spin 1s linear infinite;"></div>
                </div>
                Enviando solicitud de agendamiento...
            </div>
            <style>
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
            </style>
        `;
        
        try {
            // Intentar diferentes rutas para la API
            let apiUrl;
            const possibleUrls = [
                './api/agendamientos.php',
                '../api/agendamientos.php',
                '/matriculas/api/agendamientos.php',
                window.location.origin + '/matriculas/api/agendamientos.php'
            ];
            
            console.log('URLs posibles:', possibleUrls);
            
            // Usar la primera URL por defecto
            apiUrl = possibleUrls[0];
            
            console.log('URL de la API seleccionada:', apiUrl);
            
            const response = await fetch(apiUrl, {
                method: 'POST',
                body: formData
            });
            
            console.log('Respuesta recibida:', response.status, response.statusText);
            console.log('Headers:', response.headers);
            
            // Verificar si la respuesta es exitosa
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            // Intentar parsear la respuesta JSON
            let data;
            try {
                data = await response.json();
            } catch (jsonError) {
                console.error('Error parsing JSON:', jsonError);
                throw new Error('Respuesta del servidor no válida');
            }
            
            if (data.success) {
                // Mostrar mensaje de éxito
                msgDiv.innerHTML = `
                    <div style="color: #059669; background: #d1fae5; padding: 2rem; border-radius: 0.5rem; border: 1px solid #10b981; text-align: center; font-size: 1.1rem; font-weight: 600; box-shadow: 0 4px 6px rgba(5, 150, 105, 0.1);">
                        <div style="font-size: 3rem; margin-bottom: 1rem;">✅</div>
                        <div style="margin-bottom: 0.5rem;">¡Agendamiento solicitado exitosamente!</div>
                        <div style="font-size: 0.9rem; color: #065f46; font-weight: normal;">La página se recargará automáticamente...</div>
                    </div>
                `;
                
                // Resetear formulario
                this.reset();
                
                // Recargar página después de 2 segundos
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            } else {
                // Mostrar error específico del servidor
                const errorMessage = data.message || 'Error al enviar el agendamiento';
                msgDiv.innerHTML = `
                    <div style="color: #dc2626; background: #fee2e2; padding: 1.5rem; border-radius: 0.5rem; border: 1px solid #ef4444; text-align: center;">
                        <div style="font-size: 2rem; margin-bottom: 0.5rem;">⚠️</div>
                        <div style="font-weight: 600; margin-bottom: 0.5rem;">Error en el Agendamiento</div>
                        <div style="font-size: 0.9rem;">${errorMessage}</div>
                        <div style="margin-top: 1rem; font-size: 0.8rem; color: #991b1b;">
                            Verifica los datos e intenta nuevamente
                        </div>
                    </div>
                `;
            }
        } catch (error) {
            console.error('Error completo:', error);
            console.error('Tipo de error:', error.name);
            console.error('Mensaje de error:', error.message);
            console.error('Stack trace:', error.stack);
            
            // Determinar el tipo de error y mostrar mensaje apropiado
            let errorMessage = 'Error de conexión. Intenta nuevamente.';
            
            if (error.message.includes('HTTP error! status: 500')) {
                errorMessage = 'Error interno del servidor. Contacta al administrador.';
            } else if (error.message.includes('HTTP error! status: 404')) {
                errorMessage = 'Servicio no encontrado. Verifica la conexión.';
            } else if (error.message.includes('Failed to fetch')) {
                errorMessage = 'No se pudo conectar con el servidor. Verifica tu conexión a internet.';
            } else if (error.message.includes('Respuesta del servidor no válida')) {
                errorMessage = 'Error en la respuesta del servidor. Intenta nuevamente.';
            } else if (error.name === 'TypeError' && error.message.includes('fetch')) {
                errorMessage = 'Error de red. Verifica tu conexión a internet.';
            } else if (error.name === 'SyntaxError') {
                errorMessage = 'Error en el formato de respuesta del servidor.';
            }
            
            msgDiv.innerHTML = `
                <div style="color: #dc2626; background: #fee2e2; padding: 1.5rem; border-radius: 0.5rem; border: 1px solid #ef4444; text-align: center;">
                    <div style="font-size: 2rem; margin-bottom: 0.5rem;">🔌</div>
                    <div style="font-weight: 600; margin-bottom: 0.5rem;">Error de Conexión</div>
                    <div style="font-size: 0.9rem;">${errorMessage}</div>
                    <div style="margin-top: 1rem; font-size: 0.8rem; color: #991b1b;">
                        Si el problema persiste, contacta al soporte técnico
                    </div>
                </div>
            `;
        }
    });
});
</script> 