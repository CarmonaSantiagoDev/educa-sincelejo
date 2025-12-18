<?php
// Estadísticas
?>
<!-- Dashboard Header -->
<div class="dashboard-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 1.5rem; padding: 2.5rem; margin-bottom: 2.5rem; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); position: relative; overflow: hidden;">
    <div style="position: absolute; top: -50%; right: -20%; width: 200px; height: 200px; background: rgba(255,255,255,0.1); border-radius: 50%; filter: blur(40px);"></div>
    <div style="position: absolute; bottom: -30%; left: -10%; width: 150px; height: 150px; background: rgba(255,255,255,0.05); border-radius: 50%; filter: blur(30px);"></div>
    
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 2rem; position: relative; z-index: 1;">
        <div>
            <h1 style="margin: 0 0 1rem 0; font-size: 2.25rem; font-weight: 700; color: white; line-height: 1.2;">
                <i class="fas fa-user-graduate" style="color: rgba(255,255,255,0.9); margin-right: 0.75rem; font-size: 2rem;"></i> 
                ¡Bienvenido, <?php echo htmlspecialchars($user['nombre']); ?>!
            </h1>
            <p style="margin: 0; font-size: 1.125rem; color: rgba(255,255,255,0.9); font-weight: 300;">
                Gestiona tus agendamientos y accede a todas las funcionalidades del sistema
            </p>
        </div>
        <div style="text-align: right; background: rgba(255,255,255,0.1); padding: 1.5rem; border-radius: 1rem; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2);">
            <div style="font-size: 0.875rem; color: rgba(255,255,255,0.8); margin-bottom: 0.5rem; font-weight: 500;">
                <i class="fas fa-calendar-alt"></i> Última sesión
            </div>
            <div style="font-size: 1.25rem; font-weight: 600; color: white;">
                <?php
                if (isset($_SESSION['user_last_login']) && $_SESSION['user_last_login']) {
                    echo date('d/m/Y H:i', strtotime($_SESSION['user_last_login']));
                } else {
                    echo date('d/m/Y H:i');
                }
                ?>
            </div>
        </div>
    </div>
</div>

<!-- Estadísticas Mejoradas -->
<div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 2rem; margin-bottom: 2.5rem;">
    <!-- Tarjeta de Agendamientos 24h -->
    <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 1.25rem; padding: 2rem; box-shadow: 0 20px 25px -5px rgba(102, 126, 234, 0.2), 0 10px 10px -5px rgba(102, 126, 234, 0.1); position: relative; overflow: hidden; transition: transform 0.3s ease, box-shadow 0.3s ease;">
        <div style="position: absolute; top: -20px; right: -20px; width: 80px; height: 80px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
        <div style="display: flex; align-items: center; justify-content: space-between; position: relative; z-index: 1;">
            <div>
                <div style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem; color: white;">
                    <span id="pre24h-count"><?php echo $stats24h['total_24h']; ?></span>/2
                </div>
                <div style="font-size: 1rem; color: rgba(255,255,255,0.9); margin-bottom: 1rem; font-weight: 300;">
                    Agendamientos (24h)
                </div>
                <?php if ($puedeHacerAgendamiento): ?>
                    <div style="font-size: 0.875rem; background: rgba(255,255,255,0.2); color: white; padding: 0.5rem 1rem; border-radius: 0.75rem; display: inline-block; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.3);">
                        <i class="fas fa-check-circle"></i> <span id="agend24h-left"><?php echo $agendamientosRestantes; ?></span> disponible(s)
                    </div>
                <?php else: ?>
                    <div style="font-size: 0.875rem; background: rgba(220, 38, 38, 0.2); color: white; padding: 0.5rem 1rem; border-radius: 0.75rem; display: inline-block; backdrop-filter: blur(10px); border: 1px solid rgba(220, 38, 38, 0.3);">
                        <i class="fas fa-clock"></i> Límite alcanzado
                    </div>
                <?php endif; ?>
            </div>
            <div style="font-size: 3.5rem; color: rgba(255,255,255,0.3);">
                <i class="fas fa-file-alt"></i>
            </div>
        </div>
    </div>
    
    <!-- Tarjeta de Pendientes -->
    <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); border-radius: 1.25rem; padding: 2rem; box-shadow: 0 20px 25px -5px rgba(240, 147, 251, 0.2), 0 10px 10px -5px rgba(240, 147, 251, 0.1); position: relative; overflow: hidden; transition: transform 0.3s ease, box-shadow 0.3s ease;">
        <div style="position: absolute; top: -20px; right: -20px; width: 80px; height: 80px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
        <div style="display: flex; align-items: center; justify-content: space-between; position: relative; z-index: 1;">
            <div>
                <div style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem; color: white;">
                    <?php echo $stats['pendientes']; ?>
                </div>
                <div style="font-size: 1rem; color: rgba(255,255,255,0.9); font-weight: 300;">
                    Pendientes de Confirmación
                </div>
            </div>
            <div style="font-size: 3.5rem; color: rgba(255,255,255,0.3);">
                <i class="fas fa-clock"></i>
            </div>
        </div>
    </div>
    
    <!-- Tarjeta de Aprobadas -->
    <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); border-radius: 1.25rem; padding: 2rem; box-shadow: 0 20px 25px -5px rgba(79, 172, 254, 0.2), 0 10px 10px -5px rgba(79, 172, 254, 0.1); position: relative; overflow: hidden; transition: transform 0.3s ease, box-shadow 0.3s ease;">
        <div style="position: absolute; top: -20px; right: -20px; width: 80px; height: 80px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
        <div style="display: flex; align-items: center; justify-content: space-between; position: relative; z-index: 1;">
            <div>
                <div style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem; color: white;">
                    <?php echo $stats['confirmados']; ?>
                </div>
                <div style="font-size: 1rem; color: rgba(255,255,255,0.9); font-weight: 300;">
                    Confirmados
                </div>
            </div>
            <div style="font-size: 3.5rem; color: rgba(255,255,255,0.3);">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
    </div>
    
    <!-- Tarjeta de Rechazadas -->
    <div class="stat-card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); border-radius: 1.25rem; padding: 2rem; box-shadow: 0 20px 25px -5px rgba(250, 112, 154, 0.2), 0 10px 10px -5px rgba(250, 112, 154, 0.1); position: relative; overflow: hidden; transition: transform 0.3s ease, box-shadow 0.3s ease;">
        <div style="position: absolute; top: -20px; right: -20px; width: 80px; height: 80px; background: rgba(255,255,255,0.1); border-radius: 50%;"></div>
        <div style="display: flex; align-items: center; justify-content: space-between; position: relative; z-index: 1;">
            <div>
                <div style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem; color: white;">
                    <?php echo $stats['cancelados']; ?>
                </div>
                <div style="font-size: 1rem; color: rgba(255,255,255,0.9); font-weight: 300;">
                    Cancelados
                </div>
            </div>
            <div style="font-size: 3.5rem; color: rgba(255,255,255,0.3);">
                <i class="fas fa-times-circle"></i>
            </div>
        </div>
    </div>
</div>
<!-- Información de Límites Mejorada -->
<?php if (!$puedeHacerAgendamiento && isset($hoursRemaining)): ?>
<div class="limit-alert" style="background: #ffffff; border: 1px solid #fecaca; border-radius: 0.75rem; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
        <div style="background: #dc2626; color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
            <i class="fas fa-clock"></i>
        </div>
        <div>
            <h3 style="margin: 0 0 0.25rem 0; color: #111827; font-size: 1.1rem; font-weight: 600;">Límite de Agendamientos Alcanzado</h3>
            <p style="margin: 0; color: #6b7280; font-size: 0.875rem;">Has alcanzado el límite de 2 agendamientos en 24 horas</p>
        </div>
    </div>
    <div style="background: #fef2f2; padding: 1rem; border-radius: 0.5rem; text-align: center; border: 1px solid #fecaca;">
        <div style="font-size: 0.875rem; color: #991b1b; font-weight: 600; margin-bottom: 0.5rem;">
            <i class="fas fa-hourglass-half"></i> Tiempo restante
        </div>
        <div style="font-size: 1.25rem; color: #991b1b; font-weight: 600;">
            <?php echo $hoursRemaining; ?>h <?php echo $minutesRemaining; ?>m
        </div>
        <div style="font-size: 0.75rem; color: #991b1b; margin-top: 0.5rem;">
            hasta tu próximo agendamiento disponible
        </div>
    </div>
</div>
<?php elseif ($puedeHacerAgendamiento): ?>
<div class="limit-info" style="background: #ffffff; border: 1px solid #bbf7d0; border-radius: 0.75rem; padding: 1.5rem; margin-bottom: 2rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);">
    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
        <div style="background: #16a34a; color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
            <i class="fas fa-info-circle"></i>
        </div>
        <div>
            <h3 style="margin: 0 0 0.25rem 0; color: #111827; font-size: 1.1rem; font-weight: 600;">Información sobre Límites</h3>
            <p style="margin: 0; color: #6b7280; font-size: 0.875rem;">Puedes hacer hasta 2 agendamientos cada 24 horas</p>
        </div>
    </div>
    <div style="background: #f0fdf4; padding: 1rem; border-radius: 0.5rem; text-align: center; border: 1px solid #bbf7d0;">
                    <div style="font-size: 0.875rem; color: #166534; font-weight: 600; margin-bottom: 0.5rem;">
                <i class="fas fa-check-circle"></i> Agendamientos disponibles
            </div>
            <div style="font-size: 1.25rem; color: #166534; font-weight: 600;">
                <?php echo $agendamientosRestantes; ?> de 2
            </div>
            <div style="font-size: 0.75rem; color: #166534; margin-top: 0.5rem;">
                agendamientos restantes en las próximas 24 horas
            </div>
    </div>
</div>
<?php endif; ?>
<!-- Sección de Agendamientos Mejorada -->
<section class="agendamientos-section" style="margin-bottom: 2rem;">
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem;">
        <h3 style="margin: 0; color: #1e293b; font-size: 1.5rem; font-weight: 700;">
            <i class="fas fa-calendar-alt" style="color: #3b82f6; margin-right: 0.5rem;"></i>
            Mis Agendamientos
        </h3>
        <div style="font-size: 0.9rem; color: #64748b; background: #f8fafc; padding: 0.5rem 1rem; border-radius: 0.5rem;">
            <i class="fas fa-info-circle"></i> 
            Total: <span id="user-agendamientos-total"><?php echo count($solicitudes); ?></span> agendamiento(s)
        </div>
    </div>
    
    <?php if (empty($solicitudes)): ?>
        <div class="empty-state" style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); border: 2px dashed #cbd5e1; border-radius: 1.5rem; padding: 4rem; text-align: center; box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05); position: relative; overflow: hidden;" id="agendamientos-empty">
            <div style="position: absolute; top: -50%; left: -50%; width: 200px; height: 200px; background: rgba(59, 130, 246, 0.1); border-radius: 50%; filter: blur(60px);"></div>
            <div style="position: absolute; bottom: -30%; right: -30%; width: 150px; height: 150px; background: rgba(139, 92, 246, 0.1); border-radius: 50%; filter: blur(40px);"></div>
            
            <div style="position: relative; z-index: 1;">
                <div style="font-size: 4rem; margin-bottom: 1.5rem; color: #64748b; opacity: 0.7;">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <h4 style="margin: 0 0 1rem 0; color: #1e293b; font-size: 1.5rem; font-weight: 700;">No tienes agendamientos aún</h4>
                <p style="margin: 0; font-size: 1rem; max-width: 450px; margin: 0 auto; color: #64748b; line-height: 1.6;">
                    Comienza explorando los colegios disponibles y realizando tu primer agendamiento.
                </p>
                <div style="margin-top: 2rem;">
                    <a href="dashboard_visitante_colegios.php" style="display: inline-flex; align-items: center; gap: 0.75rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 1rem 2rem; border-radius: 1rem; text-decoration: none; font-weight: 600; box-shadow: 0 10px 15px -3px rgba(102, 126, 234, 0.3), 0 4px 6px -2px rgba(102, 126, 234, 0.2); transition: transform 0.3s ease, box-shadow 0.3s ease;">
                        <i class="fas fa-search"></i>
                        Explorar Colegios
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div id="agendamientos-list" style="display: grid; gap: 1.5rem;">
            <?php foreach ($solicitudes as $solicitud): ?>
                <div class="agendamiento-card" style="background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%); border: 1px solid #e2e8f0; border-radius: 1.5rem; padding: 2rem; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); transition: transform 0.3s ease, box-shadow 0.3s ease; position: relative; overflow: hidden;">
                    <div style="position: absolute; top: 0; left: 0; right: 0; height: 4px; background: linear-gradient(90deg, <?php echo $solicitud['tipo_solicitud'] == 'preinscripcion' ? '#f59e0b' : '#667eea'; ?> 0%, <?php echo $solicitud['tipo_solicitud'] == 'preinscripcion' ? '#d97706' : '#764ba2'; ?> 100%);"></div>

                    <!-- Header de la solicitud -->
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 2rem;">
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 1.5rem; margin-bottom: 0.75rem;">
                                <div style="background: linear-gradient(135deg, <?php echo $solicitud['tipo_solicitud'] == 'preinscripcion' ? '#f59e0b' : '#667eea'; ?> 0%, <?php echo $solicitud['tipo_solicitud'] == 'preinscripcion' ? '#d97706' : '#764ba2'; ?> 100%); color: white; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; box-shadow: 0 10px 15px -3px rgba(102, 126, 234, 0.3);">
                                    <i class="fas fa-<?php echo $solicitud['tipo_solicitud'] == 'preinscripcion' ? 'file-signature' : 'user-graduate'; ?>"></i>
                                </div>
                                <div>
                                    <h4 style="margin: 0 0 0.5rem 0; color: #1e293b; font-size: 1.25rem; font-weight: 700;">
                                        <?php echo htmlspecialchars($solicitud['nombre_estudiante']); ?>
                                        <small style="display: block; font-size: 0.8rem; color: #64748b; font-weight: 400; margin-top: 0.25rem;">
                                            <?php echo ucfirst($solicitud['tipo_solicitud']); ?>
                                        </small>
                                    </h4>
                                    <div style="color: #64748b; font-size: 1rem; display: flex; align-items: center; gap: 0.75rem; font-weight: 500;">
                                        <i class="fas fa-school"></i>
                                        <?php echo htmlspecialchars($solicitud['colegio_nombre']); ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Estado badge mejorado -->
                        <?php
                        $estado = $solicitud['estado'] ?: 'pendiente';
                        $estadoConfig = [
                            'pendiente' => ['color' => '#92400e', 'bg' => '#fef3c7', 'icon' => 'fas fa-clock'],
                            'confirmado' => ['color' => '#166534', 'bg' => '#dcfce7', 'icon' => 'fas fa-check-circle'],
                            'aprobada' => ['color' => '#166534', 'bg' => '#dcfce7', 'icon' => 'fas fa-check-circle'],
                            'cancelado' => ['color' => '#991b1b', 'bg' => '#fee2e2', 'icon' => 'fas fa-times-circle'],
                            'rechazada' => ['color' => '#991b1b', 'bg' => '#fee2e2', 'icon' => 'fas fa-times-circle']
                        ];
                        $config = $estadoConfig[$estado] ?? $estadoConfig['pendiente'];
                        ?>
                        <div style="background: <?php echo $config['bg']; ?>; color: <?php echo $config['color']; ?>; padding: 0.75rem 1.5rem; border-radius: 2rem; font-size: 0.875rem; font-weight: 600; display: flex; align-items: center; gap: 0.75rem; border: 1px solid <?php echo $config['color']; ?>; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);">
                            <i class="<?php echo $config['icon']; ?>"></i>
                            <?php echo ucfirst($estado); ?>
                        </div>
                    </div>
                    
                    <!-- Detalles del agendamiento -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                        <div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 1rem; border-radius: 1rem; border-left: 4px solid #667eea; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);">
                            <div style="font-size: 0.875rem; color: #64748b; margin-bottom: 0.5rem; font-weight: 600;">Grado</div>
                            <div style="font-weight: 700; color: #1e293b; font-size: 1.1rem;"><?php echo ucfirst($solicitud['grado']); ?></div>
                        </div>
                        <div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 1rem; border-radius: 1rem; border-left: 4px solid #10b981; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);">
                            <div style="font-size: 0.875rem; color: #64748b; margin-bottom: 0.5rem; font-weight: 600;">Documento</div>
                            <div style="font-weight: 700; color: #1e293b; font-size: 1.1rem;"><?php echo htmlspecialchars($solicitud['documento_estudiante']); ?></div>
                        </div>
                        <div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 1rem; border-radius: 1rem; border-left: 4px solid #f59e0b; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);">
                            <div style="font-size: 0.875rem; color: #64748b; margin-bottom: 0.5rem; font-weight: 600;">Acudiente</div>
                            <div style="font-weight: 700; color: #1e293b; font-size: 1.1rem;"><?php echo htmlspecialchars($solicitud['nombre_acudiente']); ?></div>
                        </div>
                        <div style="background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%); padding: 1rem; border-radius: 1rem; border-left: 4px solid #8b5cf6; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);">
                            <div style="font-size: 0.875rem; color: #64748b; margin-bottom: 0.5rem; font-weight: 600;">Teléfono</div>
                            <div style="font-weight: 700; color: #1e293b; font-size: 1.1rem;"><?php echo htmlspecialchars($solicitud['telefono_acudiente']); ?></div>
                        </div>
                    </div>
                    
                    <!-- Mensajes de estado -->
                    <?php 
                    $mensajeCampo = $solicitud['tipo_solicitud'] == 'preinscripcion' ? 'mensaje_aprobacion' : 'mensaje_confirmacion';
                    $mensajeValor = $solicitud[$mensajeCampo] ?? '';
                    ?>
                    <?php if (in_array($solicitud['estado'], ['cancelado', 'rechazada']) && !empty($mensajeValor)): ?>
                    <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 0.5rem; padding: 1rem; margin-bottom: 1rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem; color: #991b1b; font-weight: 600; font-size: 0.875rem;">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?php echo $solicitud['tipo_solicitud'] == 'preinscripcion' ? 'Razón de Rechazo' : 'Razón de Cancelación'; ?>
                        </div>
                        <div style="color: #991b1b; font-size: 0.875rem; line-height: 1.5;">
                            <?php echo nl2br(htmlspecialchars($mensajeValor)); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (in_array($solicitud['estado'], ['confirmado', 'aprobada']) && !empty($mensajeValor)): ?>
                    <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 0.5rem; padding: 1rem; margin-bottom: 1rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.5rem; color: #166534; font-weight: 600; font-size: 0.875rem;">
                            <i class="fas fa-check-circle"></i>
                            Mensaje de <?php echo $solicitud['tipo_solicitud'] == 'preinscripcion' ? 'Aprobación' : 'Confirmación'; ?>
                        </div>
                        <div style="color: #166534; font-size: 0.875rem; line-height: 1.5;">
                            <?php echo nl2br(htmlspecialchars($mensajeValor)); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Fechas -->
                    <div style="background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%); padding: 1.5rem; border-radius: 1rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1.5rem; font-size: 1rem; color: #64748b; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);">
                        <div style="display: flex; align-items: center; gap: 0.75rem; font-weight: 600;">
                            <i class="fas fa-calendar-plus" style="color: #667eea;"></i>
                            <strong>Solicitado:</strong> <?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_solicitud'])); ?>
                        </div>
                        <?php if ($solicitud['tipo_solicitud'] == 'agendamiento' && !empty($solicitud['fecha_visita'])): ?>
                        <div style="display: flex; align-items: center; gap: 0.75rem; font-weight: 600;">
                            <i class="fas fa-calendar-day" style="color: #8b5cf6;"></i>
                            <strong>Fecha Visita:</strong> <?php echo date('d/m/Y', strtotime($solicitud['fecha_visita'])); ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($solicitud['tipo_solicitud'] == 'agendamiento' && !empty($solicitud['hora_visita'])): ?>
                        <div style="display: flex; align-items: center; gap: 0.75rem; font-weight: 600;">
                            <i class="fas fa-clock" style="color: #f59e0b;"></i>
                            <strong>Hora Visita:</strong> <?php echo date('H:i', strtotime($solicitud['hora_visita'])); ?>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($solicitud['fecha_revision'])): ?>
                        <div style="display: flex; align-items: center; gap: 0.75rem; font-weight: 600;">
                            <i class="fas fa-clock" style="color: #10b981;"></i>
                            <strong>Revisado:</strong> <?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_revision'])); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<style>
.agendamiento-card {
    background: white;
    border-radius: 0.75rem;
    padding: 1.5rem;
    margin-bottom: 1rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    border-left: 4px solid #e2e8f0;
}

.agendamiento-card.estado-pendiente {
    border-left-color: #f59e0b;
}

.agendamiento-card.estado-confirmado {
    border-left-color: #16a34a;
}

.agendamiento-card.estado-cancelado {
    border-left-color: #dc2626;
}

.agendamiento-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.estudiante-info h4 {
    margin: 0 0 0.5rem 0;
    color: #2d3748;
    font-size: 1.1rem;
}

.colegio-info {
    color: #64748b;
    font-size: 0.9rem;
}

.colegio-info i {
    margin-right: 0.5rem;
}

.estado-badge {
    padding: 0.25rem 0.75rem;
    border-radius: 1rem;
    font-size: 0.8rem;
    font-weight: 600;
}

.estado-badge.estado-pendiente {
    background: #fef3c7;
    color: #92400e;
}

.estado-badge.estado-confirmado {
    background: #d1fae5;
    color: #065f46;
}

.estado-badge.estado-cancelado {
    background: #fee2e2;
    color: #991b1b;
}

.agendamiento-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1rem;
    margin-bottom: 1rem;
}

.detail-item {
    display: flex;
    flex-direction: column;
}

.detail-label {
    font-size: 0.8rem;
    color: #64748b;
    font-weight: 600;
    margin-bottom: 0.25rem;
}

.detail-value {
    color: #2d3748;
    font-weight: 500;
}

.razon-rechazo-card {
    background: #fee2e2;
    border: 1px solid #fecaca;
    border-radius: 0.5rem;
    padding: 1rem;
    margin: 1rem 0;
}

.razon-header {
    color: #dc2626;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.razon-header i {
    margin-right: 0.5rem;
}

.razon-content {
    color: #991b1b;
    line-height: 1.5;
}

.mensaje-aprobacion-card {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 0.5rem;
    padding: 1rem;
    margin: 1rem 0;
}

.mensaje-header {
    color: #16a34a;
    font-weight: 600;
    margin-bottom: 0.5rem;
}

.mensaje-header i {
    margin-right: 0.5rem;
}

.mensaje-content {
    color: #065f46;
    line-height: 1.5;
}

.fecha-solicitud {
    color: #64748b;
    font-size: 0.9rem;
    border-top: 1px solid #e2e8f0;
    padding-top: 1rem;
}

.fecha-solicitud i {
    margin-right: 0.5rem;
}

.empty-state {
    text-align: center;
    padding: 3rem;
    color: #64748b;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    color: #cbd5e1;
}

.empty-state h4 {
    margin: 0 0 0.5rem 0;
    color: #64748b;
}

.empty-state p {
    margin: 0;
    color: #94a3b8;
}
</style> 