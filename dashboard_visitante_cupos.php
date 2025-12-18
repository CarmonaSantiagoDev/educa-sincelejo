<?php
$colegios = getColegios();
?>
<h3>Buscar Cupos Disponibles</h3>
<form id="form-buscar-cupos" style="margin-bottom:2rem;">
    <div style="display:flex;gap:1rem;flex-wrap:wrap;">
        <div>
            <label>Colegio:</label>
            <select id="colegio-cupos" name="colegio_id" required>
                <option value="">Selecciona un colegio</option>
                <?php foreach ($colegios as $c): ?>
                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['nombre']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label>Etapa:</label>
            <select id="etapa-cupos" name="etapa" required>
                <option value="">Selecciona una etapa</option>
                <option value="preescolar">Preescolar</option>
                <option value="primaria">Primaria</option>
                <option value="secundaria">Secundaria</option>
                <option value="media">Media</option>
            </select>
        </div>
        <div>
            <label>Grado:</label>
            <select id="grado-cupos" name="grado">
                <option value="">Todos los grados</option>
            </select>
        </div>
        <button type="submit" class="btn-login"><i class="fas fa-search"></i> Consultar</button>
    </div>
</form>
<div id="resultado-cupos"></div>

<style>
.cupos-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1.5rem;
    background: white;
    border-radius: 0.75rem;
    overflow: hidden;
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.cupos-table th {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 1rem;
    text-align: left;
    font-weight: 600;
    font-size: 0.9rem;
}

.cupos-table td {
    padding: 1rem;
    border-bottom: 1px solid #e2e8f0;
    font-size: 0.9rem;
}

.cupos-table tr:last-child td {
    border-bottom: none;
}

.cupos-table tr:hover {
    background-color: #f7fafc;
}

.grado-cell {
    font-weight: 600;
    color: #2d3748;
}

.disponibles-cell {
    font-weight: 600;
    color: #059669;
}

.ocupados-cell {
    color: #dc2626;
}

.total-cell {
    font-weight: 600;
    color: #2563eb;
}

.cupos-header {
    background: #f8fafc;
    padding: 1.5rem;
    border-radius: 0.75rem;
    margin-bottom: 1rem;
    border-left: 4px solid #667eea;
}

.cupos-header h4 {
    margin: 0 0 0.5rem 0;
    color: #2d3748;
    font-size: 1.1rem;
}

.cupos-header p {
    margin: 0;
    color: #64748b;
    font-size: 0.9rem;
}

.no-cupos {
    text-align: center;
    padding: 2rem;
    background: #f8fafc;
    border-radius: 0.75rem;
    color: #64748b;
    border: 2px dashed #cbd5e1;
}

.loading-cupos {
    text-align: center;
    padding: 2rem;
    color: #64748b;
}

.loading-cupos i {
    font-size: 1.5rem;
    margin-bottom: 0.5rem;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.estado-disponible {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: 1rem;
    font-size: 0.8rem;
    font-weight: 600;
    background: #d1fae5;
    color: #065f46;
}

.estado-limitado {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: 1rem;
    font-size: 0.8rem;
    font-weight: 600;
    background: #fef3c7;
    color: #92400e;
}

.estado-completo {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: 1rem;
    font-size: 0.8rem;
    font-weight: 600;
    background: #fee2e2;
    color: #991b1b;
}
</style>

<script>
// Configuración de grados por etapa
const gradosPorEtapa = {
    'preescolar': ['Transición', '1'],
    'primaria': ['2', '3', '4', '5'],
    'secundaria': ['6', '7', '8', '9'],
    'media': ['10', '11']
};

// Función para actualizar los grados según la etapa seleccionada
function actualizarGrados() {
    const etapa = document.getElementById('etapa-cupos').value;
    const gradoSelect = document.getElementById('grado-cupos');
    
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
document.getElementById('etapa-cupos').addEventListener('change', actualizarGrados);

// Función para ordenar cupos por etapa y grado
function ordenarCuposPorEtapa(cupos, etapa) {
    const ordenGrados = gradosPorEtapa[etapa] || [];
    
    return cupos.sort((a, b) => {
        const indexA = ordenGrados.indexOf(a.grado);
        const indexB = ordenGrados.indexOf(b.grado);
        
        if (indexA === -1 && indexB === -1) return 0;
        if (indexA === -1) return 1;
        if (indexB === -1) return -1;
        
        return indexA - indexB;
    });
}

document.getElementById('form-buscar-cupos').addEventListener('submit', async function(e) {
    e.preventDefault();
    const colegioId = document.getElementById('colegio-cupos').value;
    const etapa = document.getElementById('etapa-cupos').value;
    const grado = document.getElementById('grado-cupos').value;
    const colegioSelect = document.getElementById('colegio-cupos');
    const etapaSelect = document.getElementById('etapa-cupos');
    const colegioNombre = colegioSelect.options[colegioSelect.selectedIndex].text;
    const etapaNombre = etapaSelect.options[etapaSelect.selectedIndex].text;
    
    const resultadoDiv = document.getElementById('resultado-cupos');
    resultadoDiv.innerHTML = '<div class="loading-cupos"><i class="fas fa-spinner"></i><br>Cargando cupos...</div>';
    
    try {
        let url = `api/cupos.php?colegio_id=${colegioId}&etapa=${etapa}`;
        if (grado) {
            url += `&grado=${grado}`;
        }
        
        const res = await fetch(url);
        const data = await res.json();
        
        if (data.success && data.cupos && data.cupos.length > 0) {
            // Ordenar cupos por etapa y grado
            const cuposOrdenados = ordenarCuposPorEtapa(data.cupos, etapa);
            
            let html = `
                <div class="cupos-header">
                    <h4><i class="fas fa-school"></i> ${colegioNombre}</h4>
                    <p><i class="fas fa-graduation-cap"></i> Etapa: ${etapaNombre}${grado ? ` - Grado ${grado}` : ''}</p>
                </div>
                <table class="cupos-table">
                    <thead>
                        <tr>
                            <th><i class="fas fa-sort-numeric-up"></i> Grado</th>
                            <th><i class="fas fa-check-circle"></i> Disponibles</th>
                            <th><i class="fas fa-users"></i> Ocupados</th>
                            <th><i class="fas fa-calculator"></i> Total</th>
                            <th><i class="fas fa-info-circle"></i> Estado</th>
                        </tr>
                    </thead>
                    <tbody>
            `;
            
            cuposOrdenados.forEach(cupo => {
                const disponibles = parseInt(cupo.cupos_disponibles);
                const ocupados = parseInt(cupo.cupos_ocupados);
                const total = parseInt(cupo.cupos_total);
                
                let estadoClass = '';
                let estadoText = '';
                
                if (disponibles === 0) {
                    estadoClass = 'estado-completo';
                    estadoText = 'Completo';
                } else if (disponibles <= 5) {
                    estadoClass = 'estado-limitado';
                    estadoText = 'Limitado';
                } else {
                    estadoClass = 'estado-disponible';
                    estadoText = 'Disponible';
                }
                
                html += `
                    <tr>
                        <td class="grado-cell">
                            <strong>Grado ${cupo.grado}</strong>
                        </td>
                        <td class="disponibles-cell">${disponibles}</td>
                        <td class="ocupados-cell">${ocupados}</td>
                        <td class="total-cell">${total}</td>
                        <td><span class="${estadoClass}">${estadoText}</span></td>
                    </tr>
                `;
            });
            
            html += `
                    </tbody>
                </table>
                <div style="margin-top: 1rem; padding: 1rem; background: #f8fafc; border-radius: 0.5rem; font-size: 0.9rem; color: #64748b;">
                    <i class="fas fa-info-circle"></i> 
                    <strong>Leyenda:</strong> 
                    <span class="estado-disponible">Disponible</span> - Más de 5 cupos disponibles | 
                    <span class="estado-limitado">Limitado</span> - 5 o menos cupos disponibles | 
                    <span class="estado-completo">Completo</span> - Sin cupos disponibles
                </div>
            `;
            
            resultadoDiv.innerHTML = html;
        } else {
            resultadoDiv.innerHTML = `
                <div class="no-cupos">
                    <i class="fas fa-exclamation-triangle" style="font-size: 2rem; margin-bottom: 1rem; color: #f59e0b;"></i>
                    <h4>No hay cupos disponibles</h4>
                    <p>No se encontraron cupos para ${colegioNombre} en la etapa ${etapaNombre}${grado ? ` grado ${grado}` : ''}.</p>
                    <p>Te recomendamos contactar directamente al colegio para más información.</p>
                </div>
            `;
        }
    } catch (err) {
        resultadoDiv.innerHTML = `
            <div class="no-cupos">
                <i class="fas fa-exclamation-circle" style="font-size: 2rem; margin-bottom: 1rem; color: #dc2626;"></i>
                <h4>Error al consultar cupos</h4>
                <p>Hubo un problema al obtener la información. Intenta de nuevo.</p>
            </div>
        `;
        console.error('Error:', err);
    }
});
</script> 