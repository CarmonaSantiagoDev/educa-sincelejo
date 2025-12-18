/**
 * main.js - Lógica principal para Educa Sincelejo
 */

document.addEventListener('DOMContentLoaded', function () {
    // Inicializar tooltips, listeners globales, etc.
    console.log('✅ Educa Sincelejo: Main JS cargado');
});

/**
 * Muestra el modal de cupos disponibles para un colegio
 * @param {number} colegioId 
 * @param {string} nombreColegio 
 */
window.mostrarModalCuposDisponibles = function (colegioId, nombreColegio) {
    console.log('🔍 Abriendo modal de cupos para:', { colegioId, nombreColegio });

    // Eliminar cualquier modal existente
    const modalExistente = document.getElementById('modal-cupos-disponibles');
    if (modalExistente) {
        modalExistente.remove();
    }

    // Crear modal
    const modalHtml = `
        <div id="modal-cupos-disponibles" class="modal-overlay">
            <div class="modal-content animate-pop-in">
                <button onclick="window.cerrarModalCuposDisponibles()" class="modal-close-btn">&times;</button>
                
                <div class="modal-header">
                    <h3 class="text-success"><i class="fas fa-users"></i> Cupos Disponibles - ${nombreColegio}</h3>
                </div>
                
                <div class="modal-body">
                    <form id="form-buscar-cupos-disponibles" class="search-form">
                        <div class="form-row">
                            <div class="form-col">
                                <label>Etapa:</label>
                                <select id="etapa-cupos-disponibles" name="etapa" required class="form-select">
                                    <option value="">Selecciona una etapa</option>
                                    <option value="Preescolar">Preescolar</option>
                                    <option value="Primaria">Primaria</option>
                                    <option value="Secundaria">Secundaria</option>
                                </select>
                            </div>
                            <div class="form-col">
                                <label>Grado:</label>
                                <select id="grado-cupos-disponibles" name="grado" class="form-select">
                                    <option value="">Todos los grados</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-success btn-search">
                                <i class="fas fa-search"></i> Ver Cupos
                            </button>
                        </div>
                    </form>
                    
                    <div id="resultado-cupos-disponibles" class="search-results-placeholder">
                        <i class="fas fa-info-circle text-success" style="font-size: 2rem;"></i>
                        <p>Selecciona una etapa para ver los cupos disponibles</p>
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML('beforeend', modalHtml);

    // Configurar listeners del modal
    setupModalCuposDisponiblesListeners(colegioId);
};

window.cerrarModalCuposDisponibles = function () {
    const modal = document.getElementById('modal-cupos-disponibles');
    if (modal) {
        modal.classList.add('fade-out'); // Clase para animación de salida si se desea implementar CSS
        setTimeout(() => modal.remove(), 200); // Pequeño delay para la animación
    }
};

function setupModalCuposDisponiblesListeners(colegioId) {
    const etapaSelect = document.getElementById('etapa-cupos-disponibles');
    const gradoSelect = document.getElementById('grado-cupos-disponibles');
    const form = document.getElementById('form-buscar-cupos-disponibles');
    const resultadoDiv = document.getElementById('resultado-cupos-disponibles');

    const gradosPorEtapa = {
        'Preescolar': ['Transición', '1'],
        'Primaria': ['2', '3', '4', '5', '6'],
        'Secundaria': ['7', '8', '9', '10', '11']
    };

    // Actualizar grados al cambiar etapa
    if (etapaSelect) {
        etapaSelect.addEventListener('change', function () {
            const etapa = this.value;
            gradoSelect.innerHTML = '<option value="">Todos los grados</option>';

            if (gradosPorEtapa[etapa]) {
                gradosPorEtapa[etapa].forEach(grado => {
                    const option = document.createElement('option');
                    option.value = grado;
                    option.textContent = `Grado ${grado}`;
                    gradoSelect.appendChild(option);
                });
            }
        });
    }

    // Manejar envío del formulario
    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const etapa = etapaSelect.value;
            const grado = gradoSelect.value;

            if (!etapa) {
                resultadoDiv.innerHTML = '<div class="alert alert-error">Por favor selecciona una etapa</div>';
                return;
            }

            // Simulación de carga
            resultadoDiv.innerHTML = '<div class="loader-spinner"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>';

            // Aquí idealmente haríamos un fetch a la API
            // Por ahora usamos la lógica de prueba (pero optimizada)
            setTimeout(() => {
                const cupos = generarCuposPrueba(etapa, grado);
                mostrarResultadosCupos(cupos, etapa, grado, resultadoDiv);
            }, 300); // Delay mínimo para feedback visual
        });
    }
}

function generarCuposPrueba(etapa, gradoEspecifico) {
    const cupos = [];
    const gradosPorEtapa = {
        'Preescolar': ['Transición', '1'],
        'Primaria': ['2', '3', '4', '5', '6'],
        'Secundaria': ['7', '8', '9', '10', '11']
    };

    const grados = gradoEspecifico ? [gradoEspecifico] : gradosPorEtapa[etapa];

    if (grados) {
        grados.forEach(grado => {
            const cuposTotal = Math.floor(Math.random() * 30) + 20;
            const cuposOcupados = Math.floor(Math.random() * (cuposTotal * 0.8));
            const cuposDisponibles = cuposTotal - cuposOcupados;

            cupos.push({
                grado: grado,
                cupos_disponibles: cuposDisponibles,
                cupos_ocupados: cuposOcupados,
                cupos_total: cuposTotal
            });
        });
    }
    return cupos;
}

function mostrarResultadosCupos(cupos, etapa, grado, container) {
    if (cupos.length === 0) {
        container.innerHTML = '<div class="alert alert-info">No se encontraron datos.</div>';
        return;
    }

    let html = `
        <div class="results-header">
            <h4><i class="fas fa-graduation-cap"></i> Etapa: ${etapa}${grado ? ` - Grado ${grado}` : ''}</h4>
        </div>
        <div class="table-responsive">
            <table class="cupos-table">
                <thead>
                    <tr>
                        <th>Grado</th>
                        <th>Disponibles</th>
                        <th>Ocupados</th>
                        <th>Total</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
    `;

    cupos.forEach(cupo => {
        let estadoClass = 'status-success';
        let estadoText = 'Disponible';

        if (cupo.cupos_disponibles === 0) {
            estadoClass = 'status-error';
            estadoText = 'Completo';
        } else if (cupo.cupos_disponibles <= 5) {
            estadoClass = 'status-warning';
            estadoText = 'Limitado';
        }

        html += `
            <tr>
                <td class="font-bold">Grado ${cupo.grado}</td>
                <td class="text-success font-bold">${cupo.cupos_disponibles}</td>
                <td class="text-muted">${cupo.cupos_ocupados}</td>
                <td>${cupo.cupos_total}</td>
                <td><span class="badge ${estadoClass}">${estadoText}</span></td>
            </tr>
        `;
    });

    html += '</tbody></table></div>';
    container.innerHTML = html;
}

/**
 * Muestra modal con detalles completos del colegio
 * @param {Object} colegio 
 */
window.mostrarModalColegio = function (colegio) {
    console.log('Mostrar colegio:', colegio);

    // Crear el modal si no existe en el DOM (o limpiar el existente)
    // Nota: El HTML original usa estructura específica, aquí la recreamos dinámicamente
    // para evitar dependencias de HTML estático oculto.

    let modal = document.getElementById('modal-colegio');
    if (!modal) {
        // Crear estructura básica del modal si no existe
        const modalHtml = `
            <div id="modal-colegio" class="modal-overlay" style="display:flex;">
                <div class="modal-content animate-pop-in">
                    <button onclick="window.cerrarModalColegio()" class="modal-close-btn">&times;</button>
                    <div id="modal-colegio-body"></div>
                </div>
            </div>
        `;
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        modal = document.getElementById('modal-colegio');
    }

    let html = '';

    // Imagen principal
    if (colegio.imagen) {
        html += `<img src="${colegio.imagen}" alt="Foto de ${colegio.nombre}" style="width:100%;max-width:500px;max-height:320px;object-fit:cover;border-radius:0.9rem;margin:0 auto 1.5rem auto;display:block;box-shadow:0 5px 20px rgba(37,99,235,0.18);">`;
    }

    // Título y datos básicos
    html += `<h2 style="color:#2563eb;margin-bottom:0.7rem;">${colegio.nombre}</h2>`;
    html += `<div style="margin-bottom:0.5rem;"><strong>Tipo:</strong> <span class="badge ${colegio.tipo === 'privado' ? 'status-warning' : 'status-success'}">${colegio.tipo}</span></div>`;
    html += `<div style="margin-bottom:0.5rem;"><strong>Zona:</strong> ${colegio.zona}</div>`;
    html += `<div style="margin-bottom:0.5rem;"><strong>Jornada:</strong> ${colegio.jornada}</div>`;
    html += `<div style="margin-bottom:0.5rem;"><strong>Dirección:</strong> <input id='input-direccion-colegio' type='text' value='${colegio.direccion}' style='width:80%;padding:0.5rem;border-radius:0.3rem;border:1px solid #cbd5e1;font-size:1rem;' readonly></div>`;

    // Estado de agendamientos
    if (colegio.agendamientos_activos !== undefined) {
        const estado = colegio.agendamientos_activos ? 'Habilitados' : 'Deshabilitados';
        const colorClass = colegio.agendamientos_activos ? 'text-success' : 'text-danger';
        const bgClass = colegio.agendamientos_activos ? 'status-success' : 'status-error';

        html += `<div style="margin-top:1rem;padding:1rem;background:${colegio.agendamientos_activos ? '#f0fdf4' : '#fef2f2'};border-radius:0.5rem;">`;
        html += `<h4 class="${colorClass}"><i class="fas fa-calendar-check"></i> Estado de Agendamientos</h4>`;
        html += `<div style="margin-bottom:0.5rem;"><strong>Estado:</strong> <span class="badge ${bgClass}">${estado}</span></div>`;
        html += `<p class="text-muted small">${colegio.agendamientos_activos ? 'Puedes solicitar una visita al colegio' : 'Los agendamientos están temporalmente deshabilitados'}</p>`;
        html += `</div>`;
    }

    // Costos (Privados)
    if (colegio.tipo === 'privado' && (colegio.valor_matricula > 0 || colegio.costo_mensual > 0)) {
        html += `<div style="margin-top:1rem;padding:1rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:0.5rem;">`;
        html += `<h4 class="text-success"><i class="fas fa-dollar-sign"></i> Información de Costos</h4>`;

        if (colegio.valor_matricula && colegio.valor_matricula > 0) {
            html += `<div style="margin-bottom:0.5rem;"><strong>Matrícula:</strong> $${parseFloat(colegio.valor_matricula).toLocaleString('es-CO')}</div>`;
        }
        if (colegio.costo_mensual && colegio.costo_mensual > 0) {
            html += `<div style="margin-bottom:0.5rem;"><strong>Mensualidad:</strong> $${parseFloat(colegio.costo_mensual).toLocaleString('es-CO')}</div>`;
        }
        html += `</div>`;
    }

    // Mapa
    html += `<div style="margin:1.2rem 0 0.5rem 0;"><strong>Ubicación:</strong></div>`;
    html += `<iframe id='iframe-maps-colegio' width="100%" height="250" style="border:0;border-radius:0.7rem;" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=${encodeURIComponent(colegio.direccion + ', Sincelejo, Sucre, Colombia')}&output=embed"></iframe>`;
    html += `<div style='margin-top:0.5rem;text-align:right;'><button onclick='window.actualizarMapaColegio()' class="btn btn-primary btn-sm">Abrir en Google Maps</button></div>`;

    const body = document.getElementById('modal-colegio-body');
    if (body) {
        body.innerHTML = html;
        modal.style.display = 'flex';
    }
};

window.cerrarModalColegio = function () {
    const modal = document.getElementById('modal-colegio');
    if (modal) {
        modal.style.display = 'none';
        modal.remove(); // Remover para limpiar
    }
};

window.actualizarMapaColegio = function () {
    const input = document.getElementById('input-direccion-colegio');
    const direccion = input ? input.value : '';
    console.log("Dirección para mapa:", direccion);
    if (!direccion) return;
    const query = encodeURIComponent(direccion + ', Sincelejo, Sucre, Colombia');
    const url = 'https://www.google.com/maps/search/?api=1&query=' + query;
    window.open(url, '_blank');
};

window.requerirLogin = function (mensaje) {
    const confirmacion = confirm(mensaje + "\n\n¿Deseas ir a iniciar sesión ahora?");
    if (confirmacion) {
        window.location.href = 'login_visitante.php';
    }
};

window.limpiarFiltros = function () {
    // Si la función está definida en el HTML se usa esa, sino esta genérica
    // Redirigir a la misma página sin parámetros GET
    const url = window.location.href.split('?')[0];
    window.location.href = url;
};

// Cerrar modales con tecla Escape
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        if (typeof window.cerrarModalColegio === 'function') window.cerrarModalColegio();
        if (typeof window.cerrarModalCuposDisponibles === 'function') window.cerrarModalCuposDisponibles();
    }
});

// Cerrar modales click fuera
document.addEventListener('click', function (e) {
    const modals = ['modal-colegio', 'modal-cupos-disponibles'];
    modals.forEach(id => {
        const modal = document.getElementById(id);
        if (modal && e.target === modal) {
            if (id === 'modal-colegio' && typeof window.cerrarModalColegio === 'function') window.cerrarModalColegio();
            if (id === 'modal-cupos-disponibles' && typeof window.cerrarModalCuposDisponibles === 'function') window.cerrarModalCuposDisponibles();
        }
    });
});
