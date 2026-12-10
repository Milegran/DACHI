        </main>
    </div>

    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[300] hidden items-center justify-center p-4 modal-overlay" id="profileModal">
        <div class="bg-white rounded-[24px] w-full max-w-lg max-h-[90vh] overflow-y-auto p-6 sm:p-8">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h3 class="font-headline-sm text-headline-sm text-primary">Editar Perfil</h3>
                    <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-primary/10 text-primary text-[10px] font-bold uppercase tracking-wide">PRODUCTOR</span>
                </div>
                <button class="p-2 hover:bg-surface-container-low rounded-full" onclick="closeProfileModal()"><span class="material-symbols-outlined">close</span></button>
            </div>
            <form class="space-y-stack-md" id="profileForm">
                <?php $fotoInicial = $contexto['usuario']['nombre'] ?? '?'; require __DIR__ . '/../../public/partials/foto_perfil_campo.php'; ?>
                <div>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Nombre</label>
                    <input class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white" id="profileNombre" required type="text" />
                </div>
                <div>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Apellido</label>
                    <input class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white" id="profileApellido" type="text" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-stack-md">
                    <div>
                        <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Correo</label>
                        <input class="w-full px-4 py-3 rounded-xl border border-outline-variant bg-surface-container-low text-on-surface-variant outline-none" disabled id="profileCorreo" type="email" />
                    </div>
                    <div>
                        <label class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Teléfono</label>
                        <input class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white" id="profileTelefono" placeholder="+507 6000-0000" type="tel" />
                    </div>
                </div>
                <div>
                    <p class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Ubicación de la finca</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <select class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white" id="profileFincaProv">
                            <option value="">Provincia</option>
                        </select>
                        <select class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white disabled:bg-surface-container-low disabled:text-on-surface-variant" id="profileFincaDist" disabled>
                            <option value="">Distrito</option>
                        </select>
                        <select class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white disabled:bg-surface-container-low disabled:text-on-surface-variant" id="profileFincaCorr" disabled>
                            <option value="">Corregimiento</option>
                        </select>
                    </div>
                    <textarea id="profileFincaDireccion" maxlength="250" rows="2" placeholder="Dirección o referencias de tu finca (ej. 500 m después de la iglesia)" class="mt-3 w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white resize-none"></textarea>
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-2 mt-3">
                        <button type="button" onclick="usarGpsPerfil()" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl border-2 border-primary text-primary font-semibold hover:bg-primary hover:text-white transition-all active:scale-[0.98]">
                            <span class="material-symbols-outlined text-[18px]" id="gpsIcono">my_location</span>Usar mi ubicación GPS
                        </button>
                        <span class="font-label-sm text-label-sm text-secondary" id="gpsEstado">El GPS ayuda a los clientes a encontrar tus productos cerca.</span>
                    </div>
                </div>
                <div>
                    <p class="block font-label-md text-label-md text-on-surface-variant mb-1 ml-1">Pedido mínimo semanal (B/.)</p>
                    <div class="flex gap-2">
                        <input class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary focus:ring-1 focus:ring-primary outline-none bg-white" id="profilePedidoMinimo" min="0" step="0.01" placeholder="0.00" type="number" />
                        <button type="button" onclick="sugerirPedidoMinimo()" class="flex-none inline-flex items-center gap-2 px-4 py-3 rounded-xl bg-neutral-800 text-white font-semibold hover:bg-neutral-700 transition-all active:scale-[0.98] whitespace-nowrap" id="btnSugerirMonto">
                            <span class="material-symbols-outlined text-[18px]">auto_awesome</span>Sugerir monto
                        </button>
                    </div>
                    <p class="font-label-sm text-label-sm text-secondary mt-1 ml-1">Si un cliente no alcanza este monto en la semana, su pedido se entrega en el siguiente recojo logístico (martes o viernes).</p>
                </div>
                <button class="w-full bg-primary text-white py-4 rounded-xl font-label-bold text-label-bold hover:bg-primary-dark transition-all active:scale-[0.98] mt-2" type="submit">GUARDAR CAMBIOS</button>
            </form>
        </div>
    </div>

    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[300] hidden items-center justify-center p-4 modal-overlay" id="settingsModal">
        <div class="bg-white rounded-[24px] w-full max-w-md p-6 sm:p-8">
            <div class="flex justify-between items-center mb-6">
                <h3 class="font-headline-sm text-headline-sm text-primary">Configuración</h3>
                <button class="p-2 hover:bg-surface-container-low rounded-full" onclick="closeSettingsModal()"><span class="material-symbols-outlined">close</span></button>
            </div>
            <form class="space-y-stack-lg" id="settingsForm">
                <div>
                    <label class="block font-label-md text-label-md text-on-surface-variant mb-2 ml-1">Tamaño de Fuente</label>
                    <select class="w-full px-4 py-3 rounded-xl border border-outline-variant focus:border-primary outline-none bg-white" id="settingsFontSize">
                        <option value="pequeno">Pequeño</option>
                        <option value="mediano" selected>Mediano</option>
                        <option value="grande">Grande</option>
                    </select>
                </div>
                <div class="flex justify-between items-center">
                    <div>
                        <h4 class="font-label-bold text-label-bold text-on-surface mb-1">Modo Oscuro</h4>
                        <p class="text-on-surface-variant text-label-sm">Reduce el brillo de la interfaz.</p>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input class="sr-only peer" id="settingsDarkMode" type="checkbox" />
                        <div class="w-12 h-6 bg-surface-container-highest peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-6 peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                    </label>
                </div>
                <button class="w-full bg-primary text-white py-4 rounded-xl font-label-bold text-label-bold hover:bg-primary-dark transition-all active:scale-[0.98]" type="submit">GUARDAR</button>
            </form>
        </div>
    </div>

    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm z-[400] hidden items-center justify-center p-4 modal-overlay" id="confirmModal">
        <div class="bg-white rounded-[24px] w-full max-w-md p-6 sm:p-8">
            <div class="flex items-center gap-4 mb-6">
                <div class="w-12 h-12 rounded-2xl flex items-center justify-center flex-none" id="confirmIconBox">
                    <span class="material-symbols-outlined text-[28px]" id="confirmIcon"></span>
                </div>
                <div>
                    <h3 class="font-headline-sm text-headline-sm text-on-surface" id="confirmTitle"></h3>
                    <p class="text-body-sm text-secondary mt-1" id="confirmMessage"></p>
                </div>
            </div>
            <div class="flex gap-3">
                <button class="flex-1 px-4 py-3 rounded-xl border border-outline-variant text-on-surface font-semibold hover:bg-surface-container-low transition-all" onclick="closeConfirmModal()" type="button">Cancelar</button>
                <button class="flex-1 px-4 py-3 rounded-xl text-white font-semibold transition-all active:scale-[0.98]" id="confirmBtn" type="button"></button>
            </div>
        </div>
    </div>

    <div class="fixed bottom-6 right-6 z-[500] space-y-3" id="toastContainer"></div>

    <script>
        const SIDEBAR_STATE_KEY = 'dachiProducerSidebarCollapsed';
        const SESSION = {
            id: <?= (int)($contexto['usuario']['id'] ?? 0) ?>,
            nombre: <?= json_encode($contexto['usuario']['nombre'] ?? '', JSON_UNESCAPED_UNICODE) ?>,
            apellido: <?= json_encode($contexto['usuario']['apellido'] ?? '', JSON_UNESCAPED_UNICODE) ?>,
            correo: <?= json_encode($contexto['usuario']['correo'] ?? '', JSON_UNESCAPED_UNICODE) ?>,
            telefono: <?= json_encode($contexto['usuario']['telefono'] ?? '', JSON_UNESCAPED_UNICODE) ?>,
            fincaProvincia: <?= json_encode($contexto['usuario']['finca_provincia'] ?? '', JSON_UNESCAPED_UNICODE) ?>,
            fincaDistrito: <?= json_encode($contexto['usuario']['finca_distrito'] ?? '', JSON_UNESCAPED_UNICODE) ?>,
            fincaCorregimiento: <?= json_encode($contexto['usuario']['finca_corregimiento'] ?? '', JSON_UNESCAPED_UNICODE) ?>,
            fincaDireccion: <?= json_encode($contexto['usuario']['finca_direccion'] ?? '', JSON_UNESCAPED_UNICODE) ?>,
            fincaLatitud: <?= json_encode($contexto['usuario']['finca_latitud'] ?? null) ?>,
            fincaLongitud: <?= json_encode($contexto['usuario']['finca_longitud'] ?? null) ?>,
            pedidoMinimo: <?= json_encode($contexto['usuario']['pedido_minimo'] ?? '0.00', JSON_UNESCAPED_UNICODE) ?>
        };

        function toggleSidebarDesktop() {
            const collapsed = document.body.classList.toggle('sidebar-collapsed');
            const icon = document.getElementById('toggle-icon');
            if (icon) icon.textContent = collapsed ? 'right_panel_close' : 'left_panel_close';
            localStorage.setItem(SIDEBAR_STATE_KEY, collapsed ? '1' : '0');
        }

        function toggleSidebarMobile() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const isHidden = sidebar.classList.contains('-translate-x-full');
            sidebar.classList.toggle('-translate-x-full', !isHidden);
            overlay.classList.toggle('hidden', !isHidden);
            document.body.style.overflow = isHidden ? 'hidden' : '';
        }

        function toggleUserMenu() {
            document.getElementById('userMenu').classList.toggle('open');
        }

        function toggleNotifications() {
            const menu = document.getElementById('notificationMenu');
            menu.classList.toggle('open');
            if (menu.classList.contains('open')) {
                cargarNotificaciones();
            }
        }

        function cerrarNotificaciones() {
            document.getElementById('notificationMenu').classList.remove('open');
        }

        function notifIcono(tipo) {
            if (tipo === 'producto_aprobado') return ['check_circle', 'text-green-700', 'bg-green-50'];
            if (tipo === 'producto_rechazado') return ['cancel', 'text-error', 'bg-error-container'];
            if (tipo === 'producto_autoaprobado') return ['auto_awesome', 'text-primary', 'bg-success-badge-bg'];
            if (tipo === 'producto_pendiente') return ['schedule', 'text-amber-700', 'bg-amber-50'];
            return ['notifications', 'text-secondary', 'bg-surface-container'];
        }

        function escHtml(texto) {
            return String(texto || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function cargarNotificaciones() {
            const cuerpo = new URLSearchParams({ accion: 'listar' });
            fetch('productor.php', { method: 'POST', body: cuerpo })
                .then(r => r.json())
                .then(data => {
                    if (data.status !== 'success') return;
                    actualizarDotNotificaciones(data.noLeidas || 0);
                    const lista = document.getElementById('notificationList');
                    if (!data.notificaciones.length) {
                        lista.innerHTML = '<p class="text-body-sm text-secondary p-4 text-center">No tienes notificaciones.</p>';
                        return;
                    }
                    lista.innerHTML = data.notificaciones.map(n => {
                        const [icono, colorIcono, bgIcono] = notifIcono(n.tipo);
                        const fecha = new Date((n.creada_en || '').replace(' ', 'T'));
                        const textoFecha = isNaN(fecha.getTime())
                            ? ''
                            : fecha.toLocaleString('es-PA', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
                        return '<button type="button" class="w-full text-left px-3 py-2.5 rounded-xl hover:bg-surface-container-low transition-all flex items-start gap-3 ' + (Number(n.leida) ? 'opacity-70' : 'notif-unread') + '" onclick="leerNotificacion(' + n.id + ', \'' + escHtml(n.destino || '') + '\')">'
                            + '<span class="w-9 h-9 rounded-full flex items-center justify-center flex-none ' + bgIcono + ' ' + colorIcono + '"><span class="material-symbols-outlined text-[18px]">' + icono + '</span></span>'
                            + '<span class="min-w-0 flex-1">'
                            + '<span class="block font-label-bold text-label-bold text-on-surface">' + escHtml(n.titulo) + '</span>'
                            + '<span class="block text-body-sm text-secondary mt-0.5">' + escHtml(n.mensaje) + '</span>'
                            + '<span class="block text-label-sm text-outline mt-1">' + textoFecha + (Number(n.leida) ? '' : ' · nueva') + '</span>'
                            + '</span></button>';
                    }).join('');
                })
                .catch(() => {});
        }

        function actualizarDotNotificaciones(total) {
            const dot = document.getElementById('notificationDot');
            if (!dot) return;
            dot.textContent = total;
            dot.classList.toggle('hidden', !total);
        }

        function leerNotificacion(id, destino) {
            const cuerpo = new URLSearchParams({ accion: 'marcar', id: id });
            fetch('productor.php', { method: 'POST', body: cuerpo }).catch(() => {});
            cerrarNotificaciones();
            if (destino) {
                setTimeout(() => { window.location.href = destino; }, 120);
            }
        }

        function marcarTodasNotificaciones() {
            const cuerpo = new URLSearchParams({ accion: 'marcar' });
            fetch('productor.php', { method: 'POST', body: cuerpo })
                .then(r => r.json())
                .then(data => {
                    actualizarDotNotificaciones(data.noLeidas || 0);
                    cargarNotificaciones();
                })
                .catch(() => {});
        }

        document.addEventListener('DOMContentLoaded', function () {
            const dot = document.getElementById('notificationDot');
            if (!dot) return;
            const cuerpo = new URLSearchParams({ accion: 'listar' });
            fetch('productor.php', { method: 'POST', body: cuerpo })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') actualizarDotNotificaciones(data.noLeidas || 0);
                })
                .catch(() => {});
        });

        function toggleDarkMode() {
            const html = document.documentElement;
            const isDark = html.classList.toggle('dark');
            const icon = document.getElementById('darkModeIcon');
            icon.textContent = isDark ? 'light_mode' : 'dark_mode';
            localStorage.setItem('dachiAdminDarkMode', isDark ? '1' : '0');
            const cb = document.getElementById('settingsDarkMode');
            if (cb) cb.checked = isDark;
        }

        // ===== Ubicación de la finca: catálogo en cascada desde la BD =====
        let _geoCache = { provincias: null };
        let _gpsCoords = { latitud: null, longitud: null };

        async function fetchUbicaciones(params) {
            const cuerpo = new URLSearchParams({ accion: 'listar_ubicaciones' });
            Object.keys(params).forEach(k => cuerpo.append(k, params[k]));
            const respuesta = await fetch('productor.php', { method: 'POST', body: cuerpo });
            const data = await respuesta.json();
            if (data.status !== 'success') throw new Error(data.message || 'Error al cargar ubicaciones');
            return data.items || [];
        }

        function llenarSelect(select, items, placeholder) {
            select.innerHTML = '<option value="">' + placeholder + '</option>'
                + items.map(n => '<option value="' + escHtml(n) + '">' + escHtml(n) + '</option>').join('');
        }

        function normalizarTexto(valor) {
            return String(valor || '').trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        }

        function seleccionarEn(select, valor) {
            if (!valor) return false;
            const objetivo = normalizarTexto(valor);
            for (const opcion of select.options) {
                if (normalizarTexto(opcion.value) === objetivo) {
                    select.value = opcion.value;
                    return true;
                }
            }
            return false;
        }

        async function prepararUbicacionPerfil() {
            const selProv = document.getElementById('profileFincaProv');
            if (_geoCache.provincias === null) {
                try {
                    _geoCache.provincias = await fetchUbicaciones({ nivel: 'provincias' });
                } catch (e) { _geoCache.provincias = []; }
                llenarSelect(selProv, _geoCache.provincias, 'Provincia');
            }
            selProv.disabled = _geoCache.provincias.length === 0;
            if (seleccionarEn(selProv, SESSION.fincaProvincia)) {
                await cargarDistritosPerfil(SESSION.fincaDistrito);
            } else {
                document.getElementById('profileFincaDist').disabled = true;
                document.getElementById('profileFincaCorr').disabled = true;
            }
        }

        async function cargarDistritosPerfil(preseleccion) {
            const selProv = document.getElementById('profileFincaProv');
            const selDist = document.getElementById('profileFincaDist');
            const selCorr = document.getElementById('profileFincaCorr');
            llenarSelect(selCorr, [], 'Corregimiento');
            selCorr.disabled = true;
            const provincia = selProv.value;
            if (!provincia) {
                llenarSelect(selDist, [], 'Distrito');
                selDist.disabled = true;
                return;
            }
            selDist.disabled = true;
            let items = [];
            try {
                items = await fetchUbicaciones({ nivel: 'distritos', provincia: provincia });
            } catch (e) {}
            llenarSelect(selDist, items, 'Distrito');
            selDist.disabled = items.length === 0;
            if (preseleccion !== undefined && seleccionarEn(selDist, preseleccion)) {
                await cargarCorregimientosPerfil(SESSION.fincaCorregimiento);
            }
        }

        async function cargarCorregimientosPerfil(preseleccion) {
            const selProv = document.getElementById('profileFincaProv');
            const selDist = document.getElementById('profileFincaDist');
            const selCorr = document.getElementById('profileFincaCorr');
            const distrito = selDist.value;
            if (!distrito) {
                llenarSelect(selCorr, [], 'Corregimiento');
                selCorr.disabled = true;
                return;
            }
            selCorr.disabled = true;
            let items = [];
            try {
                items = await fetchUbicaciones({ nivel: 'corregimientos', provincia: selProv.value, distrito: distrito });
            } catch (e) {}
            llenarSelect(selCorr, items, 'Corregimiento');
            selCorr.disabled = items.length === 0;
            if (preseleccion !== undefined) seleccionarEn(selCorr, preseleccion);
        }

        function actualizarEstadoGps() {
            const estado = document.getElementById('gpsEstado');
            const icono = document.getElementById('gpsIcono');
            if (_gpsCoords.latitud !== null && _gpsCoords.longitud !== null) {
                icono.textContent = 'location_on';
                estado.textContent = 'Coordenadas guardadas: ' + _gpsCoords.latitud + ', ' + _gpsCoords.longitud;
            } else {
                icono.textContent = 'my_location';
                estado.textContent = 'El GPS ayuda a los clientes a encontrar tus productos cerca.';
            }
        }

        function usarGpsPerfil() {
            const estado = document.getElementById('gpsEstado');
            const icono = document.getElementById('gpsIcono');
            if (!navigator.geolocation) {
                estado.textContent = 'Tu navegador no soporta geolocalización.';
                return;
            }
            icono.textContent = 'progress_activity';
            estado.textContent = 'Obteniendo tu ubicación…';
            navigator.geolocation.getCurrentPosition(pos => {
                _gpsCoords.latitud = parseFloat(pos.coords.latitude.toFixed(8));
                _gpsCoords.longitud = parseFloat(pos.coords.longitude.toFixed(7));
                actualizarEstadoGps();
            }, err => {
                icono.textContent = 'my_location';
                estado.textContent = err.code === 1
                    ? 'Permiso de ubicación denegado. Escribe la dirección manualmente.'
                    : 'No pudimos obtener tu ubicación. Escribe la dirección manualmente.';
            }, { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 });
        }

        async function sugerirPedidoMinimo() {
            const btn = document.getElementById('btnSugerirMonto');
            const input = document.getElementById('profilePedidoMinimo');
            btn.disabled = true;
            btn.style.opacity = '0.7';
            try {
                const respuesta = await fetch('productor.php', {
                    method: 'POST',
                    body: new URLSearchParams({ accion: 'recomendar_pedido_minimo' })
                });
                const data = await respuesta.json();
                if (data.status === 'success' && data.monto > 0) {
                    input.value = parseFloat(data.monto).toFixed(2);
                    showToast('Monto sugerido: B/. ' + parseFloat(data.monto).toFixed(2)
                        + (data.base === 'historial' ? ' (según tus pedidos de los últimos 3 meses)' : ' (promedio de tus productos activos)'), 'info');
                } else {
                    showToast(data.message || 'Aún no podemos sugerir un monto.', 'warning');
                }
            } catch (e) {
                showToast('No se pudo calcular la sugerencia.', 'error');
            } finally {
                btn.disabled = false;
                btn.style.opacity = '';
            }
        }

        document.getElementById('profileFincaProv')?.addEventListener('change', () => cargarDistritosPerfil());
        document.getElementById('profileFincaDist')?.addEventListener('change', () => cargarCorregimientosPerfil());

        function openProfileModal() {
            document.getElementById('userMenu').classList.remove('open');
            document.getElementById('profileNombre').value = SESSION.nombre;
            document.getElementById('profileApellido').value = SESSION.apellido || '';
            document.getElementById('profileCorreo').value = SESSION.correo;
            document.getElementById('profileTelefono').value = SESSION.telefono || '';
            document.getElementById('profileFincaDireccion').value = SESSION.fincaDireccion || '';
            _gpsCoords = {
                latitud: SESSION.fincaLatitud !== null ? parseFloat(SESSION.fincaLatitud) : null,
                longitud: SESSION.fincaLongitud !== null ? parseFloat(SESSION.fincaLongitud) : null
            };
            actualizarEstadoGps();
            document.getElementById('profilePedidoMinimo').value = SESSION.pedidoMinimo || '0.00';
            document.getElementById('profileModal').classList.remove('hidden');
            document.getElementById('profileModal').classList.add('flex');
            prepararUbicacionPerfil();
        }
        function closeProfileModal() {
            document.getElementById('profileModal').classList.add('hidden');
            document.getElementById('profileModal').classList.remove('flex');
        }
        document.getElementById('profileForm')?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const tieneGps = _gpsCoords.latitud !== null && _gpsCoords.longitud !== null;
            const direccion = document.getElementById('profileFincaDireccion').value.trim();

            // Misma regla del backend: coordenadas GPS o dirección escrita.
            if (!tieneGps && direccion === '') {
                showToast('Usa el botón de GPS o escribe una dirección para tu finca.', 'warning');
                return;
            }

            const body = new URLSearchParams({
                accion: 'guardar_perfil',
                nombre: document.getElementById('profileNombre').value.trim(),
                apellido: document.getElementById('profileApellido').value.trim(),
                telefono: document.getElementById('profileTelefono').value.trim(),
                finca_provincia: document.getElementById('profileFincaProv').value.trim(),
                finca_distrito: document.getElementById('profileFincaDist').value.trim(),
                finca_corregimiento: document.getElementById('profileFincaCorr').value.trim(),
                finca_direccion: direccion,
                finca_latitud: tieneGps ? _gpsCoords.latitud : '',
                finca_longitud: tieneGps ? _gpsCoords.longitud : '',
                pedido_minimo: document.getElementById('profilePedidoMinimo').value.trim()
            });
            try {
                const respuesta = await fetch('productor.php', { method: 'POST', body });
                const data = await respuesta.json().catch(() => null);
                if (!data || data.status !== 'success') {
                    showToast((data && data.message) || 'Error al guardar el perfil.', 'error');
                    return;
                }
                SESSION.nombre = document.getElementById('profileNombre').value.trim();
                SESSION.apellido = document.getElementById('profileApellido').value.trim();
                SESSION.telefono = document.getElementById('profileTelefono').value.trim();
                SESSION.fincaProvincia = document.getElementById('profileFincaProv').value.trim();
                SESSION.fincaDistrito = document.getElementById('profileFincaDist').value.trim();
                SESSION.fincaCorregimiento = document.getElementById('profileFincaCorr').value.trim();
                SESSION.fincaDireccion = direccion;
                SESSION.pedidoMinimo = document.getElementById('profilePedidoMinimo').value.trim();
                location.reload();
            } catch { showToast('Error al guardar el perfil.', 'error'); }
        });

        function openSettingsModal() {
            document.getElementById('userMenu').classList.remove('open');
            const saved = JSON.parse(localStorage.getItem('dachiProducerSettings') || '{}');
            document.getElementById('settingsFontSize').value = saved.fontSize || 'mediano';
            document.getElementById('settingsDarkMode').checked = document.documentElement.classList.contains('dark');
            document.getElementById('settingsModal').classList.remove('hidden');
            document.getElementById('settingsModal').classList.add('flex');
        }
        function closeSettingsModal() {
            document.getElementById('settingsModal').classList.add('hidden');
            document.getElementById('settingsModal').classList.remove('flex');
        }
        document.getElementById('settingsForm')?.addEventListener('submit', (e) => {
            e.preventDefault();
            const fs = document.getElementById('settingsFontSize').value;
            const dm = document.getElementById('settingsDarkMode').checked;
            const sizes = { pequeno: '14px', mediano: '16px', grande: '18px' };
            document.documentElement.style.fontSize = sizes[fs] || '16px';
            if (dm !== document.documentElement.classList.contains('dark')) toggleDarkMode();
            localStorage.setItem('dachiProducerSettings', JSON.stringify({ fontSize: fs }));
            closeSettingsModal();
        });

        (function applySavedSettings() {
            const saved = JSON.parse(localStorage.getItem('dachiProducerSettings') || '{}');
            const sizes = { pequeno: '14px', mediano: '16px', grande: '18px' };
            if (saved.fontSize) document.documentElement.style.fontSize = sizes[saved.fontSize] || '16px';
        })();

        document.addEventListener('click', function(e) {
            const menu = document.getElementById('userMenu');
            const btn = document.querySelector('[onclick="toggleUserMenu()"]');
            if (menu && menu.classList.contains('open') && !menu.contains(e.target) && !btn?.contains(e.target)) {
                menu.classList.remove('open');
            }
            const overlay = e.target.closest('.modal-overlay');
            if (overlay && e.target === overlay) {
                overlay.classList.add('hidden');
                overlay.classList.remove('flex');
            }
        });

        function applySidebarState() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('sidebarOverlay');
            if (window.innerWidth >= 1024) {
                const collapsed = localStorage.getItem(SIDEBAR_STATE_KEY) === '1';
                document.body.classList.toggle('sidebar-collapsed', collapsed);
                sidebar.classList.remove('-translate-x-full');
                overlay.classList.add('hidden');
                const icon = document.getElementById('toggle-icon');
                if (icon) icon.textContent = collapsed ? 'right_panel_close' : 'left_panel_close';
            } else {
                document.body.classList.remove('sidebar-collapsed');
                sidebar.classList.add('-translate-x-full');
                overlay.classList.add('hidden');
            }
        }

        function applyDarkMode() {
            const saved = localStorage.getItem('dachiAdminDarkMode');
            if (saved === '1') {
                document.documentElement.classList.add('dark');
                const icon = document.getElementById('darkModeIcon');
                if (icon) icon.textContent = 'light_mode';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            applySidebarState();
            applyDarkMode();
            window.addEventListener('resize', applySidebarState);
        });

        let _confirmCallback = null;
        function openConfirmModal(title, message, icon, iconBg, btnText, btnBg, callback) {
            document.getElementById('confirmTitle').textContent = title;
            document.getElementById('confirmMessage').textContent = message;
            document.getElementById('confirmIcon').textContent = icon;
            document.getElementById('confirmIconBox').className = `w-12 h-12 rounded-2xl flex items-center justify-center flex-none ${iconBg}`;
            const btn = document.getElementById('confirmBtn');
            btn.textContent = btnText;
            btn.className = `flex-1 px-4 py-3 rounded-xl text-white font-semibold transition-all active:scale-[0.98] ${btnBg}`;
            _confirmCallback = callback;
            document.getElementById('confirmModal').classList.remove('hidden');
            document.getElementById('confirmModal').classList.add('flex');
        }
        function closeConfirmModal() {
            document.getElementById('confirmModal').classList.add('hidden');
            document.getElementById('confirmModal').classList.remove('flex');
            _confirmCallback = null;
        }
        document.getElementById('confirmBtn')?.addEventListener('click', function () {
            if (_confirmCallback) _confirmCallback();
        });

        function storeNotification(message, type) {
            const list = JSON.parse(sessionStorage.getItem('dachiProducerNotifications') || '[]');
            list.push({ id: Date.now() + '_' + Math.random().toString(36).slice(2, 6), message, type, time: Date.now(), read: false });
            sessionStorage.setItem('dachiProducerNotifications', JSON.stringify(list));
        }

        function showToast(message, type) {
            const icons = { success: 'check_circle', error: 'error', info: 'info', warning: 'warning' };
            const colors = { success: 'bg-green-700 text-white', error: 'bg-red-700 text-white', info: 'bg-primary text-white', warning: 'bg-amber-600 text-white' };
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = 'flex items-center gap-3 px-5 py-4 rounded-2xl shadow-2xl ' + (colors[type] || colors.info) + ' animate-slide-up cursor-pointer';
            toast.innerHTML = '<span class="material-symbols-outlined text-[22px]">' + (icons[type] || icons.info) + '</span><span class="text-sm font-semibold">' + message + '</span>';
            toast.addEventListener('click', function () { this.remove(); });
            container.appendChild(toast);
            setTimeout(() => { if (toast.parentNode) { toast.style.opacity = '0'; toast.style.transform = 'translateX(100%)'; toast.style.transition = 'all 0.3s ease'; setTimeout(() => toast.remove(), 300); } }, 4000);
        }

        (function checkPendingNotifications() {
            const raw = sessionStorage.getItem('dachiProducerNotifications');
            if (raw) {
                try {
                    const list = JSON.parse(raw);
                    list.forEach(function (n) {
                        if (!n._toasted) { showToast(n.message, n.type); n._toasted = true; }
                    });
                    sessionStorage.setItem('dachiProducerNotifications', JSON.stringify(list));
                } catch (e) {}
            }
        })();
    </script>

    <style>
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .animate-slide-up { animation: slideUp 0.3s ease-out; }
    </style>

</body>
</html>
