<?php
// Este archivo se incluye desde dashboard_visitante.php donde ya se ha iniciado la sesión
// No es necesario session_start() ni header() aquí

require_once 'config/database.php';
require_once 'includes/functions.php';

// Obtener colegios
$colegios = getColegios();

// Función para determinar el estado de inscripción de un colegio
function getEstadoInscripcion($colegio) {
    if (!$colegio['inscripciones_activas']) {
        return 'cerradas';
    }
    
    if (empty($colegio['fecha_inicio_inscripcion']) || empty($colegio['fecha_fin_inscripcion'])) {
        return 'sin_fechas';
    }
    
    $fecha_actual = new DateTime();
    $fecha_inicio = new DateTime($colegio['fecha_inicio_inscripcion']);
    $fecha_fin = new DateTime($colegio['fecha_fin_inscripcion']);
    
    if ($fecha_actual < $fecha_inicio) {
        return 'pronto';
    } elseif ($fecha_actual >= $fecha_inicio && $fecha_actual <= $fecha_fin) {
        return 'abiertas';
    } else {
        return 'cerradas';
    }
}
?>
<!-- Header Moderno -->
<div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 1.5rem; padding: 2.5rem; margin-bottom: 2.5rem; box-shadow: 0 20px 25px -5px rgba(102, 126, 234, 0.2), 0 10px 10px -5px rgba(102, 126, 234, 0.1); position: relative; overflow: hidden;">
    <div style="position: absolute; top: -50%; right: -20%; width: 200px; height: 200px; background: rgba(255,255,255,0.1); border-radius: 50%; filter: blur(40px);"></div>
    <div style="position: absolute; bottom: -30%; left: -10%; width: 150px; height: 150px; background: rgba(255,255,255,0.05); border-radius: 50%; filter: blur(30px);"></div>
    
    <div style="position: relative; z-index: 1;">
        <h3 style="margin: 0 0 1rem 0; font-size: 2.25rem; font-weight: 700; color: white; line-height: 1.2;">
            <i class="fas fa-school" style="color: rgba(255,255,255,0.9); margin-right: 0.75rem; font-size: 2rem;"></i> 
            Lista de Colegios
        </h3>
        <p style="margin: 0; font-size: 1.125rem; color: rgba(255,255,255,0.9); font-weight: 300;">
            Explora y encuentra el colegio ideal para tu preinscripción
        </p>
    </div>
</div>

<!-- Filtros de búsqueda modernos -->
<div style="background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%); border: 1px solid #e2e8f0; border-radius: 1.5rem; padding: 2.5rem; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); margin-bottom: 2.5rem; position: relative; overflow: hidden;">
    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);"></div>
    
    <h4 style="margin: 0 0 2rem 0; color: #1e293b; font-size: 1.5rem; font-weight: 700;">
        <i class="fas fa-search" style="color: #667eea; margin-right: 0.75rem;"></i> 
        Filtros de Búsqueda
    </h4>
    
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:1.5rem;align-items:end;">
        <div>
            <label style="display:block;margin-bottom:0.75rem;font-weight:600;color:#374151;font-size:0.95rem;">
                <i class="fas fa-building" style="color: #667eea; margin-right: 0.5rem;"></i>
                Tipo de Colegio:
            </label>
            <select id="filtro-tipo" style="width:100%;padding:1rem 1.25rem;border-radius:1rem;border:2px solid #e2e8f0;font-size:1rem;background:#fff;outline:none;transition: all 0.3s ease;box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
                <option value="">Todos los tipos</option>
                <option value="publico">Público</option>
                <option value="privado">Privado</option>
            </select>
        </div>
        
        <div>
            <label style="display:block;margin-bottom:0.75rem;font-weight:600;color:#374151;font-size:0.95rem;">
                <i class="fas fa-map-marker-alt" style="color: #10b981; margin-right: 0.5rem;"></i>
                Zona:
            </label>
            <select id="filtro-zona" style="width:100%;padding:1rem 1.25rem;border-radius:1rem;border:2px solid #e2e8f0;font-size:1rem;background:#fff;outline:none;transition: all 0.3s ease;box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
                <option value="">Todas las zonas</option>
                <option value="urbana">Urbana</option>
                <option value="rural">Rural</option>
            </select>
        </div>
        
        <div>
            <label style="display:block;margin-bottom:0.75rem;font-weight:600;color:#374151;font-size:0.95rem;">
                <i class="fas fa-clock" style="color: #f59e0b; margin-right: 0.5rem;"></i>
                Jornada:
            </label>
            <select id="filtro-jornada" style="width:100%;padding:1rem 1.25rem;border-radius:1rem;border:2px solid #e2e8f0;font-size:1rem;background:#fff;outline:none;transition: all 0.3s ease;box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
                <option value="">Todas las jornadas</option>
                <option value="manana">Mañana</option>
                <option value="tarde">Tarde</option>
                <option value="completa">Completa</option>
            </select>
        </div>
        
        <div>
            <label style="display:block;margin-bottom:0.75rem;font-weight:600;color:#374151;font-size:0.95rem;">
                <i class="fas fa-search" style="color: #8b5cf6; margin-right: 0.5rem;"></i>
                Buscar por nombre:
            </label>
            <input type="text" id="filtro-buscar" placeholder="Nombre del colegio..." style="width:100%;padding:1rem 1.25rem;border-radius:1rem;border:2px solid #e2e8f0;font-size:1rem;background:#fff;outline:none;transition: all 0.3s ease;box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
        </div>
        
        <div>
            <label style="display:block;margin-bottom:0.75rem;font-weight:600;color:#374151;font-size:0.95rem;">
                <i class="fas fa-calendar-check" style="color: #dc2626; margin-right: 0.5rem;"></i>
                Estado de Inscripciones:
            </label>
            <select id="filtro-estado-inscripcion" style="width:100%;padding:1rem 1.25rem;border-radius:1rem;border:2px solid #e2e8f0;font-size:1rem;background:#fff;outline:none;transition: all 0.3s ease;box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
                <option value="">Todos los estados</option>
                <option value="abiertas">🟢 Inscripciones Abiertas</option>
                <option value="cerradas">🔴 Inscripciones Cerradas</option>
                <option value="pronto">🟡 Inscripciones Pronto</option>
                <option value="sin_fechas">⚪ Sin fechas definidas</option>
            </select>
        </div>
        
        <div style="display:flex;gap:0.75rem;">
            <button type="button" onclick="limpiarFiltros()" style="padding:1rem 1.5rem;background:linear-gradient(135deg, #64748b 0%, #475569 100%);color:#fff;border:none;border-radius:1rem;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:0.75rem;box-shadow: 0 10px 15px -3px rgba(100, 116, 139, 0.3);transition: transform 0.3s ease;">
                <i class="fas fa-times"></i> Limpiar
            </button>
        </div>
    </div>
    
    <!-- Indicador de búsqueda -->
    <div id="indicador-busqueda" style="margin-top:1.5rem;padding:1rem;background:linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);border:2px solid #0ea5e9;border-radius:1rem;color:#0c4a6e;display:none;font-weight:600;display:flex;align-items:center;gap:0.75rem;">
        <i class="fas fa-spinner fa-spin" style="font-size:1.2rem;"></i> 
        Buscando colegios...
    </div>
</div>

<!-- Resultados de búsqueda -->
<div id="resultados-colegios">
    <div class="colegios-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(380px,1fr));gap:2rem;">
    <?php foreach ($colegios as $colegio): ?>
        <div class="colegio-card" data-tipo="<?php echo $colegio['tipo']; ?>" data-zona="<?php echo $colegio['zona']; ?>" data-jornada="<?php echo $colegio['jornada']; ?>" data-nombre="<?php echo strtolower($colegio['nombre']); ?>" style="background:linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);padding:2rem;border-radius:1.5rem;box-shadow:0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);position:relative;overflow:hidden;transition: transform 0.3s ease, box-shadow 0.3s ease;border:1px solid #e2e8f0;">
            <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);"></div>
            <?php if (!empty($colegio['imagen'])): ?>
                <img src="<?php echo htmlspecialchars($colegio['imagen']); ?>" alt="Foto de <?php echo htmlspecialchars($colegio['nombre']); ?>" style="width:100%;max-width:280px;max-height:180px;object-fit:cover;border-radius:1rem;margin:0 auto 1.5rem auto;display:block;box-shadow:0 10px 25px -5px rgba(37,99,235,0.2);">
            <?php endif; ?>
            
            <h4 style="margin-bottom:1rem;font-size:1.5rem;font-weight:700;color:#1e293b;display:flex;align-items:center;gap:0.75rem;">
                <i class="fas fa-school" style="color:#667eea;font-size:1.5rem;"></i> 
                <?php echo htmlspecialchars($colegio['nombre']); ?>
            </h4>
            
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:1.5rem;">
                <div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:0.75rem;border-radius:0.75rem;border-left:3px solid #667eea;">
                    <div style="font-size:0.875rem;color:#64748b;margin-bottom:0.25rem;font-weight:600;">Tipo</div>
                    <div style="font-weight:700;color:#1e293b;"><?php echo ucfirst($colegio['tipo']); ?></div>
                </div>
                <div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:0.75rem;border-radius:0.75rem;border-left:3px solid #10b981;">
                    <div style="font-size:0.875rem;color:#64748b;margin-bottom:0.25rem;font-weight:600;">Zona</div>
                    <div style="font-weight:700;color:#1e293b;"><?php echo htmlspecialchars($colegio['zona']); ?></div>
                </div>
                <div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:0.75rem;border-radius:0.75rem;border-left:3px solid #f59e0b;">
                    <div style="font-size:0.875rem;color:#64748b;margin-bottom:0.25rem;font-weight:600;">Jornada</div>
                    <div style="font-weight:700;color:#1e293b;"><?php echo ucfirst($colegio['jornada']); ?></div>
                </div>
                <div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:0.75rem;border-radius:0.75rem;border-left:3px solid #8b5cf6;">
                    <div style="font-size:0.875rem;color:#64748b;margin-bottom:0.25rem;font-weight:600;">Dirección</div>
                    <div style="font-weight:700;color:#1e293b;"><?php echo htmlspecialchars($colegio['direccion']); ?></div>
                </div>
            </div>
            
            <!-- Información de fechas de inscripción -->
            <?php if ($colegio['fecha_inicio_inscripcion'] && $colegio['fecha_fin_inscripcion']): ?>
                <div style="margin-bottom: 1rem; padding: 1rem; background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); border: 2px solid #0ea5e9; border-radius: 1rem; box-shadow: 0 4px 6px rgba(14, 165, 233, 0.1);">
                    <div style="font-size: 1rem; color: #0c4a6e; margin-bottom: 0.5rem; font-weight: 700; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-calendar-alt"></i> 
                        Fechas de Inscripción
                    </div>
                    <div style="font-size: 0.9rem; color: #0369a1; display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                        <div style="background: rgba(255,255,255,0.5); padding: 0.5rem; border-radius: 0.5rem;">
                            <strong>Inicio:</strong> <?php echo date('d/m/Y', strtotime($colegio['fecha_inicio_inscripcion'])); ?>
                        </div>
                        <div style="background: rgba(255,255,255,0.5); padding: 0.5rem; border-radius: 0.5rem;">
                            <strong>Fin:</strong> <?php echo date('d/m/Y', strtotime($colegio['fecha_fin_inscripcion'])); ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Información de costos para colegios privados -->
            <?php if ($colegio['tipo'] === 'privado' && ($colegio['valor_matricula'] > 0 || $colegio['costo_mensual'] > 0)): ?>
                <div style="margin-bottom: 1rem; padding: 1rem; background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border: 2px solid #16a34a; border-radius: 1rem; box-shadow: 0 4px 6px rgba(22, 163, 74, 0.1);">
                    <div style="font-size: 1rem; color: #166534; margin-bottom: 0.5rem; font-weight: 700; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-dollar-sign"></i> 
                        Costos
                    </div>
                    <div style="font-size: 0.9rem; color: #059669; display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                        <?php if ($colegio['valor_matricula'] > 0): ?>
                            <div style="background: rgba(255,255,255,0.5); padding: 0.5rem; border-radius: 0.5rem;">
                                <strong>Matrícula:</strong> $<?php echo number_format($colegio['valor_matricula'], 0, ',', '.'); ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($colegio['costo_mensual'] > 0): ?>
                            <div style="background: rgba(255,255,255,0.5); padding: 0.5rem; border-radius: 0.5rem;">
                                <strong>Mensualidad:</strong> $<?php echo number_format($colegio['costo_mensual'], 0, ',', '.'); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Estado de inscripciones -->
            <div style="margin-bottom: 1.5rem;">
                <?php
                $estado = getEstadoInscripcion($colegio);
                
                // Generar estado simple
                $estado_texto = '';
                $estado_color = '';
                $estado_bg = '';
                $estado_icono = '';
                
                switch ($estado) {
                    case 'abiertas':
                        $estado_texto = 'Inscripciones Abiertas';
                        $estado_color = '#166534';
                        $estado_bg = 'linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%)';
                        $estado_icono = '🟢';
                        break;
                    case 'cerradas':
                        $estado_texto = 'Inscripciones Cerradas';
                        $estado_color = '#991b1b';
                        $estado_bg = 'linear-gradient(135deg, #fee2e2 0%, #fecaca 100%)';
                        $estado_icono = '🔴';
                        break;
                    case 'pronto':
                        $estado_texto = 'Inscripciones Pronto';
                        $estado_color = '#92400e';
                        $estado_bg = 'linear-gradient(135deg, #fef3c7 0%, #fde68a 100%)';
                        $estado_icono = '🟡';
                        break;
                    case 'sin_fechas':
                        $estado_texto = 'Sin fechas definidas';
                        $estado_color = '#475569';
                        $estado_bg = 'linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%)';
                        $estado_icono = '⚪';
                        break;
                }
                
                if ($estado_texto) {
                    echo '<span style="color: ' . $estado_color . '; font-weight: 700; background: ' . $estado_bg . '; padding: 0.75rem 1.5rem; border-radius: 1rem; font-size: 1rem; display: inline-flex; align-items: center; gap: 0.5rem; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); border: 2px solid ' . $estado_color . ';">' . $estado_icono . ' ' . htmlspecialchars($estado_texto) . '</span>';
                }
                ?>
            </div>
            <div style="display:flex;gap:1rem;flex-wrap:wrap;">
                <button class="btn-ver-mas" style="padding:1rem 1.5rem;background:linear-gradient(135deg, #667eea 0%, #764ba2 100%);color:#fff;border:none;border-radius:1rem;cursor:pointer;font-weight:600;box-shadow: 0 10px 15px -3px rgba(102, 126, 234, 0.3);transition: transform 0.3s ease;display:flex;align-items:center;gap:0.5rem;" onclick="mostrarModalColegio(<?php echo htmlspecialchars(json_encode($colegio),ENT_QUOTES,'UTF-8'); ?>)">
                    <i class="fas fa-info-circle"></i>
                    Ver más información
                </button>
                <?php
                // Verificar si las inscripciones están abiertas
                $inscripciones_abiertas = false;
                
                if ($colegio['inscripciones_activas'] && $colegio['fecha_inicio_inscripcion'] && $colegio['fecha_fin_inscripcion']) {
                    $hoy = date('Y-m-d');
                    $inicio = $colegio['fecha_inicio_inscripcion'];
                    $fin = $colegio['fecha_fin_inscripcion'];
                    
                    if ($hoy >= $inicio && $hoy <= $fin) {
                        $inscripciones_abiertas = true;
                    }
                }
                
                // Solo mostrar botón de cupos si las inscripciones están abiertas
                if ($inscripciones_abiertas):
                ?>
                <button class="btn-cupos" style="padding:0.5rem 1.2rem;background:#16a34a;color:#fff;border:none;border-radius:0.4rem;cursor:pointer;font-weight:600;" onclick="mostrarModalCuposDisponibles(<?php echo $colegio['id']; ?>, '<?php echo htmlspecialchars(addslashes($colegio['nombre'])); ?>')">
                    <i class="fas fa-users"></i> Ver cupos disponibles
                </button>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
</div>

<!-- Mensaje cuando no hay resultados -->
<div id="no-resultados" style="text-align:center;padding:3rem;background:#fff;border-radius:1rem;box-shadow:0 2px 8px rgba(0,0,0,0.1);margin-bottom:2rem;display:none;">
    <i class="fas fa-search" style="font-size:3rem;color:#64748b;margin-bottom:1rem;"></i>
    <h3 style="color:#64748b;margin-bottom:1rem;">No se encontraron colegios</h3>
    <p style="color:#64748b;margin-bottom:1.5rem;">Intenta ajustar los filtros de búsqueda</p>
</div>
<!-- Modal de información del colegio -->
<div id="modal-colegio" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(37,99,235,0.15);z-index:2000;align-items:center;justify-content:center;">
    <div id="modal-colegio-content" style="background:#fff;border-radius:1.5rem;max-width:900px;width:95%;margin:auto;box-shadow:0 20px 25px -5px rgba(37,99,235,0.2);padding:2.5rem;position:relative;max-height:90vh;overflow-y:auto;">
        <button onclick="cerrarModalColegio()" style="position:absolute;top:1.5rem;right:1.5rem;background:none;border:none;font-size:1.8rem;color:#64748b;cursor:pointer;z-index:10;">&times;</button>
        <div id="modal-colegio-body"></div>
    </div>
</div>


<script>
function mostrarModalColegio(colegio) {
    let html = '';
    
    // Header con imagen y título
    html += `<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem; align-items: start;">`;
    
    // Columna izquierda - Información básica
    html += `<div>`;
    html += `<h2 style="color:#1e293b;margin-bottom:1.5rem;font-size:1.8rem;font-weight:700;border-bottom:3px solid #667eea;padding-bottom:0.5rem;">${colegio.nombre}</h2>`;
    
    // Información básica en tarjetas
    html += `<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">`;
    html += `<div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:1rem;border-radius:1rem;border-left:4px solid #667eea;">`;
    html += `<div style="font-size:0.875rem;color:#64748b;margin-bottom:0.5rem;font-weight:600;">Tipo</div>`;
    html += `<div style="font-weight:700;color:#1e293b;text-transform:capitalize;">${colegio.tipo}</div>`;
    html += `</div>`;
    
    html += `<div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:1rem;border-radius:1rem;border-left:4px solid #10b981;">`;
    html += `<div style="font-size:0.875rem;color:#64748b;margin-bottom:0.5rem;font-weight:600;">Zona</div>`;
    html += `<div style="font-weight:700;color:#1e293b;text-transform:capitalize;">${colegio.zona}</div>`;
    html += `</div>`;
    
    html += `<div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:1rem;border-radius:1rem;border-left:4px solid #f59e0b;">`;
    html += `<div style="font-size:0.875rem;color:#64748b;margin-bottom:0.5rem;font-weight:600;">Jornada</div>`;
    html += `<div style="font-weight:700;color:#1e293b;text-transform:capitalize;">${colegio.jornada}</div>`;
    html += `</div>`;
    
    html += `<div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:1rem;border-radius:1rem;border-left:4px solid #8b5cf6;">`;
    html += `<div style="font-size:0.875rem;color:#64748b;margin-bottom:0.5rem;font-weight:600;">Estado</div>`;
    html += `<div style="font-weight:700;color:#1e293b;">${colegio.inscripciones_activas ? 'Activo' : 'Inactivo'}</div>`;
    html += `</div>`;
    html += `</div>`;
    
    // Información de contacto
    if (colegio.email || colegio.telefono) {
        html += `<div style="background:linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);padding:1.5rem;border-radius:1rem;border:2px solid #0ea5e9;margin-bottom:1.5rem;">`;
        html += `<h4 style="color:#0c4a6e;margin:0 0 1rem 0;font-size:1.1rem;font-weight:700;display:flex;align-items:center;gap:0.5rem;"><i class="fas fa-address-book"></i> Información de Contacto</h4>`;
        if (colegio.email) html += `<div style="margin-bottom:0.5rem;font-weight:600;color:#0369a1;"><i class="fas fa-envelope" style="margin-right:0.5rem;"></i>${colegio.email}</div>`;
        if (colegio.telefono) html += `<div style="font-weight:600;color:#0369a1;"><i class="fas fa-phone" style="margin-right:0.5rem;"></i>${colegio.telefono}</div>`;
        html += `</div>`;
    }
    html += `</div>`;
    
    // Columna derecha - Información adicional y mapa
    html += `<div>`;
    
    // Dirección editable
    html += `<div style="background:linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);padding:1.5rem;border-radius:1rem;border:2px solid #16a34a;margin-bottom:1.5rem;">`;
    html += `<h4 style="color:#166534;margin:0 0 1rem 0;font-size:1.1rem;font-weight:700;display:flex;align-items:center;gap:0.5rem;"><i class="fas fa-map-marker-alt"></i> Dirección</h4>`;
    html += `<input id='input-direccion-colegio' type='text' value='${colegio.direccion}' style='width:100%;padding:0.75rem;border-radius:0.75rem;border:2px solid #e2e8f0;font-size:1rem;background:#fff;outline:none;transition: all 0.3s ease;box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);'>`;
    html += `<div style="margin-top:0.75rem;text-align:right;">`;
    html += `<button onclick='actualizarMapaColegio()' style='padding:0.75rem 1.5rem;background:linear-gradient(135deg, #16a34a 0%, #059669 100%);color:#fff;border:none;border-radius:0.75rem;cursor:pointer;font-weight:600;box-shadow: 0 4px 6px rgba(22, 163, 74, 0.2);transition: transform 0.3s ease;'>`;
    html += `<i class="fas fa-search" style="margin-right:0.5rem;"></i>Actualizar ubicación</button>`;
    html += `</div>`;
    html += `</div>`;
    
    // Mapa más grande
    html += `<div style="background:linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);padding:1.5rem;border-radius:1rem;border:2px solid #64748b;">`;
    html += `<h4 style="color:#475569;margin:0 0 1rem 0;font-size:1.1rem;font-weight:700;display:flex;align-items:center;gap:0.5rem;"><i class="fas fa-map"></i> Ubicación en el Mapa</h4>`;
    html += `<iframe id='iframe-maps-colegio' width="100%" height="300" style="border:2px solid #64748b;border-radius:1rem;box-shadow:0 10px 15px -3px rgba(0,0,0,0.1);" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=${encodeURIComponent(colegio.direccion+', Sincelejo, Sucre, Colombia')}&output=embed"></iframe>`;
    html += `</div>`;
    html += `</div>`;
    html += `</div>`;
    
    // Información de fechas de inscripción
    if (colegio.fecha_inicio_inscripcion && colegio.fecha_fin_inscripcion) {
        html += `<div style="background:linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);padding:1.5rem;border-radius:1rem;border:2px solid #f59e0b;margin-bottom:1.5rem;">`;
        html += `<h4 style="color:#92400e;margin:0 0 1rem 0;font-size:1.1rem;font-weight:700;display:flex;align-items:center;gap:0.5rem;"><i class="fas fa-calendar-alt"></i> Fechas de Inscripción</h4>`;
        html += `<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">`;
        html += `<div style="background:rgba(255,255,255,0.5);padding:1rem;border-radius:0.75rem;"><strong>Inicio:</strong> ${new Date(colegio.fecha_inicio_inscripcion).toLocaleDateString('es-CO')}</div>`;
        html += `<div style="background:rgba(255,255,255,0.5);padding:1rem;border-radius:0.75rem;"><strong>Fin:</strong> ${new Date(colegio.fecha_fin_inscripcion).toLocaleDateString('es-CO')}</div>`;
        html += `</div>`;
        html += `<div style="margin-top:1rem;font-weight:600;color:#92400e;">Estado: ${colegio.inscripciones_activas ? 'Inscripciones Activas' : 'Inscripciones Inactivas'}</div>`;
        html += `</div>`;
    }
    
    // Información de costos para colegios privados
    if (colegio.tipo === 'privado') {
        html += `<div style="background:linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);padding:1.5rem;border-radius:1rem;border:2px solid #16a34a;">`;
        html += `<h4 style="color:#166534;margin:0 0 1rem 0;font-size:1.1rem;font-weight:700;display:flex;align-items:center;gap:0.5rem;"><i class="fas fa-dollar-sign"></i> Información de Costos</h4>`;
        
        if (colegio.valor_matricula && colegio.valor_matricula > 0) {
            html += `<div style="background:rgba(255,255,255,0.5);padding:1rem;border-radius:0.75rem;margin-bottom:0.75rem;font-weight:600;color:#059669;">`;
            html += `<strong>Valor de la Matrícula:</strong> $${parseFloat(colegio.valor_matricula).toLocaleString('es-CO')}`;
            html += `</div>`;
        }
        if (colegio.costo_mensual && colegio.costo_mensual > 0) {
            html += `<div style="background:rgba(255,255,255,0.5);padding:1rem;border-radius:0.75rem;font-weight:600;color:#059669;">`;
            html += `<strong>Costo Mensual:</strong> $${parseFloat(colegio.costo_mensual).toLocaleString('es-CO')}`;
            html += `</div>`;
        }
        if ((!colegio.valor_matricula || colegio.valor_matricula <= 0) && (!colegio.costo_mensual || colegio.costo_mensual <= 0)) {
            html += `<div style="color:#64748b;font-style:italic;text-align:center;padding:1rem;">Información de costos no disponible</div>`;
        }
        html += `</div>`;
    }
    
    // Sección de Preinscripción Rápida
    html += `<div style="background:linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);padding:2rem;border-radius:1rem;border:2px solid #f59e0b;margin-top:2rem;">`;
    html += `<h4 style="color:#92400e;margin:0 0 1.5rem 0;font-size:1.3rem;font-weight:700;display:flex;align-items:center;gap:0.5rem;"><i class="fas fa-clipboard-list"></i> Preinscripción Rápida</h4>`;
    html += `<p style="color:#92400e;margin-bottom:1.5rem;font-size:0.95rem;">Completa los datos básicos para solicitar una visita al colegio. Te contactaremos pronto.</p>`;
    
    // Formulario de preinscripción simplificado
    html += `<form id="form-preinscripcion-modal-${colegio.id}" class="form-preinscripcion-modal" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">`;
    
    // Información del estudiante
    html += `<div style="grid-column:span 2;background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:1rem;border-radius:0.75rem;border-left:4px solid #667eea;margin-bottom:1rem;">`;
    html += `<h5 style="color:#1e293b;margin:0 0 1rem 0;font-size:1rem;font-weight:700;"><i class="fas fa-user-graduate"></i> Información del Estudiante</h5>`;
    html += `<div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">`;
    html += `<div><label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;font-size:0.9rem;">Nombre:</label><input type="text" name="nombre_estudiante" required style="width:100%;padding:0.75rem;border-radius:0.5rem;border:1px solid #d1d5db;font-size:0.9rem;"></div>`;
    html += `<div><label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;font-size:0.9rem;">Documento:</label><input type="text" name="documento_estudiante" required style="width:100%;padding:0.75rem;border-radius:0.5rem;border:1px solid #d1d5db;font-size:0.9rem;"></div>`;
    html += `</div></div>`;
    
    // Información del acudiente
    html += `<div style="grid-column:span 2;background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:1rem;border-radius:0.75rem;border-left:4px solid #10b981;margin-bottom:1rem;">`;
    html += `<h5 style="color:#1e293b;margin:0 0 1rem 0;font-size:1rem;font-weight:700;"><i class="fas fa-user-tie"></i> Información del Acudiente</h5>`;
    html += `<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem;">`;
    html += `<div><label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;font-size:0.9rem;">Nombre:</label><input type="text" name="nombre_acudiente" required style="width:100%;padding:0.75rem;border-radius:0.5rem;border:1px solid #d1d5db;font-size:0.9rem;"></div>`;
    html += `<div><label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;font-size:0.9rem;">Teléfono:</label><input type="tel" name="telefono_acudiente" required style="width:100%;padding:0.75rem;border-radius:0.5rem;border:1px solid #d1d5db;font-size:0.9rem;"></div>`;
    html += `<div><label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;font-size:0.9rem;">Email:</label><input type="email" name="email_acudiente" required style="width:100%;padding:0.75rem;border-radius:0.5rem;border:1px solid #d1d5db;font-size:0.9rem;"></div>`;
    html += `</div></div>`;
    
    // Grado y fecha de visita
    html += `<div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:1rem;border-radius:0.75rem;border-left:4px solid #f59e0b;">`;
    html += `<label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;font-size:0.9rem;">Grado:</label>`;
    html += `<select name="grado" required style="width:100%;padding:0.75rem;border-radius:0.5rem;border:1px solid #d1d5db;font-size:0.9rem;">`;
    html += `<option value="">Seleccionar grado</option>`;
    html += `<option value="Transición">Transición</option>`;
    html += `<option value="1">1°</option><option value="2">2°</option><option value="3">3°</option><option value="4">4°</option><option value="5">5°</option>`;
    html += `<option value="6">6°</option><option value="7">7°</option><option value="8">8°</option><option value="9">9°</option>`;
    html += `<option value="10">10°</option><option value="11">11°</option>`;
    html += `</select></div>`;
    
    html += `<div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:1rem;border-radius:0.75rem;border-left:4px solid #8b5cf6;">`;
    html += `<label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;font-size:0.9rem;">Dirección:</label>`;
    html += `<input type="text" name="direccion" required style="width:100%;padding:0.75rem;border-radius:0.5rem;border:1px solid #d1d5db;font-size:0.9rem;"></div>`;
    
    // Fecha y hora de visita
    html += `<div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:1rem;border-radius:0.75rem;border-left:4px solid #ec4899;">`;
    html += `<label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;font-size:0.9rem;">Fecha de Visita:</label>`;
    html += `<input type="date" name="fecha_visita" required min="${new Date().toISOString().split('T')[0]}" style="width:100%;padding:0.75rem;border-radius:0.5rem;border:1px solid #d1d5db;font-size:0.9rem;"></div>`;
    
    html += `<div style="background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:1rem;border-radius:0.75rem;border-left:4px solid #06b6d4;">`;
    html += `<label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;font-size:0.9rem;">Hora de Visita:</label>`;
    html += `<input type="time" name="hora_visita" required style="width:100%;padding:0.75rem;border-radius:0.5rem;border:1px solid #d1d5db;font-size:0.9rem;"></div>`;
    
    // Observaciones
    html += `<div style="grid-column:span 2;background:linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);padding:1rem;border-radius:0.75rem;border-left:4px solid #64748b;">`;
    html += `<label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;font-size:0.9rem;">Observaciones (opcional):</label>`;
    html += `<textarea name="observaciones" rows="2" style="width:100%;padding:0.75rem;border-radius:0.5rem;border:1px solid #d1d5db;font-size:0.9rem;resize:vertical;"></textarea></div>`;
    
    // Botones
    html += `<div style="grid-column:span 2;text-align:center;margin-top:1rem;">`;
    html += `<input type="hidden" name="colegio_id" value="${colegio.id}">`;
    html += `<button type="submit" style="padding:1rem 2rem;background:linear-gradient(135deg, #16a34a 0%, #059669 100%);color:#fff;border:none;border-radius:0.75rem;cursor:pointer;font-weight:700;font-size:1rem;margin-right:1rem;box-shadow:0 4px 6px rgba(22,163,74,0.2);transition:transform 0.3s ease;"><i class="fas fa-paper-plane"></i> Enviar Preinscripción</button>`;
    html += `<button type="button" onclick="cerrarModalColegio()" style="padding:1rem 2rem;background:#6b7280;color:#fff;border:none;border-radius:0.75rem;cursor:pointer;font-weight:600;font-size:1rem;">Cancelar</button>`;
    html += `</div>`;
    
    html += `</form>`;
    html += `</div>`;
    
    document.getElementById('modal-colegio-body').innerHTML = html;
    document.getElementById('modal-colegio').style.display = 'flex';
    
    // Agregar event listener para el formulario de preinscripción
    setTimeout(() => {
        const form = document.getElementById(`form-preinscripcion-modal-${colegio.id}`);
        if (form) {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                await enviarPreinscripcionModal(this, colegio.nombre);
            });
        }
    }, 100);
}
function cerrarModalColegio() {
    document.getElementById('modal-colegio').style.display = 'none';
    document.getElementById('modal-colegio-body').innerHTML = '';
}


function actualizarMapaColegio() {
    var direccion = document.getElementById('input-direccion-colegio').value;
    var iframe = document.getElementById('iframe-maps-colegio');
    iframe.src = 'https://www.google.com/maps?q=' + encodeURIComponent(direccion + ', Sincelejo, Sucre, Colombia') + '&output=embed';
}
function requerirLogin(msg) {
    // Modal simple profesional
    let modal = document.createElement('div');
    modal.style.position = 'fixed';
    modal.style.top = 0;
    modal.style.left = 0;
    modal.style.right = 0;
    modal.style.bottom = 0;
    modal.style.background = 'rgba(37,99,235,0.15)';
    modal.style.zIndex = 3000;
    modal.style.display = 'flex';
    modal.style.alignItems = 'center';
    modal.style.justifyContent = 'center';
    modal.innerHTML = `<div style='background:#fff;padding:2rem 2.5rem;border-radius:1rem;box-shadow:0 4px 24px rgba(37,99,235,0.12);max-width:350px;text-align:center;position:relative;'>
        <button onclick='this.parentNode.parentNode.remove()' style='position:absolute;top:0.7rem;right:1rem;background:none;border:none;font-size:1.3rem;color:#64748b;cursor:pointer;'>&times;</button>
        <h3 style='color:#2563eb;margin-bottom:1rem;'>Acción restringida</h3>
        <p style='color:#334155;margin-bottom:1.5rem;'>${msg}</p>
        <a href='login_visitante.php' style='padding:0.5rem 1.2rem;background:#2563eb;color:#fff;border-radius:0.4rem;text-decoration:none;font-weight:600;margin-right:0.5rem;'>Iniciar sesión</a>
        <a href='login_visitante.php' style='padding:0.5rem 1.2rem;background:#16a34a;color:#fff;border-radius:0.4rem;text-decoration:none;font-weight:600;'>Registrarse</a>
    </div>`;
    document.body.appendChild(modal);
}

// Función para mostrar modal de cupos disponibles
function mostrarModalCuposDisponibles(colegioId, nombreColegio) {
    // Eliminar cualquier modal existente
    const modalExistente = document.getElementById('modal-cupos-disponibles');
    if (modalExistente) {
        modalExistente.remove();
    }
    
    // Crear modal completo con filtros y tabla
    const modalHtml = `
        <div id="modal-cupos-disponibles" style="display:flex;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center;">
            <div style="background:#fff;border-radius:1rem;max-width:1000px;width:95%;padding:2rem;position:relative;max-height:90vh;overflow-y:auto;">
                <button onclick="cerrarModalCuposDisponibles()" style="position:absolute;top:1rem;right:1rem;background:none;border:none;font-size:1.5rem;cursor:pointer;">&times;</button>
                
                <div style="margin-bottom:2rem;">
                    <h3 style="margin:0;color:#16a34a;font-size:1.5rem;"><i class="fas fa-users"></i> Cupos Disponibles - ${nombreColegio}</h3>
                </div>
                
                <div>
                    <form id="form-buscar-cupos-disponibles" style="margin-bottom:2rem;">
                        <div style="display:flex;gap:1rem;flex-wrap:wrap;align-items:end;">
                            <div>
                                <label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;">Etapa:</label>
                                <select id="etapa-cupos-disponibles" name="etapa" required style="padding:0.6rem 1.2rem;border-radius:0.5rem;border:1.5px solid #cbd5e1;min-width:140px;font-size:1rem;background:#fff;outline:none;">
                                    <option value="">Selecciona una etapa</option>
                                    <option value="Preescolar">Preescolar</option>
                                    <option value="Primaria">Primaria</option>
                                    <option value="Secundaria">Secundaria</option>
                                </select>
                            </div>
                            <div>
                                <label style="display:block;margin-bottom:0.5rem;font-weight:600;color:#374151;">Grado:</label>
                                <select id="grado-cupos-disponibles" name="grado" style="padding:0.6rem 1.2rem;border-radius:0.5rem;border:1.5px solid #cbd5e1;min-width:140px;font-size:1rem;background:#fff;outline:none;">
                                    <option value="">Todos los grados</option>
                                </select>
                            </div>
                            <button type="submit" style="padding:0.7rem 1.7rem;background:#16a34a;color:#fff;border:none;border-radius:0.5rem;font-weight:700;font-size:1.08rem;box-shadow:0 2px 8px rgba(22,163,74,0.10);transition:background 0.15s;cursor:pointer;">
                                <i class="fas fa-search"></i> Ver Cupos
                            </button>
                        </div>
                    </form>
                    
                    <div id="resultado-cupos-disponibles" style="min-height:60px;text-align:center;color:#64748b;font-size:1.1rem;">
                        <i class="fas fa-info-circle" style="font-size:2rem;margin-bottom:1rem;color:#16a34a;"></i>
                        <p>Selecciona una etapa para ver los cupos disponibles</p>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', modalHtml);
    
    // Configurar event listeners para el modal
    setupModalCuposDisponiblesListeners(colegioId);
}

function cerrarModalCuposDisponibles() {
    const modal = document.getElementById('modal-cupos-disponibles');
    if (modal) {
        modal.remove();
    }
}

// Función para configurar los event listeners del modal de cupos disponibles
function setupModalCuposDisponiblesListeners(colegioId) {
    const etapaSelect = document.getElementById('etapa-cupos-disponibles');
    const gradoSelect = document.getElementById('grado-cupos-disponibles');
    const form = document.getElementById('form-buscar-cupos-disponibles');
    const resultadoDiv = document.getElementById('resultado-cupos-disponibles');
    
    // Configuración de grados por etapa
    const gradosPorEtapa = {
        'Preescolar': ['Transición', '1'],
        'Primaria': ['2', '3', '4', '5', '6'],
        'Secundaria': ['7', '8', '9', '10', '11']
    };
    
    // Función para actualizar los grados según la etapa seleccionada
    function actualizarGrados() {
        const etapa = etapaSelect.value;
        gradoSelect.innerHTML = '<option value="">Todos los grados</option>';
        
        if (gradosPorEtapa[etapa]) {
            gradosPorEtapa[etapa].forEach(grado => {
                const option = document.createElement('option');
                option.value = grado;
                option.textContent = `Grado ${grado}`;
                gradoSelect.appendChild(option);
            });
        }
    }
    
    // Event listener para actualizar grados cuando cambie la etapa
    if (etapaSelect) {
        etapaSelect.addEventListener('change', actualizarGrados);
    }
    
    // Event listener para el formulario de búsqueda
    if (form) {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            const etapa = etapaSelect.value;
            const grado = gradoSelect.value;
            
            if (!etapa) {
                resultadoDiv.innerHTML = '<div style="color:#dc2626;text-align:center;padding:1rem;">Por favor selecciona una etapa</div>';
                return;
            }
            
            resultadoDiv.innerHTML = '<div style="text-align:center;padding:2rem;color:#64748b;"><i class="fas fa-spinner" style="font-size:1.5rem;margin-bottom:0.5rem;animation:spin 1s linear infinite;"></i><br>Cargando cupos...</div>';
            
            try {
                let url = `api/cupos.php?colegio_id=${colegioId}&etapa=${encodeURIComponent(etapa)}`;
                if (grado) {
                    url += `&grado=${encodeURIComponent(grado)}`;
                }
                
                const res = await fetch(url);
                const data = await res.json();
                
                if (data.success && data.cupos && data.cupos.length > 0) {
                    let html = `
                        <div style="background:#fff;padding:1.5rem;border-radius:0.75rem;margin-bottom:1rem;border-left:4px solid #16a34a;">
                            <h4 style="margin:0 0 0.5rem 0;color:#16a34a;font-size:1.1rem;"><i class="fas fa-graduation-cap"></i> Etapa: ${etapa}${grado ? ` - Grado ${grado}` : ''}</h4>
                        </div>
                        <table style="width:100%;border-collapse:collapse;margin-top:1rem;background:white;border-radius:0.75rem;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,0.1);">
                            <thead>
                                <tr>
                                    <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-sort-numeric-up"></i> Grado</th>
                                    <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-check-circle"></i> Disponibles</th>
                                    <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-users"></i> Ocupados</th>
                                    <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-calculator"></i> Total</th>
                                    <th style="background:linear-gradient(135deg,#16a34a 0%,#059669 100%);color:white;padding:0.8rem;text-align:left;font-weight:600;font-size:0.9rem;"><i class="fas fa-info-circle"></i> Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                    `;
                    
                    data.cupos.forEach(cupo => {
                        const disponibles = parseInt(cupo.cupos_disponibles);
                        const ocupados = parseInt(cupo.cupos_ocupados);
                        const total = parseInt(cupo.cupos_total);
                        
                        let estadoText = '';
                        let estadoColor = '';
                        
                        if (disponibles === 0) {
                            estadoText = 'Completo';
                            estadoColor = '#dc2626';
                        } else if (disponibles <= 5) {
                            estadoText = 'Limitado';
                            estadoColor = '#f59e0b';
                        } else {
                            estadoText = 'Disponible';
                            estadoColor = '#16a34a';
                        }
                        
                        html += `
                            <tr style="border-bottom:1px solid #e2e8f0;">
                                <td style="padding:0.8rem;font-weight:600;color:#2d3748;"><strong>Grado ${cupo.grado}</strong></td>
                                <td style="padding:0.8rem;font-weight:600;color:#16a34a;">${disponibles}</td>
                                <td style="padding:0.8rem;font-weight:600;color:#64748b;">${ocupados}</td>
                                <td style="padding:0.8rem;font-weight:600;color:#374151;">${total}</td>
                                <td style="padding:0.8rem;">
                                    <span style="background:${estadoColor};color:white;padding:0.3rem 0.6rem;border-radius:0.25rem;font-size:0.8rem;font-weight:600;">${estadoText}</span>
                                </td>
                            </tr>
                        `;
                    });
                    
                    html += `
                            </tbody>
                        </table>
                    `;
                    
                    resultadoDiv.innerHTML = html;
                } else {
                    resultadoDiv.innerHTML = `
                        <div style="text-align:center;padding:2rem;color:#64748b;">
                            <i class="fas fa-info-circle" style="font-size:2rem;margin-bottom:1rem;color:#16a34a;"></i>
                            <p>No se encontraron cupos para la etapa y grado seleccionados.</p>
                        </div>
                    `;
                }
            } catch (error) {
                resultadoDiv.innerHTML = `
                    <div style="text-align:center;padding:2rem;color:#dc2626;">
                        <i class="fas fa-exclamation-triangle" style="font-size:2rem;margin-bottom:1rem;"></i>
                        <p>Error al cargar los cupos. Por favor intenta de nuevo.</p>
                    </div>
                `;
            }
        });
    }
}

// JavaScript para filtros automáticos
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Configurando filtros automáticos...');
    
    // Elementos de filtro
    const filtroTipo = document.getElementById('filtro-tipo');
    const filtroZona = document.getElementById('filtro-zona');
    const filtroJornada = document.getElementById('filtro-jornada');
    const filtroBuscar = document.getElementById('filtro-buscar');
    const filtroEstadoInscripcion = document.getElementById('filtro-estado-inscripcion');
    const indicadorBusqueda = document.getElementById('indicador-busqueda');
    const resultadosColegios = document.getElementById('resultados-colegios');
    const noResultados = document.getElementById('no-resultados');
    
    // Función para aplicar filtros (sin mostrar indicador automáticamente)
    function aplicarFiltros() {
        const tipo = filtroTipo.value.toLowerCase();
        const zona = filtroZona.value.toLowerCase();
        const jornada = filtroJornada.value.toLowerCase();
        const buscar = filtroBuscar.value.toLowerCase();
        const estadoInscripcion = filtroEstadoInscripcion.value;
        
        // Verificar si hay algún filtro activo
        const hayFiltrosActivos = tipo || zona || jornada || buscar || estadoInscripcion;
        
        // Obtener todas las tarjetas de colegios
        const tarjetas = document.querySelectorAll('.colegio-card');
        let colegiosVisibles = 0;
        
        // Aplicar filtros a cada tarjeta
        tarjetas.forEach(tarjeta => {
            const tipoTarjeta = tarjeta.getAttribute('data-tipo').toLowerCase();
            const zonaTarjeta = tarjeta.getAttribute('data-zona').toLowerCase();
            const jornadaTarjeta = tarjeta.getAttribute('data-jornada').toLowerCase();
            const nombreTarjeta = tarjeta.getAttribute('data-nombre').toLowerCase();
            
            // Obtener el estado de inscripciones de la tarjeta
            const estadoSpan = tarjeta.querySelector('span');
            let estadoTarjeta = 'sin_fechas';
            if (estadoSpan) {
                if (estadoSpan.textContent.includes('Abiertas')) {
                    estadoTarjeta = 'abiertas';
                } else if (estadoSpan.textContent.includes('Cerradas')) {
                    estadoTarjeta = 'cerradas';
                } else if (estadoSpan.textContent.includes('Pronto')) {
                    estadoTarjeta = 'pronto';
                }
            }
            
            // Verificar si la tarjeta cumple con todos los filtros
            const cumpleTipo = !tipo || tipoTarjeta === tipo;
            const cumpleZona = !zona || zonaTarjeta === zona;
            const cumpleJornada = !jornada || jornadaTarjeta === jornada;
            const cumpleBuscar = !buscar || nombreTarjeta.includes(buscar);
            const cumpleEstado = !estadoInscripcion || estadoTarjeta === estadoInscripcion;
            
            if (cumpleTipo && cumpleZona && cumpleJornada && cumpleBuscar && cumpleEstado) {
                tarjeta.style.display = 'block';
                colegiosVisibles++;
            } else {
                tarjeta.style.display = 'none';
            }
        });
        
        // Mostrar/ocultar mensaje de no resultados
        if (colegiosVisibles === 0 && hayFiltrosActivos) {
            resultadosColegios.style.display = 'none';
            noResultados.style.display = 'block';
        } else {
            resultadosColegios.style.display = 'block';
            noResultados.style.display = 'none';
        }
        
        console.log(`✅ Filtros aplicados: ${colegiosVisibles} colegios visibles`);
    }
    
    // Función para aplicar filtros con indicador de búsqueda
    function aplicarFiltrosConIndicador() {
        // Mostrar indicador de búsqueda
        indicadorBusqueda.style.display = 'block';
        
        // Aplicar filtros
        aplicarFiltros();
        
        // Ocultar indicador después de un breve delay
        setTimeout(() => {
            indicadorBusqueda.style.display = 'none';
        }, 300);
    }
    
    // Función para limpiar filtros
    window.limpiarFiltros = function() {
        filtroTipo.value = '';
        filtroZona.value = '';
        filtroJornada.value = '';
        filtroBuscar.value = '';
        filtroEstadoInscripcion.value = '';
        aplicarFiltros(); // Sin indicador al limpiar
    };
    
    // Event listeners para filtros automáticos (con indicador solo cuando el usuario interactúa)
    filtroTipo.addEventListener('change', aplicarFiltrosConIndicador);
    filtroZona.addEventListener('change', aplicarFiltrosConIndicador);
    filtroJornada.addEventListener('change', aplicarFiltrosConIndicador);
    filtroEstadoInscripcion.addEventListener('change', aplicarFiltrosConIndicador);
    
    // Event listener para búsqueda por texto (con debounce y indicador)
    let timeoutBusqueda;
    filtroBuscar.addEventListener('input', function() {
        clearTimeout(timeoutBusqueda);
        timeoutBusqueda = setTimeout(aplicarFiltrosConIndicador, 300); // Esperar 300ms después de que el usuario deje de escribir
    });
    
    console.log('✅ Filtros automáticos configurados');
});

// Función para enviar preinscripción desde el modal
async function enviarPreinscripcionModal(form, nombreColegio) {
    const formData = new FormData(form);
    
    // El colegio_id ya está incluido en el FormData desde el campo hidden
    
    // Encontrar el botón de envío para mostrar el indicador de carga
    const submitButton = form.querySelector('button[type="submit"]');
    const originalText = submitButton.innerHTML;
    
    // Mostrar indicador de carga
    submitButton.disabled = true;
    submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';
    
    try {
        const response = await fetch('api/preinscripciones.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            // Cerrar modal
            const modal = document.getElementById('modal-colegio');
            modal.style.display = 'none';
            
            // Mostrar mensaje de éxito
            alert(`✅ Preinscripción enviada exitosamente a ${nombreColegio}`);
            
            // Recargar la página para actualizar los cupos
            location.reload();
        } else {
            alert(`❌ Error: ${result.message || 'No se pudo enviar la preinscripción'}`);
        }
    } catch (error) {
        console.error('Error al enviar preinscripción:', error);
        alert('❌ Error de conexión. Inténtalo de nuevo.');
    } finally {
        // Restaurar botón
        submitButton.disabled = false;
        submitButton.innerHTML = originalText;
    }
}
</script> 