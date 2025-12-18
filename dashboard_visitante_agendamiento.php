<!-- Header Moderno -->
<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 1.5rem; padding: 2.5rem; margin-bottom: 2.5rem; box-shadow: 0 20px 25px -5px rgba(102, 126, 234, 0.2), 0 10px 10px -5px rgba(102, 126, 234, 0.1); position: relative; overflow: hidden;">
    <div style="position: absolute; top: -50%; right: -20%; width: 200px; height: 200px; background: rgba(255,255,255,0.1); border-radius: 50%; filter: blur(40px);"></div>
    <div style="position: absolute; bottom: -30%; left: -10%; width: 150px; height: 150px; background: rgba(255,255,255,0.05); border-radius: 50%; filter: blur(30px);"></div>
    
    <div style="position: relative; z-index: 1;">
        <h3 style="margin: 0 0 1rem 0; font-size: 2.25rem; font-weight: 700; color: white; line-height: 1.2;">
            <i class="fas fa-calendar-plus" style="color: rgba(255,255,255,0.9); margin-right: 0.75rem; font-size: 2rem;"></i> 
            Nuevo Agendamiento
        </h3>
        <p style="margin: 0; font-size: 1.125rem; color: rgba(255,255,255,0.9); font-weight: 300;">
            Completa el formulario para agendar tu visita al colegio
        </p>
    </div>
</div>

<?php
// Usar la nueva lógica de límite de 24 horas
if (!$puedeHacerAgendamiento): ?>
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
            <i class="fas fa-school" style="color: #10b981;"></i>
            Selección de Colegio y Etapa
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
                <label for="etapa-agendamiento" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                    <i class="fas fa-graduation-cap" style="color: #f59e0b; margin-right: 0.5rem;"></i>
                    Etapa:
                </label>
                <select id="etapa-agendamiento" name="etapa" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
                    <option value="">Selecciona una etapa</option>
                    <option value="Preescolar">Preescolar</option>
                    <option value="Primaria">Primaria</option>
                    <option value="Secundaria">Secundaria</option>
                </select>
            </div>
        </div>

        <!-- Información del colegio seleccionado -->
        <div id="info-colegio-seleccionado" style="border: 1px solid #e2e8f0; border-radius: 1rem; padding: 1.5rem; margin-bottom: 1.5rem; display: none; max-width: 900px; background: #f8fafc;">
            <h4 style="font-weight: 700; color: #1e293b; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="fas fa-school" style="color: #667eea;"></i>
                Información del Colegio Seleccionado
            </h4>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem;">
                <div>
                    <p style="margin: 0.5rem 0;"><strong>Nombre:</strong> <span id="colegio-nombre" style="font-weight: 500;"></span></p>
                    <p style="margin: 0.5rem 0;"><strong>Tipo:</strong> <span id="colegio-tipo" style="text-transform: capitalize;"></span></p>
                    <p style="margin: 0.5rem 0;"><strong>Zona:</strong> <span id="colegio-zona" style="text-transform: capitalize;"></span></p>
                    <p style="margin: 0.5rem 0;"><strong>Jornada:</strong> <span id="colegio-jornada" style="text-transform: capitalize;"></span></p>
                    <p style="margin: 0.5rem 0;"><strong>Dirección:</strong> <span id="colegio-direccion"></span></p>
                </div>
                <div>
                    <p style="margin: 0.5rem 0;"><strong>Email:</strong> <span id="colegio-email"></span></p>
                    <p style="margin: 0.5rem 0;"><strong>Teléfono:</strong> <span id="colegio-telefono"></span></p>
                    <p style="margin: 0.5rem 0;"><strong>Valor Matrícula:</strong> $<span id="colegio-valor-matricula"></span></p>
                    <p style="margin: 0.5rem 0;"><strong>Costo Mensual:</strong> $<span id="colegio-costo-mensual"></span></p>
                </div>
                <div>
                    <p style="margin: 0.5rem 0;"><strong>Inscripciones:</strong> <span id="colegio-inscripciones-activas" style="font-weight: 500;"></span></p>
                    <p style="margin: 0.5rem 0;"><strong>Inicio:</strong> <span id="colegio-fecha-inicio"></span></p>
                    <p style="margin: 0.5rem 0;"><strong>Fin:</strong> <span id="colegio-fecha-fin"></span></p>
                </div>
            </div>
        </div>

        <script>
        document.getElementById('colegio-agendamiento').addEventListener('change', function() {
            const select = this;
            const selectedOption = select.options[select.selectedIndex];
            const infoDiv = document.getElementById('info-colegio-seleccionado');
            
            if (selectedOption.value) {
                const nombre = selectedOption.getAttribute('data-nombre');
                const tipo = selectedOption.getAttribute('data-tipo');
                const zona = selectedOption.getAttribute('data-zona');
                const jornada = selectedOption.getAttribute('data-jornada');
                const direccion = selectedOption.getAttribute('data-direccion');
                const email = selectedOption.getAttribute('data-email');
                const telefono = selectedOption.getAttribute('data-telefono');
                const valorMatricula = selectedOption.getAttribute('data-valor-matricula');
                const costoMensual = selectedOption.getAttribute('data-costo-mensual');
                const fechaInicio = selectedOption.getAttribute('data-fecha-inicio');
                const fechaFin = selectedOption.getAttribute('data-fecha-fin');
                const inscripcionesActivas = selectedOption.getAttribute('data-inscripciones-activas');
                // Formatear fechas si existen
                const fechaInicioFormateada = fechaInicio ? new Date(fechaInicio).toLocaleDateString('es-ES') : 'No definida';
                const fechaFinFormateada = fechaFin ? new Date(fechaFin).toLocaleDateString('es-ES') : 'No definida';
                const estadoInscripciones = inscripcionesActivas === '1' ? 'Activas' : 'Inactivas';

                document.getElementById('colegio-nombre').textContent = nombre || 'No disponible';
                document.getElementById('colegio-tipo').textContent = tipo || 'No disponible';
                document.getElementById('colegio-zona').textContent = zona || 'No disponible';
                document.getElementById('colegio-jornada').textContent = jornada || 'No disponible';
                document.getElementById('colegio-direccion').textContent = direccion || 'No disponible';
                document.getElementById('colegio-email').textContent = email || 'No disponible';
                document.getElementById('colegio-telefono').textContent = telefono || 'No disponible';
                document.getElementById('colegio-valor-matricula').textContent = valorMatricula ? parseInt(valorMatricula).toLocaleString() : '0';
                document.getElementById('colegio-costo-mensual').textContent = costoMensual ? parseInt(costoMensual).toLocaleString() : '0';
                document.getElementById('colegio-fecha-inicio').textContent = fechaInicioFormateada;
                document.getElementById('colegio-fecha-fin').textContent = fechaFinFormateada;
                document.getElementById('colegio-inscripciones-activas').textContent = estadoInscripciones;

                infoDiv.style.display = 'block';
            } else {
                infoDiv.style.display = 'none';
            }
        });
        </script>

        <h4 style="margin: 2rem 0 1.5rem 0; color: #1e293b; font-size: 1.5rem; font-weight: 700; display: flex; align-items: center; gap: 0.75rem;">
            <i class="fas fa-users" style="color: #8b5cf6;"></i>
            Información del Acudiente
        </h4>
        
        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
            <div class="form-group">
                <label for="grado-agendamiento" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                    <i class="fas fa-graduation-cap" style="color: #8b5cf6; margin-right: 0.5rem;"></i>
                    Grado:
                </label>
                <select id="grado-agendamiento" name="grado" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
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
            <i class="fas fa-calendar-day" style="color: #dc2626;"></i>
            Fecha y Hora de Visita
        </h4>
        
        <div class="form-row" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
            <div class="form-group">
                <label for="fecha-visita" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                    <i class="fas fa-calendar" style="color: #667eea; margin-right: 0.5rem;"></i>
                    Fecha de Visita:
                </label>
                <input type="date" id="fecha-visita" name="fecha_visita" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
            </div>
            <div class="form-group">
                <label for="hora-visita" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                    <i class="fas fa-clock" style="color: #10b981; margin-right: 0.5rem;"></i>
                    Hora de Visita:
                </label>
                <input type="time" id="hora-visita" name="hora_visita" required style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
            </div>
        </div>
        
        <div class="form-group" style="margin-bottom: 2rem;">
            <label for="observaciones" style="display: block; margin-bottom: 0.75rem; font-weight: 600; color: #374151; font-size: 0.95rem;">
                <i class="fas fa-comment" style="color: #f59e0b; margin-right: 0.5rem;"></i>
                Observaciones:
            </label>
            <textarea id="observaciones" name="observaciones" rows="4" style="width: 100%; padding: 1rem 1.25rem; border-radius: 1rem; border: 2px solid #e2e8f0; font-size: 1rem; background: #fff; outline: none; transition: all 0.3s ease; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1); resize: vertical;" placeholder="Describe el motivo de tu visita, horarios preferidos, etc."></textarea>
        </div>
        
        <div style="display: flex; gap: 1rem; margin-top: 2rem;">
            <button type="submit" class="btn-login" style="flex: 1; padding: 1rem 2rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 1rem; font-weight: 600; font-size: 1.1rem; cursor: pointer; box-shadow: 0 10px 15px -3px rgba(102, 126, 234, 0.3); transition: transform 0.3s ease; display: flex; align-items: center; justify-content: center; gap: 0.75rem;">
                <i class="fas fa-calendar-plus"></i>
                Agendar Visita
            </button>
        </div>
        <div id="agendamiento-msg" style="margin-top: 1rem;"></div>
    </form>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Configuración de grados por etapa
    const gradosPorEtapa = {
        'Preescolar': ['Transición', '1'],
        'Primaria': ['2', '3', '4', '5', '6'],
        'Secundaria': ['7', '8', '9', '10', '11']
    };

    function actualizarGradosAgendamiento() {
        const etapa = document.getElementById('etapa-agendamiento').value;
        const gradoSelect = document.getElementById('grado-agendamiento');
        gradoSelect.innerHTML = '<option value="">Selecciona un grado</option>';
        if (gradosPorEtapa[etapa]) {
            gradosPorEtapa[etapa].forEach(grado => {
                const option = document.createElement('option');
                option.value = grado;
                option.textContent = (grado === 'Transición') ? 'Transición' : `Grado ${grado}`;
                gradoSelect.appendChild(option);
            });
        }
    }

    // Event listener para actualizar grados cuando cambie la etapa
    document.getElementById('etapa-agendamiento').addEventListener('change', actualizarGradosAgendamiento);
    
    // Manejo del formulario de agendamiento
    document.getElementById('form-agendamiento-dashboard').addEventListener('submit', async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const msgDiv = document.getElementById('agendamiento-msg');
        
        console.log('Enviando agendamiento desde dashboard...');
        
        // Mostrar loader
        msgDiv.innerHTML = `
            <div style="color: #059669; text-align: center; font-size: 1.1rem; font-weight: 600; padding: 2rem;">
                <div style="margin-bottom: 1rem;">
                    <div class="loader-spinner" style="display: inline-block; width: 40px; height: 40px; border: 4px solid #e5e7eb; border-top: 4px solid #059669; border-radius: 50%; animation: spin 1s linear infinite;"></div>
                </div>
                Enviando agendamiento...
            </div>
            <style>
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
            </style>
        `;
        
        try {
            // Asegurar que colegio_id viaje (por si el name cambia)
            const selColegio = document.getElementById('colegio-agendamiento');
            if (selColegio && !formData.get('colegio_id')) {
                formData.set('colegio_id', selColegio.value || '');
            }

            const apiUrl = './api/agendar.php';
            const response = await fetch(apiUrl, { method: 'POST', body: formData });
            const raw = await response.text();
            let data = null;
            try { data = JSON.parse(raw); } catch (_) {}

            if (response.ok && data && data.success) {
                // Actualizar UI del dashboard si está presente
                try {
                    const pre24hCountEl = document.getElementById('pre24h-count');
                    const agend24hLeft = document.getElementById('agend24h-left');
                    const userTotal = document.getElementById('user-agendamientos-total');

                    // Actualizar contadores 24h
                    if (pre24hCountEl) {
                        const usados = parseInt(pre24hCountEl.textContent || '0', 10) + 1;
                        pre24hCountEl.textContent = usados;
                        if (agend24hLeft) agend24hLeft.textContent = Math.max(0, 2 - usados);

                        // Deshabilitar botón si llegó a 0 disponibles
                        if (2 - usados <= 0) {
                            const submitBtn = document.querySelector('#form-agendamiento-dashboard button[type="submit"]');
                            if (submitBtn) {
                                submitBtn.disabled = true;
                                submitBtn.style.opacity = '0.6';
                                submitBtn.style.cursor = 'not-allowed';
                                submitBtn.innerHTML = '<i class="fas fa-ban"></i> Límite alcanzado';
                            }
                        }
                    }

                    // Actualizar total del usuario
                    if (userTotal) {
                        const tot = parseInt(userTotal.textContent || '0', 10) + 1;
                        userTotal.textContent = tot;
                    }

                    // Ocultar estado vacío y agregar nueva tarjeta a la lista
                    const empty = document.getElementById('agendamientos-empty');
                    if (empty) empty.style.display = 'none';

                    const list = document.getElementById('agendamientos-list');
                    if (list) {
                        const nombreEst = formData.get('nombre_estudiante') || '';
                        const colegioSel = document.getElementById('colegio-agendamiento');
                        const colegioNombre = colegioSel ? (colegioSel.options[colegioSel.selectedIndex]?.text || '') : '';
                        const grado = formData.get('grado') || '';
                        const documento = formData.get('documento_estudiante') || '';
                        const telefono = formData.get('telefono_acudiente') || '';
                        const fechaVisita = formData.get('fecha_visita') || '';
                        const horaVisita = formData.get('hora_visita') || '';

                        const card = document.createElement('div');
                        card.className = 'agendamiento-card';
                        card.style.background = 'linear-gradient(135deg, #ffffff 0%, #f8fafc 100%)';
                        card.style.border = '1px solid #e2e8f0';
                        card.style.borderRadius = '1.5rem';
                        card.style.padding = '2rem';
                        card.style.boxShadow = '0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04)';
                        card.style.position = 'relative';
                        card.style.overflow = 'hidden';
                        card.innerHTML = `
                            <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);"></div>
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem;">
                                <div style="flex: 1;">
                                    <div style="display: flex; align-items: center; gap: 1.5rem; margin-bottom: 0.75rem;">
                                        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; box-shadow: 0 10px 15px -3px rgba(102, 126, 234, 0.3);">
                                            <i class="fas fa-user-graduate"></i>
                                        </div>
                                        <div>
                                            <h4 style="margin: 0 0 0.5rem 0; color: #1e293b; font-size: 1.25rem; font-weight: 700;">${nombreEst}</h4>
                                            <div style="color: #64748b; font-size: 1rem; display: flex; align-items: center; gap: 0.75rem; font-weight: 500;">
                                                <i class="fas fa-school"></i>
                                                ${colegioNombre}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div style="background: #fef3c7; color: #92400e; padding: 0.75rem 1.5rem; border-radius: 2rem; font-size: 0.875rem; font-weight: 600; display: flex; align-items: center; gap: 0.75rem; border: 1px solid #92400e; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                                    <i class="fas fa-clock"></i>
                                    Pendiente
                                </div>
                            </div>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                                <div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 1rem; border-radius: 1rem; border-left: 4px solid #667eea; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);">
                                    <div style="font-size: 0.875rem; color: #64748b; margin-bottom: 0.5rem; font-weight: 600;">Grado</div>
                                    <div style="font-weight: 700; color: #1e293b; font-size: 1.1rem;">${grado}</div>
                                </div>
                                <div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 1rem; border-radius: 1rem; border-left: 4px solid #10b981; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);">
                                    <div style="font-size: 0.875rem; color: #64748b; margin-bottom: 0.5rem; font-weight: 600;">Documento</div>
                                    <div style="font-weight: 700; color: #1e293b; font-size: 1.1rem;">${documento}</div>
                                </div>
                                <div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 1rem; border-radius: 1rem; border-left: 4px solid #8b5cf6; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);">
                                    <div style="font-size: 0.875rem; color: #64748b; margin-bottom: 0.5rem; font-weight: 600;">Teléfono</div>
                                    <div style="font-weight: 700; color: #1e293b; font-size: 1.1rem;">${telefono}</div>
                                </div>
                            </div>
                            <div style="background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); padding: 1.5rem; border-radius: 1rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.5rem; font-size: 1rem; color: #64748b; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);">
                                <div style="display: flex; align-items: center; gap: 0.75rem; font-weight: 600;">
                                    <i class="fas fa-calendar-plus" style="color: #667eea;"></i>
                                    <strong>Solicitado:</strong> ahora
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.75rem; font-weight: 600;">
                                    <i class="fas fa-calendar-day" style="color: #8b5cf6;"></i>
                                    <strong>Fecha Visita:</strong> ${fechaVisita}
                                </div>
                                <div style="display: flex; align-items: center; gap: 0.75rem; font-weight: 600;">
                                    <i class="fas fa-clock" style="color: #f59e0b;"></i>
                                    <strong>Hora Visita:</strong> ${horaVisita}
                                </div>
                            </div>
                        `;
                        list.prepend(card);
                    }
                } catch (e) { console.warn('No se pudieron reflejar cambios en dashboard:', e); }
                
                // Mostrar mensaje de éxito
                msgDiv.innerHTML = `
                    <div style="color: #059669; background: #d1fae5; padding: 2rem; border-radius: 0.5rem; border: 1px solid #10b981; text-align: center; font-size: 1.1rem; font-weight: 600; box-shadow: 0 4px 6px rgba(5, 150, 105, 0.1);">
                        <div style="font-size: 3rem; margin-bottom: 1rem;">✅</div>
                        <div style="margin-bottom: 0.5rem;">¡Agendamiento enviado exitosamente!</div>
                        <div style="font-size: 0.9rem; color: #065f46; font-weight: normal;">Contadores actualizados.</div>
                    </div>
                `;
                
                // Resetear formulario
                this.reset();
            } else {
                const detail = (data && data.message) ? data.message : (raw ? `Detalle: ${raw.substring(0,300)}` : 'Error de conexión. Intenta nuevamente.');
                msgDiv.innerHTML = `
                    <div style="color: #dc2626; background: #fee2e2; padding: 1.5rem; border-radius: 0.5rem; border: 1px solid #ef4444; text-align: center;">
                        <div style="font-size: 2rem; margin-bottom: 0.5rem;">⚠️</div>
                        <div style="font-weight: 600; margin-bottom: 0.5rem;">Error al enviar agendamiento (HTTP ${response.status})</div>
                        <div style="font-size: 0.9rem;">${detail}</div>
                    </div>
                `;
            }
        } catch (error) {
            console.error('Error completo:', error);
            msgDiv.innerHTML = `
                <div style="color: #dc2626; background: #fee2e2; padding: 1.5rem; border-radius: 0.5rem; border: 1px solid #ef4444; text-align: center;">
                    <div style="font-size: 2rem; margin-bottom: 0.5rem;">🔌</div>
                    <div style="font-weight: 600; margin-bottom: 0.5rem;">Error de Conexión</div>
                    <div style="font-size: 0.9rem;">Error de conexión. Intenta nuevamente.</div>
                </div>
            `;
        }
    });
});
</script>
