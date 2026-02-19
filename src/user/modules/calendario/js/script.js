document.addEventListener('DOMContentLoaded', function() {
    // Elementos principales
    const calendarEl = document.getElementById('calendar');
    const container = document.getElementById('calendarContainer');
    const bgSelect = document.getElementById('bgSelect');
    const bgUpload = document.getElementById('bgUpload');
    const exportBtn = document.getElementById('exportBtn');
    const exportPdfBtn = document.getElementById('exportPdfBtn');
    const printBtn = document.getElementById('printBtn');
    const viewBtns = document.querySelectorAll('.viewBtn');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const todayBtn = document.getElementById('todayBtn');
    const monthSelect = document.getElementById('monthSelect');
    const yearSelect = document.getElementById('yearSelect');
    
    // Elementos de estadísticas
    const totalEventsEl = document.getElementById('totalEvents');
    const thisMonthEventsEl = document.getElementById('thisMonthEvents');
    const nextEventEl = document.getElementById('nextEvent');
    
    // Estado global
    let calendarInstance = null;
    let currentDate = new Date();
    let eventosMapGlobal = {};
    let allEvents = [];
    // Loader simple para navegación
    function ensureLoader() {
        if (!document.getElementById('calendarLoader')) {
            const loader = document.createElement('div');
            loader.id = 'calendarLoader';
            loader.style.position = 'absolute';
            loader.style.top = '0';
            loader.style.left = '0';
            loader.style.right = '0';
            loader.style.bottom = '0';
            loader.style.display = 'none';
            loader.style.alignItems = 'center';
            loader.style.justifyContent = 'center';
            loader.style.background = 'rgba(255,255,255,0.7)';
            loader.style.zIndex = '9999';
            loader.innerHTML = '<div style="padding:14px 20px;border-radius:8px;background:#fff;border:1px solid #eee;box-shadow:0 6px 18px rgba(0,0,0,0.06);font-weight:600;color:#333">Cargando...</div>';
            container.style.position = container.style.position || 'relative';
            container.appendChild(loader);
        }
    }

    function showLoader() {
        ensureLoader();
        const l = document.getElementById('calendarLoader');
        if (l) l.style.display = 'flex';
    }

    function hideLoader(delay = 250) {
        const l = document.getElementById('calendarLoader');
        if (!l) return;
        setTimeout(() => { l.style.display = 'none'; }, delay);
    }
    
    // Colores por categoría
    const eventColors = {
        'regular': '#3b82f6',    // Azul - Jornada Regular
        'special': '#10b981',    // Verde - Jornada Especial
        'volunteer': '#8b5cf6',  // Púrpura - Voluntariado
        'adoption': '#f59e0b'    // Amarillo - Adopciones
    };
    
    // Inicializar calendario
    initCalendar();
    
    // ===== FUNCIONES PRINCIPALES =====
    
    async function initCalendar() {
        try {
            // Cargar jornadas desde API
            const response = await fetch('/proyecto-refugio/src/user/api/get_jornadas.php');
            const jornadas = await response.json();
            
            if (!Array.isArray(jornadas)) {
                throw new Error('Formato de datos inválido');
            }
            
            allEvents = jornadas;
            eventosMapGlobal = buildEventMap(jornadas);
            
            // Actualizar estadísticas
            updateStats(jornadas);
            
            // Configurar selects de fecha
            setupDateSelectors();
            
            // Inicializar FullCalendar
            initFullCalendar(jornadas);
            
            // Configurar controles
            setupControls();
            
        } catch (error) {
            console.error('Error al inicializar calendario:', error);
            showNotification('Error al cargar las jornadas', 'error');
            container.innerHTML = `
                <div class="error-container">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h3>Error al cargar el calendario</h3>
                    <p>${error.message}</p>
                    <button onclick="location.reload()" class="btn btn-primary">
                        <i class="fas fa-redo"></i> Reintentar
                    </button>
                </div>
            `;
        }
    }
    
    function initFullCalendar(jornadas) {
        if (typeof FullCalendar === 'undefined') {
            renderFallbackCalendar();
            return;
        }
        
        // Transformar jornadas a eventos de FullCalendar
        const events = jornadas.map(jornada => ({
            id: jornada.id_jornada,
            title: jornada.titulo || 'Jornada',
            start: `${jornada.fecha}T${jornada.hora_inicio || '09:00'}`,
            end: `${jornada.fecha}T${jornada.hora_fin || '17:00'}`,
            color: getEventColor(jornada),
            textColor: 'white',
            extendedProps: {
                descripcion: jornada.descripcion || '',
                ubicacion: jornada.ubicacion || '',
                tipo: jornada.tipo || 'regular',
                contacto: jornada.contacto || ''
            },
            classNames: [`fc-event-${jornada.tipo || 'regular'}`]
        }));
        
        // Configuración de FullCalendar
        const calendarOptions = {
            initialView: 'dayGridMonth',
            headerToolbar: false,
            locale: 'es',
            firstDay: 1,
            events: events,
            initialDate: currentDate,
            height: 'auto',
            editable: false,
            selectable: false,
            dayMaxEvents: 3,
            eventTimeFormat: {
                hour: '2-digit',
                minute: '2-digit',
                meridiem: false
            },
            eventClick: function(info) {
                showEventDetails(info.event);
            },
            datesSet: function(info) {
                currentDate = info.start;
                updateDateSelectors(info.start);
                updateMonthStats(info.start);
            }
        };
        
        try {
            calendarInstance = new FullCalendar.Calendar(calendarEl, calendarOptions);
            calendarInstance.render();
        } catch (error) {
            console.error('Error con FullCalendar:', error);
            renderFallbackCalendar();
        }
    }
    
    function renderFallbackCalendar() {
        const view = document.querySelector('.viewBtn.active').dataset.view;
        
        switch(view) {
            case 'yearView':
                renderYearView();
                break;
            case 'timeGridDay':
                renderDayView();
                break;
            case 'listMonth':
                renderListView();
                break;
            default:
                renderMonthView();
        }
    }
    
    function renderYearView() {
        const year = currentDate.getFullYear();
        const today = new Date();
        let html = `
            <div class="year-view-container">
                <div class="year-header">
                    <h2><i class="fas fa-calendar-alt"></i> ${year}</h2>
                </div>
                <div class="year-grid">
        `;
        
        for (let month = 0; month < 12; month++) {
            html += renderYearMonthCard(year, month, today);
        }
        
        html += `</div></div>`;
        container.innerHTML = html;
        attachYearViewEvents();
    }

    function renderYearMonthCard(year, month, today) {
        const monthDate = new Date(year, month, 1);
        const monthName = monthDate.toLocaleDateString('es-ES', { 
            month: 'long' 
        });
        
        return `
            <div class="year-month-card">
                <div class="year-month-header">
                    <h3>${monthName.charAt(0).toUpperCase() + monthName.slice(1)}</h3>
                </div>
                <div class="year-month-calendar">
                    ${renderMiniMonthCalendar(year, month, today)}
                </div>
            </div>
        `;
    }
    
    function renderMiniMonthCalendar(year, month, today) {
        const firstDay = new Date(year, month, 1);
        const lastDay = new Date(year, month + 1, 0);
        
        // Ajuste para que la semana empiece en Lunes
        let startDay = firstDay.getDay();
        if (startDay === 0) startDay = 6; // Domingo va al final
        else startDay -= 1; // Lunes=0, Martes=1, etc.
        
        const totalDays = lastDay.getDate();
        
        // Nombres abreviados de días (Lunes a Domingo)
        const daysHeader = ['L', 'M', 'X', 'J', 'V', 'S', 'D'];
        
        let html = `
            <table>
                <thead>
                    <tr>
                        ${daysHeader.map(day => `<th>${day}</th>`).join('')}
                    </tr>
                </thead>
                <tbody>
                    <tr>
        `;
        
        // Días vacíos al inicio
        for (let i = 0; i < startDay; i++) {
            html += '<td></td>';
        }
        
        // Días del mes
        for (let day = 1; day <= totalDays; day++) {
            const date = new Date(year, month, day);
            const dateStr = date.toISOString().split('T')[0];
            const events = eventosMapGlobal[dateStr] || [];
            const hasEvent = events.length > 0;
            
            const isToday = today.getFullYear() === year && 
                           today.getMonth() === month && 
                           today.getDate() === day;
            
            const isWeekend = date.getDay() === 0 || date.getDay() === 6;
            
            let cellClass = '';
            if (isToday) cellClass += ' today';
            if (isWeekend) cellClass += ' weekend';
            if (hasEvent) cellClass += ' has-event';
            
            html += `
                <td class="${cellClass.trim()}" data-fecha="${dateStr}" 
                    title="${hasEvent ? `${events.length} evento(s)` : 'Sin eventos'}">
                    <span class="day-number">${day}</span>
                    ${hasEvent ? renderEventDots(events) : ''}
                </td>
            `;
            
            // Nueva fila cada 7 días
            if ((startDay + day) % 7 === 0 && day !== totalDays) {
                html += '</tr><tr>';
            }
        }
        
        // Días vacíos al final
        const totalCells = startDay + totalDays;
        const remainingCells = 7 - (totalCells % 7);
        if (remainingCells < 7) {
            for (let i = 0; i < remainingCells; i++) {
                html += '<td></td>';
            }
        }
        
        html += '</tr></tbody></table>';
        return html;
    }
    
    function renderEventDots(events) {
        // Agrupar eventos por tipo y mostrar máximo 3 puntos
        const eventTypes = {};
        events.slice(0, 3).forEach(event => {
            const tipo = event.tipo || 'regular';
            if (!eventTypes[tipo]) eventTypes[tipo] = 0;
            eventTypes[tipo]++;
        });
        
        const dots = Object.keys(eventTypes).map(tipo => 
            `<div class="year-event-dot ${tipo}" title="${eventTypes[tipo]} ${tipo}"></div>`
        ).join('');
        
        return `<div class="event-dots">${dots}</div>`;
    }
    
    function attachYearViewEvents() {
        const dayCells = container.querySelectorAll('td[data-fecha]');
        dayCells.forEach(cell => {
            cell.addEventListener('click', function() {
                const fecha = this.dataset.fecha;
                const events = eventosMapGlobal[fecha] || [];
                showEventModal(fecha, events);
            });
        });
    }
    
    function updateStats(jornadas) {
        if (!jornadas.length) {
            if (totalEventsEl) totalEventsEl.textContent = '0';
            if (thisMonthEventsEl) thisMonthEventsEl.textContent = '0';
            if (nextEventEl) nextEventEl.textContent = '-';
            return;
        }

        // Total de eventos
        if (totalEventsEl) totalEventsEl.textContent = jornadas.length;
        
        // Eventos de este mes
        const now = new Date();
        const thisMonth = now.getMonth();
        const thisYear = now.getFullYear();
        
        const thisMonthEvents = jornadas.filter(j => {
            const eventDate = new Date(j.fecha);
            return eventDate.getMonth() === thisMonth && 
                   eventDate.getFullYear() === thisYear;
        }).length;
        
        if (thisMonthEventsEl) thisMonthEventsEl.textContent = thisMonthEvents;
        
        // Próximo evento
        const futureEvents = jornadas
            .filter(j => new Date(j.fecha) >= now)
            .sort((a, b) => new Date(a.fecha) - new Date(b.fecha));
        
        if (futureEvents.length > 0) {
            const nextEvent = futureEvents[0];
            const eventDate = new Date(nextEvent.fecha);
            const daysDiff = Math.ceil((eventDate - now) / (1000 * 60 * 60 * 24));
            
            if (nextEventEl) {
                if (daysDiff === 0) {
                    nextEventEl.textContent = 'Hoy';
                } else if (daysDiff === 1) {
                    nextEventEl.textContent = 'Mañana';
                } else {
                    nextEventEl.textContent = `En ${daysDiff} días`;
                }
            }
        } else {
            if (nextEventEl) nextEventEl.textContent = 'No hay próximas';
        }
    }
    
    function updateMonthStats(date) {
        const month = date.getMonth();
        const year = date.getFullYear();
        
        const monthEvents = allEvents.filter(j => {
            const eventDate = new Date(j.fecha);
            return eventDate.getMonth() === month && 
                   eventDate.getFullYear() === year;
        }).length;
        
        // Actualizar estadística si estamos en el mes actual
        const now = new Date();
        if (month === now.getMonth() && year === now.getFullYear()) {
            if (thisMonthEventsEl) thisMonthEventsEl.textContent = monthEvents;
        }
    }
    
    function setupDateSelectors() {
        // Mes actual
        monthSelect.value = currentDate.getMonth() + 1;
        
        // Año actual
        yearSelect.value = currentDate.getFullYear();
        
        // Event listeners
        monthSelect.addEventListener('change', handleDateChange);
        yearSelect.addEventListener('change', handleDateChange);
        // Botón "Ir"
        const goBtn = document.getElementById('goToDateBtn');
        if (goBtn) goBtn.addEventListener('click', handleDateChange);
    }
    
    function updateDateSelectors(date) {
        monthSelect.value = date.getMonth() + 1;
        yearSelect.value = date.getFullYear();
    }
    
    function handleDateChange() {
        const month = parseInt(monthSelect.value) - 1;
        const year = parseInt(yearSelect.value);
        const newDate = new Date(year, month, 1);

        // Determinar vista activa (por defecto la de FullCalendar)
        const activeView = document.querySelector('.viewBtn.active')?.dataset.view;

        // Actualizar la fecha actual y navegar según la vista
        currentDate = newDate;
        if (calendarInstance) {
            if (activeView === 'yearView') {
                // Si estamos en la vista año (fallback), re-renderizar la vista de año
                showLoader();
                renderYearView();
                hideLoader(150);
            } else {
                // Para FullCalendar, usar gotoDate
                try {
                    showLoader();
                    calendarInstance.gotoDate(newDate);
                    hideLoader(300);
                } catch (e) {
                    console.error('Error navegando a la fecha:', e);
                    hideLoader(0);
                }
            }
        } else {
            // Si no hay instancia de FullCalendar, usar el fallback
            showLoader();
            renderFallbackCalendar();
            hideLoader(150);
        }

        updateDateSelectors(newDate);
    }
    
    function setupControls() {
        // Navegación
        prevBtn.addEventListener('click', () => navigate(-1));
        nextBtn.addEventListener('click', () => navigate(1));
        todayBtn.addEventListener('click', goToToday);
        
        // Vistas
        viewBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                viewBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                // Sincronizar la fecha actual con los selects antes de cambiar de vista
                const month = parseInt(monthSelect.value) - 1;
                const year = parseInt(yearSelect.value);
                currentDate = new Date(year, month, 1);
                changeView(this.dataset.view);
            });
        });
        
        // Fondo
        bgSelect.addEventListener('change', handleBackgroundChange);
        bgUpload.addEventListener('change', handleBackgroundUpload);
        
        // Exportación
        exportBtn.addEventListener('click', exportAsPNG);
        exportPdfBtn.addEventListener('click', exportAsPDF);
        printBtn.addEventListener('click', printCalendar);
    }
    
    function navigate(direction) {
        const view = document.querySelector('.viewBtn.active').dataset.view;
        
        if (calendarInstance) {
            if (view === 'yearView') {
                currentDate.setFullYear(currentDate.getFullYear() + direction);
                showLoader();
                renderYearView();
                hideLoader(150);
            } else {
                try {
                    showLoader();
                    calendarInstance[direction > 0 ? 'next' : 'prev']();
                    hideLoader(300);
                } catch (e) {
                    console.error('Error navegando con FullCalendar:', e);
                    hideLoader(0);
                }
            }
        } else {
            if (view === 'yearView') {
                currentDate.setFullYear(currentDate.getFullYear() + direction);
                showLoader();
                renderYearView();
                hideLoader(150);
            } else {
                currentDate.setMonth(currentDate.getMonth() + direction);
                showLoader();
                renderFallbackCalendar();
                hideLoader(150);
            }
        }
        
        updateDateSelectors(currentDate);
    }
    
    function goToToday() {
        currentDate = new Date();
        
        if (calendarInstance) {
            try {
                showLoader();
                calendarInstance.today();
                hideLoader(250);
            } catch (e) {
                console.error('Error al volver a hoy:', e);
                hideLoader(0);
            }
        } else {
            renderFallbackCalendar();
        }
        
        updateDateSelectors(currentDate);
        showNotification('Has vuelto a la fecha actual', 'success');
    }
    
    function goToDate(date) {
        currentDate = date;
        
        if (calendarInstance) {
            try {
                showLoader();
                calendarInstance.gotoDate(date);
                hideLoader(300);
            } catch (e) {
                console.error('Error al ir a fecha:', e);
                hideLoader(0);
            }
        } else {
            renderFallbackCalendar();
        }
        
        updateDateSelectors(date);
    }
    
    function changeView(view) {
        if (calendarInstance) {
            if (view === 'yearView') {
                renderYearView();
            } else {
                try {
                    calendarInstance.changeView(view);
                    // Asegurar que la vista de FullCalendar muestre la fecha actualmente seleccionada
                    calendarInstance.gotoDate(currentDate);
                } catch (error) {
                    console.warn(`Vista ${view} no disponible, usando fallback`);
                    renderFallbackCalendar();
                }
            }
        } else {
            renderFallbackCalendar();
        }
    }
    
    function handleBackgroundChange() {
        const value = bgSelect.value;
        container.className = 'calendar-container';
        
        if (value === 'custom') {
            bgUpload.click();
        } else if (value) {
            container.classList.add(`bg-${value}`);
        }
    }
    
    function handleBackgroundUpload(event) {
        const file = event.target.files[0];
        if (!file) return;
        
        if (!file.type.startsWith('image/')) {
            showNotification('Por favor, selecciona una imagen válida', 'error');
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            container.style.backgroundImage = `url(${e.target.result})`;
            container.style.backgroundSize = 'cover';
            container.style.backgroundPosition = 'center';
            container.style.backgroundRepeat = 'no-repeat';
            showNotification('Fondo personalizado aplicado', 'success');
        };
        reader.readAsDataURL(file);
    }
    
    async function exportAsPNG() {
        if (typeof html2canvas === 'undefined') {
            showNotification('Funcionalidad de exportación no disponible', 'error');
            return;
        }
        
        showNotification('Generando imagen...', 'info');
        
        try {
            const canvas = await html2canvas(container, {
                scale: 2,
                useCORS: true,
                backgroundColor: '#ffffff',
                logging: false
            });
            
            const link = document.createElement('a');
            link.download = `calendario_${formatDateForFilename()}.png`;
            link.href = canvas.toDataURL('image/png');
            link.click();
            
            showNotification('Calendario exportado como PNG', 'success');
        } catch (error) {
            console.error('Error al exportar PNG:', error);
            showNotification('Error al exportar el calendario', 'error');
        }
    }
    
    async function exportAsPDF() {
        if (typeof window.jspdf === 'undefined') {
            showNotification('Funcionalidad PDF no disponible', 'error');
            return;
        }
        
        showNotification('Generando PDF...', 'info');
        
        try {
            const canvas = await html2canvas(container, { scale: 2 });
            const imgData = canvas.toDataURL('image/png');
            const pdf = new window.jspdf.jsPDF('landscape');
            
            const imgWidth = 280;
            const imgHeight = (canvas.height * imgWidth) / canvas.width;
            
            pdf.addImage(imgData, 'PNG', 10, 10, imgWidth, imgHeight);
            pdf.save(`calendario_${formatDateForFilename()}.pdf`);
            
            showNotification('Calendario exportado como PDF', 'success');
        } catch (error) {
            console.error('Error al exportar PDF:', error);
            showNotification('Error al exportar el PDF', 'error');
        }
    }
    
    function printCalendar() {
        const printContent = container.innerHTML;
        const originalContent = document.body.innerHTML;
        
        document.body.innerHTML = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>Calendario - Refugio Canino</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 20px; }
                    .print-header { text-align: center; margin-bottom: 30px; }
                    .print-footer { text-align: center; margin-top: 30px; color: #666; }
                    @media print {
                        @page { margin: 0.5in; }
                    }
                </style>
            </head>
            <body>
                <div class="print-header">
                    <h1>Calendario de Jornadas</h1>
                    <p>Refugio Canino - Impreso el ${new Date().toLocaleDateString('es-ES')}</p>
                </div>
                ${printContent}
                <div class="print-footer">
                    <p>© ${new Date().getFullYear()} Refugio Canino - Todos los derechos reservados</p>
                </div>
            </body>
            </html>
        `;
        
        window.print();
        document.body.innerHTML = originalContent;
        window.location.reload();
    }
    
    function showEventDetails(event) {
        const fecha = event.start.toISOString().split('T')[0];
        const eventos = eventosMapGlobal[fecha]?.filter(e => 
            e.id_jornada == event.id
        ) || [event.extendedProps];
        
        showEventModal(fecha, eventos);
    }
    
    function showEventModal(fecha, eventos) {
        const modal = document.getElementById('calModal');
        const title = document.getElementById('calModalTitle');
        const body = document.getElementById('calModalBody');
        
        if (!modal || !title || !body) return;
        
        const fechaFormatted = new Date(fecha).toLocaleDateString('es-ES', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
        
        title.textContent = `Jornadas - ${fechaFormatted}`;
        
        if (!eventos.length) {
            body.innerHTML = `
                <div class="modal-event">
                    <h4>No hay jornadas programadas</h4>
                    <p>No hay actividades programadas para esta fecha.</p>
                </div>
            `;
        } else {
            body.innerHTML = eventos.map(event => `
                <div class="modal-event">
                    <h4>${escapeHtml(event.titulo || 'Jornada')}</h4>
                    <div class="meta">
                        <span><i class="fas fa-clock"></i> ${event.hora_inicio || '09:00'} - ${event.hora_fin || '17:00'}</span>
                        ${event.ubicacion ? `<span><i class="fas fa-map-marker-alt"></i> ${escapeHtml(event.ubicacion)}</span>` : ''}
                    </div>
                    ${event.descripcion ? `<p>${escapeHtml(event.descripcion)}</p>` : ''}
                    ${event.contacto ? `<p><strong>Contacto:</strong> ${escapeHtml(event.contacto)}</p>` : ''}
                </div>
            `).join('');
        }
        
        modal.style.display = 'flex';
    }
    
    // ===== FUNCIONES UTILITARIAS =====
    
    function buildEventMap(jornadas) {
        const map = {};
        jornadas.forEach(j => {
            const fecha = j.fecha?.split(' ')[0];
            if (fecha) {
                if (!map[fecha]) map[fecha] = [];
                map[fecha].push(j);
            }
        });
        return map;
    }
    
    function getEventColor(jornada) {
        return eventColors[jornada.tipo] || eventColors.regular;
    }
    
    function formatDateForFilename() {
        return new Date().toISOString().split('T')[0].replace(/-/g, '');
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function showNotification(message, type = 'info') {
        const notification = document.getElementById('notification');
        const text = document.getElementById('notificationText');
        
        if (!notification || !text) return;
        
        notification.className = `notification ${type}`;
        text.textContent = message;
        notification.classList.remove('hidden');
        
        setTimeout(() => {
            notification.classList.add('hidden');
        }, 5000);
    }
    
    // Cerrar modal
    document.getElementById('calModalClose')?.addEventListener('click', () => {
        document.getElementById('calModal').style.display = 'none';
    });
    
    document.getElementById('calModalClose2')?.addEventListener('click', () => {
        document.getElementById('calModal').style.display = 'none';
    });
    
    // Cerrar modal al hacer clic fuera
    window.addEventListener('click', (event) => {
        const modal = document.getElementById('calModal');
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
    
    // Función global para ocultar notificación
    window.hideNotification = function() {
        document.getElementById('notification').classList.add('hidden');
    };
    
    // Inicializar al cargar
    console.log('Calendario profesional inicializado');
});