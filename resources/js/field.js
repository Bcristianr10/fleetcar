// Módulo del mecánico: lee datos guardados en el teléfono y encola las acciones hasta tener señal.
import { resetPhotoFields } from './camera';
import { matchVehicles, ocrFiles, readText } from './plate-reader';
import { parseCode, startScanner, stopScanner } from './scanner';

const $ = window.jQuery;
const app = $('#field-app');
const config = app[0].dataset;
const texts = JSON.parse(config.texts);

let snapshot = null;
let operations = [];
let syncing = false;
// Vehículos que coinciden con el último texto leído por la cámara.
let scanned = null;

const database = new Promise((resolve, reject) => {
    // Una base por usuario.
    const request = indexedDB.open(`field-${config.user}`, 1);
    request.onupgradeneeded = () => {
        request.result.createObjectStore('data');
        request.result.createObjectStore('operations', { keyPath: 'uuid' });
    };
    request.onsuccess = () => resolve(request.result);
    request.onerror = () => reject(request.error);
});

const store = async (name, mode, action) => {
    const db = await database;

    return new Promise((resolve, reject) => {
        const transaction = db.transaction(name, mode);
        const request = action(transaction.objectStore(name));
        transaction.oncomplete = () => resolve(request.result);
        transaction.onerror = () => reject(transaction.error);
    });
};

const notice = (message) => app.find('[data-notice]').text(message ?? '').toggleClass('d-none', !message);
const formatDate = (value) => new Date(value).toLocaleString(config.locale);

// Kilometraje conocido: el descargado o el último registrado aquí.
const currentKm = (vehicle) => operations
    .filter((operation) => operation.status === 'PENDING' && operation.payload.vehicle_id === vehicle.id && operation.payload.km !== undefined)
    .reduce((km, operation) => Math.max(km, operation.payload.km), vehicle.current_km);

// Horas conocidas: las descargadas o las últimas registradas aquí.
const currentHours = (vehicle) => operations
    .filter((operation) => operation.status === 'PENDING' && operation.payload.vehicle_id === vehicle.id && operation.payload.hours !== undefined && operation.payload.hours !== null)
    .reduce((hours, operation) => Math.max(hours, operation.payload.hours), Number(vehicle.current_hours || 0));

// Los camiones (cabezales) llevan además un horómetro del motor.
const hasHours = (vehicle) => vehicle.meter_type === 'KM' && vehicle.category === 'TRACTOR';

const isUnusualHours = (vehicle, hours) => hours < currentHours(vehicle) || hours - currentHours(vehicle) > 24 * Math.max(1, Math.ceil((Date.now() - Date.parse(vehicle.last_reading_at ?? new Date().toISOString())) / 86400000));

// Kilometraje menor al conocido o un salto mayor al máximo diario.
const isUnusualKm = (vehicle, km) => {
    const known = currentKm(vehicle);
    const lastAt = operations.findLast((operation) => operation.status === 'PENDING' && operation.payload.vehicle_id === vehicle.id && operation.payload.km !== undefined)?.device_date
        ?? vehicle.last_reading_at;
    const maximum = vehicle.meter_type === 'HOURS' ? 24 : Number(snapshot.settings?.max_daily_km || 0);

    return km < known || Boolean(lastAt && maximum && km - known > maximum * Math.max(1, Math.ceil((Date.now() - Date.parse(lastAt)) / 86400000)));
};

const hasMeter = (vehicle) => vehicle.meter_type !== 'NONE';
const meterText = (vehicle, value) => (hasMeter(vehicle) ? `${value.toLocaleString(config.locale)} ${vehicle.meter_type === 'HOURS' ? 'h' : 'km'}` : null);

const isUnderWarranty = (vehicle, km) => {
    const until = vehicle.warranty_until_date?.slice(0, 10);
    const today = new Date().toLocaleDateString('en-CA');

    return Boolean(until || vehicle.warranty_until_km)
        && (!until || today <= until)
        && (!vehicle.warranty_until_km || Math.max(km, currentKm(vehicle)) <= vehicle.warranty_until_km);
};

// Órdenes abiertas: lo descargado más lo que aún no se ha enviado.
const openOrders = () => {
    const orders = new Map((snapshot?.orders ?? []).map((order) => [order.uuid, { ...order, pauses: order.pauses.map((pause) => ({ ...pause })), checklists: [...(order.checklists ?? [])], signatures: [...(order.signatures ?? [])], tasks: (order.tasks ?? []).map((task) => ({ ...task, others: [...(task.others ?? [])] })), customer_parts: [...(order.customer_parts ?? [])], photos: order.photos ?? 0, evidences: [...(order.evidences ?? [])], evidence_types: [...(order.evidence_types ?? [])], lines: (order.lines ?? []).map((line) => ({ ...line, quantity: Number(line.quantity) })), expenses: (order.expenses ?? []).map((expense) => ({ ...expense, amount: Number(expense.amount) })) }]));

    operations.filter((operation) => operation.status === 'PENDING').forEach(({ uuid, type, payload, label, device_date: at }) => {
        if (type === 'create_service') {
            orders.set(uuid, { uuid, vehicle_id: payload.vehicle_id, plate: label, workshop_id: payload.workshop_id, site: payload.site, evidence_types: [], company_id: snapshot?.vehicles.find((vehicle) => vehicle.id === payload.vehicle_id)?.company_id, status: 'OPEN', started_at: null, pauses: [], checklists: [], signatures: [], customer_parts: [], suggested_parts: [...new Set((payload.job_type_ids ?? []).flatMap((id) => (snapshot?.job_types.find((job) => job.id === id)?.items ?? []).map((item) => item.name)))], tasks: (payload.job_type_ids ?? []).map((id) => snapshot?.job_types.find((job) => job.id === id)).filter(Boolean).map((job) => ({ id: `new-${job.id}`, name: job.name, category: job.job_category?.name, status: 'PENDING', mine: false, others: [], pending: true })), photos: 0, evidences: [], lines: [], expenses: [], estimated_minutes: (snapshot?.job_types ?? [])
                .filter((job) => (payload.job_type_ids ?? []).includes(job.id)).reduce((total, job) => total + (job.estimated_duration_minutes ?? 0), 0) });
        }

        const order = orders.get(payload.order_uuid);

        if (!order) {
            return;
        }

        if (type === 'checklist') {
            order.checklists.push(payload.stage);
        } else if (type === 'signature') {
            order.signatures.push(payload.stage);
        } else if (type === 'evidence') {
            order.photos += order.status === 'FINISHED' ? 1 : 0;
            order.evidence_types.push(payload.type);
        } else if (type === 'delete_evidence') {
            const before = order.evidences.length;

            order.evidences = order.evidences.filter((evidence) => evidence.id !== payload.evidence_id);
            order.photos = Math.max(0, order.photos - (before - order.evidences.length));
        } else if (type === 'start_task') {
            order.tasks.filter((task) => task.mine).forEach((task) => { task.mine = false; task.status = 'PAUSED'; });
            Object.assign(order.tasks.find((task) => task.id === payload.labor_id) ?? {}, { status: 'IN_PROGRESS', mine: !payload.mechanic_id || payload.mechanic_id === snapshot?.me?.id, others: [] });
            order.mechanic_ids = [...new Set([...(order.mechanic_ids ?? []), payload.mechanic_id].filter(Boolean))];
        } else if (type === 'pause_task') {
            Object.assign(order.tasks.find((task) => task.id === payload.labor_id) ?? {}, { status: 'PAUSED', mine: false });
        } else if (type === 'complete_task') {
            Object.assign(order.tasks.find((task) => task.id === payload.labor_id) ?? {}, { status: 'DONE', mine: false, others: [], done_by: snapshot?.mechanics?.find((mechanic) => mechanic.id === (payload.mechanic_id ?? snapshot.me?.id))?.name });
        } else if (type === 'add_task') {
            const job = snapshot?.job_types.find((item) => item.id === payload.job_type_id);

            order.tasks.push({ id: `pending-${uuid}`, name: job?.name ?? '', category: job?.job_category?.name, note: payload.note, status: 'PENDING', mine: false, others: [], pending: true });
        } else if (type === 'request_void') {
            order.void_requested = true;
        } else if (type === 'issue_material') {
            const stock = snapshot?.stock?.find((item) => item.item_id === payload.item_id);

            order.lines.push({ id: `pending-${uuid}`, pending: true, item: stock?.item ?? `#${payload.item_id}`, unit: stock?.unit ?? '', quantity: payload.quantity });
        } else if (type === 'customer_part') {
            order.customer_parts.push({ id: `pending-${uuid}`, pending: true, description: payload.part_description, quantity: payload.part_quantity, unit: payload.part_unit });
        } else if (type === 'external_expense') {
            order.expenses.push({ id: `pending-${uuid}`, pending: true, description: payload.description, amount: payload.amount, status: 'PENDING_SYNC' });
        } else if (type === 'return_material') {
            const line = order.lines.find((item) => item.id === payload.line_id);

            if (line) {
                line.quantity = Math.round((line.quantity - payload.quantity) * 1000) / 1000;
            }
        } else if (type === 'arrive_service') {
            order.arrived = true;
        } else if (type === 'start_service') {
            Object.assign(order, { status: 'IN_PROGRESS', started_at: at });
        } else if (type === 'pause_service') {
            order.status = 'PAUSED';
            order.tasks.filter((task) => task.mine).forEach((task) => { task.mine = false; task.status = 'PAUSED'; });
            order.pauses.push({ started_at: at, finished_at: null });
        } else if (type === 'resume_service') {
            order.status = 'IN_PROGRESS';
            order.pauses.filter((pause) => !pause.finished_at).forEach((pause) => { pause.finished_at = at; });
        } else if (type === 'finish_service') {
            Object.assign(order, { status: 'FINISHED', finished_at: at });
        } else if (type === 'close_service') {
            order.status = 'PENDING_APPROVAL';
        }
    });

    return [...orders.values()];
};

const elapsed = (order) => {
    if (!order.started_at) {
        return '0:00';
    }

    const now = order.finished_at ? Date.parse(order.finished_at) : Date.now();
    const paused = order.pauses.reduce((total, pause) => total + ((pause.finished_at ? Date.parse(pause.finished_at) : now) - Date.parse(pause.started_at)), 0);
    const minutes = Math.max(0, Math.floor((now - Date.parse(order.started_at) - paused) / 60000));

    return `${Math.floor(minutes / 60)}:${String(minutes % 60).padStart(2, '0')}`;
};

// Entrada antes de iniciar; salida después de finalizar.
const stageOf = (order) => ({ OPEN: 'CHECK_IN', FINISHED: 'CHECK_OUT' })[order.status];
const templateFor = (stage) => (snapshot?.checklists ?? []).find((template) => template.stage === stage);
const missingChecklist = (order, stage) => snapshot?.settings?.checklist_required === '1' && Boolean(templateFor(stage)) && !order.checklists.includes(stage);

// Un rescate pide la foto de antes para finalizar y la de después para cerrar: cada una cuando aún se puede tomar.
const missingRoadPhoto = (order, type) => (order.site === 'ROAD' && !order.evidence_types.includes(type) ? texts.needPhotoTypes.replace(':types', texts.evidenceTypes[type]) : null);

// En un rescate la foto de antes también cuenta; en el taller, solo las del trabajo terminado.
const photoCount = (order) => (order.site === 'ROAD' ? order.evidence_types.length : order.photos);

const controlButtons = (order) => {
    const stage = stageOf(order);

    return [
        stage && templateFor(stage) && !order.checklists.includes(stage) ? ['checklist', 'fa-list-check', 'outline-primary'] : null,
        order.status === 'FINISHED' || order.site === 'ROAD' ? ['evidence', 'fa-camera', 'outline-primary'] : null,
        order.status === 'FINISHED' && !order.signatures.includes('CHECK_OUT') ? ['signature', 'fa-signature', 'outline-primary'] : null,
    ].filter(Boolean);
};

const voidButtons = (order) => [
    snapshot?.suppliers?.length ? ['request_purchase', 'fa-cart-plus', 'outline-primary'] : null,
    order.void_requested ? null : ['request_void', 'fa-ban', 'outline-danger'],
].filter(Boolean);

const progress = (order) => [
    order.void_requested ? texts.voidRequested : null,
    `${texts.photos}: ${photoCount(order)}`,
    order.checklists.length ? `${texts.checklist} ✓${order.checklists.length}` : null,
    order.signatures.length ? `${texts.signature} ✓${order.signatures.length}` : null,
].filter(Boolean).join(' · ');

const orderButton = (order, type, icon, color) => $(`<button type="button" class="btn btn-${color} portal-icon-btn flex-fill">`)
    .attr({ 'data-order-action': type, 'data-order': order.uuid })
    .append(`<i class="fa-solid ${icon} me-1"></i>`, document.createTextNode(texts.types[type]));

// Tareas de la orden: cada mecánico marca lo que va haciendo; otro puede tomar la que dejó a medias.
const taskList = (order) => {
    if (!order.tasks?.length || order.status === 'OPEN') {
        return null;
    }

    const working = order.status === 'IN_PROGRESS';
    const button = (action, task, icon, label, color = 'outline-primary') => $(`<button type="button" class="btn btn-${color} portal-icon-btn">`)
        .attr({ 'data-task-action': action, 'data-order': order.uuid, 'data-task': task.id, 'aria-label': label, title: label })
        .append(`<i class="fa-solid ${icon}"></i>`);

    return $('<ul class="list-group mb-3">').append(order.tasks.map((task) => $('<li class="list-group-item bg-surface d-flex align-items-center gap-2 py-2">').append(
        $('<i class="fa-solid fa-fw" aria-hidden="true"></i>').addClass(task.status === 'DONE' ? 'fa-square-check text-success' : 'fa-square text-body-secondary'),
        $('<div class="me-auto small">').append(
            $('<div>').toggleClass('text-decoration-line-through text-body-secondary', task.status === 'DONE').text(`${task.category ? `${task.category} · ` : ''}${task.name}`),
            task.note ? $('<div class="text-body-secondary">').text(task.note) : null,
            task.status === 'DONE' && task.done_by ? $('<div class="text-body-secondary">').text(texts.doneBy.replace(':name', task.done_by)) : null,
            task.others?.length ? $('<div class="text-warning-emphasis">').text(texts.inUseBy.replace(':names', task.others.join(', '))) : null,
        ),
        working && task.status !== 'DONE' && Number.isInteger(task.id) ? [
            task.mine ? button('pause', task, 'fa-pause', texts.types.pause_task, 'warning') : button('start', task, task.others?.length ? 'fa-hand' : 'fa-play', task.others?.length ? texts.takeOver : texts.types.start_task),
            button('who', task, 'fa-user-gear', texts.selectMechanic),
            button('complete', task, 'fa-check', texts.taskDone, 'success'),
        ] : null,
    )));
};

const renderOrders = () => {
    const orders = openOrders();

    app.find('[data-order-section]').toggleClass('d-none', !orders.length);
    // Con una orden abierta (o en pausa) se pueden seguir atendiendo otros vehículos.
    app.find('[data-vehicle-section]').toggleClass('d-none', !snapshot);

    app.find('[data-orders]').empty().append(orders.map((order) => {
        const actions = {
            OPEN: [['start_service', 'fa-play', 'primary']],
            IN_PROGRESS: [['pause_service', 'fa-pause', 'warning'], ['finish_service', 'fa-flag-checkered', 'primary'], ['issue_material', 'fa-box-open', 'outline-primary'], ['add_task', 'fa-plus', 'outline-primary']],
            PAUSED: [['resume_service', 'fa-play', 'primary'], ['issue_material', 'fa-box-open', 'outline-primary'], ['add_task', 'fa-plus', 'outline-primary']],
            FINISHED: [['close_service', 'fa-lock', 'primary'], ['issue_material', 'fa-box-open', 'outline-primary']],
        }[order.status] ?? [];

        // En un rescate, ya iniciado, se registra dónde se encontró el vehículo.
        if (order.site === 'ROAD' && ['IN_PROGRESS', 'PAUSED'].includes(order.status) && !order.arrived) {
            actions.unshift(['arrive_service', 'fa-location-crosshairs', 'primary']);
        }

        return $('<div class="col-12 col-md-6">').append($('<div class="card bg-surface border rounded-4 h-100">').append($('<div class="card-body p-3">').append(
            $('<div class="d-flex justify-content-between gap-2 mb-2">').append(
                $('<span class="fw-semibold">').text(order.plate).append(order.site === 'ROAD' ? $('<i class="fa-solid fa-road ms-2 text-warning">').attr({ title: texts.rescue, 'aria-label': texts.rescue, role: 'img' }) : null),
                $('<span class="badge rounded-pill bg-primary-subtle text-primary-emphasis align-self-start">').text(texts.orderStatuses[order.status]),
            ),
            $('<div class="fs-3 fw-semibold" role="timer">').append('<i class="fa-solid fa-stopwatch fa-sm me-2 text-body-secondary"></i>', document.createTextNode(elapsed(order))),
            $('<div class="small text-body-secondary mb-3">').text(`${texts.estimated.replace(':minutes', order.estimated_minutes ?? 0)} · ${progress(order)}`),
            taskList(order),
            order.status === 'PENDING_APPROVAL'
                ? $('<div class="small text-body-secondary">').text(texts.awaitingSupervisor)
                : $('<div class="d-flex flex-wrap gap-2">').append([...actions, ...controlButtons(order), ...voidButtons(order)].map((action) => orderButton(order, ...action))),
        )));
    }));
};

const renderConflicts = () => {
    const conflicts = snapshot?.conflicts ?? [];

    app.find('[data-conflict-section]').toggleClass('d-none', !conflicts.length);
    app.find('[data-conflicts]').empty().append(conflicts.map((conflict) => $('<li class="list-group-item bg-surface">').append(
        $('<div class="fw-semibold">').text([texts.types[conflict.type], snapshot.vehicles.find((vehicle) => vehicle.id === conflict.vehicle_id)?.plate].filter(Boolean).join(' · ')),
        $('<div class="small">').text(conflict.details),
        $('<div class="small text-body-secondary">').text(formatDate(conflict.device_date)),
    )));
};

// Órdenes activas del resto del taller: solo para consultar.
const renderWorkshopOrders = () => {
    const rows = snapshot?.workshop_orders ?? [];
    const waiting = new Set(operations.filter((operation) => operation.status === 'PENDING' && operation.type === 'request_takeover').map((operation) => operation.payload.order_id));

    $('[data-workshop-section]').toggleClass('d-none', !rows.length);
    $('[data-workshop-orders]').empty().append(rows.map((row) => $('<li class="list-group-item bg-surface d-flex justify-content-between align-items-start gap-2">').append(
        $('<div class="small">').append(
            $('<div class="fw-semibold">').text(row.plate),
            $('<div class="text-body-secondary">').text(texts.startedBy.replace(':name', row.started_by)),
            row.team.length ? $('<div class="text-body-secondary">').text(texts.withTeam.replace(':names', row.team.join(', '))) : null,
            $('<div class="text-body-secondary">').text(formatDate(row.started_at)),
        ),
        $('<div class="d-flex flex-column align-items-end gap-2">').append(
            $('<span class="badge rounded-pill bg-primary-subtle text-primary-emphasis">').text(texts.orderStatuses[row.status] ?? row.status),
            waiting.has(row.id) || row.takeover === 'PENDING'
                ? $('<span class="small text-warning-emphasis">').text(texts.requestPending)
                : $('<button type="button" class="btn btn-sm btn-outline-primary portal-icon-btn">').attr({ 'data-takeover': row.id, 'data-plate': row.plate }).append('<i class="fa-solid fa-hand me-1"></i>', document.createTextNode(texts.requestJoin)),
            row.takeover === 'REJECTED' && !waiting.has(row.id) ? $('<span class="small text-danger">').text(texts.requestRejected) : null,
        ),
    )));
};

$(document).on('click', '[data-takeover]', async function () {
    await queue('request_takeover', { order_id: Number(this.dataset.takeover) }, this.dataset.plate);
});

const render = () => {
    renderConflicts();
    renderOrders();
    renderWorkshopOrders();

    if ($('#material-modal').hasClass('show')) {
        const order = openOrders().find((item) => item.uuid === $('[data-material-form] [name="order_uuid"]').val());

        if (order) {
            refreshMaterial(order);
        }
    }

    app.find('[data-connection]')
        .text(navigator.onLine ? texts.online : texts.offline)
        .attr('class', `badge rounded-pill ${navigator.onLine ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis'}`);
    app.find('[data-updated]').text(snapshot ? texts.updated.replace(':date', formatDate(snapshot.downloaded_at)) : texts.never);

    const term = app.find('[data-search]').val().trim().toUpperCase();
    // Sin texto se ofrecen los últimos vehículos atendidos en este teléfono.
    const recent = [...new Set([...operations].sort((a, b) => b.sequence - a.sequence).map((operation) => operation.payload.vehicle_id))]
        .map((id) => snapshot?.vehicles.find((vehicle) => vehicle.id === id)).filter(Boolean).slice(0, 5);
    const plain = (value) => String(value ?? '').toUpperCase().replace(/[\s-]/g, '');
    const vehicles = scanned ?? (term ? (snapshot?.vehicles ?? []).filter((vehicle) => [vehicle.plate, vehicle.unit_code].some((value) => plain(value).includes(plain(term)))) : recent);
    app.find('[data-recent-label]').toggleClass('d-none', Boolean(term) || Boolean(scanned) || !recent.length);

    app.find('[data-vehicles]').empty().append(vehicles.map((vehicle) => {
        const km = currentKm(vehicle);
        const button = (action, icon, label) => $('<button type="button" class="btn portal-action portal-action-primary">')
            .attr({ [action]: vehicle.id, 'aria-label': `${label} ${vehicle.plate}`, title: label })
            .append(`<i class="fa-solid ${icon}"></i>`);

        return $('<div class="list-group-item bg-surface d-flex align-items-center gap-2 py-2">').append(
            $('<div class="me-auto">').append(
                $('<div class="fw-semibold">').text([vehicle.plate, vehicle.unit_code].filter(Boolean).join(' · ')),
                $('<div class="small text-body-secondary">').text([meterText(vehicle, km), isUnderWarranty(vehicle, km) ? texts.warranty : null].filter(Boolean).join(' · ')),
            ),
            hasMeter(vehicle) ? button('data-mileage', 'fa-gauge-high', texts.record) : null,
            button('data-service', 'fa-screwdriver-wrench', texts.newService),
        );
    }));

    if (term && !vehicles.length) {
        app.find('[data-vehicles]').append($('<div class="list-group-item bg-surface text-body-secondary">').text(texts.empty));
    }
};

const load = async () => {
    snapshot = await store('data', 'readonly', (data) => data.get('snapshot')) ?? null;
    operations = (await store('operations', 'readonly', (queue) => queue.getAll())).sort((a, b) => a.sequence - b.sequence);
    render();
};

const request = async (url, options = {}) => {
    const response = await fetch(url, { ...options, headers: { Accept: 'application/json', ...options.headers } });

    if (response.status === 401 || response.status === 419) {
        throw new Error(texts.signIn);
    }

    if (!response.ok) {
        throw new Error(texts.failed);
    }

    return response.json();
};

// Bloqueo global de pantalla con lo que se está haciendo.
const busy = (message, task) => window.portalLoader.while(message, task);

const download = async () => {
    const data = await request(config.dataUrl);
    await store('data', 'readwrite', (target) => target.put(data, 'snapshot'));

    return data;
};

// Guarda la pantalla y sus archivos para abrirla sin señal.
const cacheShell = async () => {
    if (!('caches' in window)) {
        return;
    }

    const assets = performance.getEntriesByType('resource')
        .map((entry) => new URL(entry.name))
        .filter((url) => url.origin === location.origin && /^\/(build|fonts|images)\//.test(url.pathname))
        .map((url) => url.pathname);
    const cache = await caches.open('field-v1');
    await Promise.allSettled([config.url, ...new Set(assets)].map((url) => cache.add(url)));
    // Los archivos de lectura de placas pesan varios MB: solo se descargan si faltan.
    await Promise.allSettled(ocrFiles(config.ocrUrl).map(async (url) => (await cache.match(url)) ?? cache.add(url)));
};

const orderOf = ({ uuid, type, payload }) => payload.order_uuid ?? (type === 'create_service' ? uuid : null);

// Si falló un paso de la orden se retiene todo lo suyo; si falló una evidencia, solo el cierre.
const isHeld = (operation, blockers) => blockers.some((blocker) => blocker.order_uuid
    && blocker.order_uuid === orderOf(operation)
    && (['create_service', 'start_service', 'pause_service', 'resume_service', 'finish_service'].includes(blocker.type) || operation.type === 'close_service'));

// Las fotos van en su propia cola, al final, para no demorar lo demás; antes de un cierre se envían las suyas.
const sendOrder = (pending) => {
    const photos = pending.filter((operation) => operation.type === 'evidence');
    const queued = pending.filter((operation) => operation.type !== 'evidence').flatMap((operation) => (operation.type === 'close_service'
        ? [...photos.filter((photo) => orderOf(photo) === orderOf(operation)), operation]
        : [operation]));

    return [...new Set([...queued, ...photos])];
};

const sync = async () => {
    if (syncing || !navigator.onLine) {
        return;
    }

    syncing = true;
    app.find('[data-sync]').prop('disabled', true).find('i').addClass('fa-spin');

    try {
        // La descarga trae el token vigente para enviar.
        let data = await download();
        const pending = operations.filter((operation) => operation.status === 'PENDING');
        // Lo que depende de un conflicto sin resolver espera a la oficina.
        const blockers = [...(data.conflicts ?? [])];
        let held = 0;

        // De a una: las fotos hacen pesado un envío conjunto.
        for (const operation of sendOrder(pending)) {
            if (isHeld(operation, blockers)) {
                held += 1;
                continue;
            }

            const { uuid, type, payload, device_date } = operation;
            const { results: [result] } = await request(config.syncUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': data.token },
                body: JSON.stringify({ operations: [{ uuid, type, payload, device_date }] }),
            });
            const { image, ...sent } = payload;
            await store('operations', 'readwrite', (queue) => queue.put({ ...operation, payload: sent, status: result.status, details: result.details }));

            if (result.status === 'CONFLICT') {
                blockers.push({ type, order_uuid: orderOf(operation) });
            }
        }

        if (pending.length) {
            data = await download();
        }

        notice(held ? texts.held.replace(':count', held) : (data.workshops.length ? null : texts.noWorkshop));
        await cacheShell();
    } catch (error) {
        notice(error instanceof TypeError ? null : error.message);
    } finally {
        syncing = false;
        app.find('[data-sync]').prop('disabled', false).find('i').removeClass('fa-spin');
        await load();
    }
};

// Con mala señal se libera la pantalla a los 20 s y el envío sigue de fondo.
const send = (message = texts.busy.sync) => navigator.onLine && busy(message, () => Promise.race([sync(), new Promise((resolve) => setTimeout(resolve, 20000))]));

app.on('click', '[data-sync]', () => send());
app.on('input', '[data-search]', () => {
    scanned = null;
    render();
});

const readPlate = async (image) => {
    try {
        const text = await busy(texts.readingPlate, () => readText(image, config.ocrUrl));
        const matches = matchVehicles(text, snapshot?.vehicles ?? []);
        scanned = matches.length ? matches : null;
        // Sin coincidencias queda lo leído en el buscador para corregirlo.
        app.find('[data-search]').val(matches.length ? '' : text.replace(/\s+/g, ' '));
        render();

        if (!matches.length) {
            notice(texts.plateNotFound);
        }
    } catch (error) {
        console.error('OCR error:', error);
        notice(texts.plateFailed);
    }
};

// Escanea la placa (buscador) o el lote (salida de material). Funciona sin conexión.
$(document).on('click', '[data-field-scan]', function () {
    const area = $(this).closest('.input-group').prev('[data-scan-area]')[0];

    startScanner(area, texts.cameraFailed, (code) => {
        const parsed = parseCode(code);

        const vehicle = parsed?.type === 'V' ? findVehicle(parsed.id) : null;
        scanned = null;
        app.find('[data-search]').val(vehicle?.plate ?? code);
        render();
    }, { label: texts.readPlate, onImage: readPlate });
});
$(document).on('hidden.bs.modal', stopScanner);
const findVehicle = (id) => snapshot.vehicles.find((vehicle) => vehicle.id === Number(id));
const showModal = (selector) => window.bootstrap.Modal.getOrCreateInstance(selector).show();
const hideModal = (selector) => window.bootstrap.Modal.getInstance(selector).hide();

const enqueue = (type, payload, label, at = new Date().toISOString(), sequence = Date.now()) => store('operations', 'readwrite', (target) => target.put({
    uuid: crypto.randomUUID(),
    sequence,
    type,
    label,
    payload,
    device_date: at,
    status: 'PENDING',
    details: null,
}));

const queue = async (type, payload, label, message = texts.saved, at = new Date().toISOString()) => {
    const action = texts.types[type];

    await busy(texts.busy.saving.replace(':action', action), async () => {
        await enqueue(type, payload, label, at);
        notice(message);
        await load();
    });
    await send(texts.busy.sending.replace(':action', action));
};

const toggleAnomaly = (form) => {
    const km = form.find('[name="km"]').val();
    const hours = form.find('[name="hours"]').val();
    const vehicle = findVehicle(form.find('[name="vehicle_id"]').val());
    const unusual = Boolean(vehicle) && ((km !== '' && isUnusualKm(vehicle, Number(km))) || (Boolean(hours) && isUnusualHours(vehicle, Number(hours))));

    form.find('[data-anomaly]').toggleClass('d-none', !unusual);
};

$('[data-mileage-form], [data-service-form]').on('input', '[name="km"], [name="hours"]', function () {
    toggleAnomaly($(this.form));
});

const openVehicleForm = (selector, vehicle) => {
    const form = $(`${selector} form`);

    form[0].reset();
    form.find('[name="vehicle_id"]').val(vehicle.id);
    form.find('[name="km"]').attr('placeholder', currentKm(vehicle));
    form.find('[data-plate]').text(vehicle.plate);
    form.find('[data-form-error]').addClass('d-none');
    // Sin medidor no se pide lectura ni foto.
    form.find('[data-meter]').toggleClass('d-none', !hasMeter(vehicle));
    form.find('[name="km"], [name="photo"]').prop('required', hasMeter(vehicle));
    form.find('[name="km"]').val(hasMeter(vehicle) ? '' : currentKm(vehicle));
    form.find('[data-meter-label]').text(vehicle.meter_type === 'HOURS' ? texts.currentHours : texts.currentKm);
    toggleAnomaly(form);
    showModal(selector);

    return form;
};

// Lectura rápida: se elige la placa y se anota el medidor, sin abrir una orden.
const prepareReading = (vehicle) => {
    const form = $('#mileage-modal form');

    form.find('[name="vehicle_id"]').val(vehicle.id);
    form.find('[name="km"]').attr('placeholder', currentKm(vehicle)).prop('required', vehicle.meter_type !== 'HOURS' && !hasHours(vehicle)).val('');
    form.find('[name="hours"]').attr('placeholder', currentHours(vehicle)).val('');
    form.find('[data-meter-label]').text(vehicle.meter_type === 'HOURS' ? texts.currentHours : texts.currentKm);
    form.find('[data-hours-box]').toggleClass('d-none', !hasHours(vehicle));
    toggleAnomaly(form);
};

const openReadingForm = (vehicle) => {
    const form = $('#mileage-modal form');
    const options = (snapshot?.vehicles ?? []).filter(hasMeter);

    form[0].reset();
    form.find('[name="vehicle_id"]').empty().append(options.map((item) => $('<option>').val(item.id).text([item.plate, item.unit_code].filter(Boolean).join(' · '))));
    form.find('[data-form-error]').addClass('d-none');
    prepareReading(vehicle ?? options[0]);
    form.find('[name="vehicle_id"]').val((vehicle ?? options[0]).id);
    showModal('#mileage-modal');
};

$('#mileage-modal [name="vehicle_id"]').on('change', function () {
    prepareReading(findVehicle(this.value));
});

app.on('click', '[data-mileage]', function () {
    openReadingForm(findVehicle(this.dataset.mileage));
});

app.on('click', '[data-quick-reading]', function () {
    openReadingForm(null);
});

// Aprobación para trabajar en garantía: la descargada o la solicitud aún sin enviar.
const warrantyWork = (vehicle) => (operations.some((operation) => operation.status === 'PENDING' && operation.type === 'request_warranty_work' && operation.payload.vehicle_id === vehicle.id)
    ? 'PENDING' : vehicle.warranty_work);

// Muestra la rama interna, la de agencia o la solicitud de aprobación.
const toggleBranch = () => {
    const form = $('[data-service-form]');
    const vehicle = findVehicle(form.find('[name="vehicle_id"]').val());
    const warranty = isUnderWarranty(vehicle, Number(form.find('[name="km"]').val() || currentKm(vehicle)));
    const state = warrantyWork(vehicle);
    const internal = !warranty || form.find('[name="route"]:checked').val() === 'internal';
    const asking = warranty && internal && state !== 'APPROVED';

    form.find('[data-warranty-notice], [data-warranty-choice]').toggleClass('d-none', !warranty);
    form.find('[data-warranty-state]').text({ APPROVED: texts.warrantyApproved, PENDING: texts.warrantyPending }[state] ?? texts.warrantyNeedsApproval);
    form.find('#route-internal').prop('disabled', warranty && state === 'PENDING');
    form.find('[data-service-fields]').toggleClass('d-none', asking).prop('disabled', asking);
    form.find('[data-warranty-request]').toggleClass('d-none', !asking).prop('disabled', !asking);
    form.find('[data-external]').toggleClass('d-none', internal).prop('disabled', internal);
    form.find('[data-internal]').toggleClass('d-none', !internal).prop('disabled', !internal);
};

const linkTypes = ['ATTACH', 'DETACH'];

// Chasis y generador: con quién se asocia, o de quién se separa.
const linkCandidates = (vehicle, type) => {
    const other = { GENERATOR: 'CHASSIS', CHASSIS: 'GENERATOR' }[vehicle.category];
    const mounted = (item) => (item.category === 'GENERATOR' ? item.mounted_on_id !== null : snapshot.vehicles.some((unit) => unit.mounted_on_id === item.id));
    const paired = (item) => (vehicle.category === 'GENERATOR' ? vehicle.mounted_on_id === item.id : item.mounted_on_id === vehicle.id);

    return snapshot.vehicles.filter((item) => item.category === other && (type === 'ATTACH' ? !mounted(item) && !mounted(vehicle) : paired(item)));
};

// Un chasis solo asocia o separa un generador, y un generador un chasis; el resto de equipos, ninguno.
const serviceTypes = $('#service-type option').toArray().map((option) => ({ value: option.value, text: option.textContent }));

const fillTypes = (vehicle) => {
    const other = { GENERATOR: 'CHASSIS', CHASSIS: 'GENERATOR' }[vehicle.category];

    $('#service-type').empty().append(serviceTypes
        .filter((type) => !linkTypes.includes(type.value) || other)
        .map((type) => $('<option>').val(type.value).text(linkTypes.includes(type.value) ? texts[`${type.value}_${other}`] : type.text)));
};

const toggleLink = () => {
    const form = $('[data-service-form]');
    const type = form.find('[name="type"]').val();
    const box = form.find('[data-link-box]');
    const select = box.find('select');
    const isLink = linkTypes.includes(type);

    box.toggleClass('d-none', !isLink);
    select.prop('disabled', !isLink).empty();

    if (isLink) {
        select.append(linkCandidates(findVehicle(form.find('[name="vehicle_id"]').val()), type).map((item) => $('<option>').val(item.id).text(item.plate)));
    }
};

app.on('click', '[data-service]', function () {
    const vehicle = findVehicle(this.dataset.service);
    const form = openVehicleForm('#service-modal', vehicle);

    form.find('[data-service-error]').addClass('d-none');
    form.find('[name="date"]').val(new Date().toLocaleDateString('en-CA'));
    form.find('[name="workshop_id"]').empty().append(snapshot.workshops
        .filter((workshop) => workshop.company_ids.includes(vehicle.company_id))
        .map((workshop) => $('<option>').val(workshop.id).text(workshop.name)));
    const jobsByCategory = Map.groupBy(snapshot.job_types, (job) => job.job_category?.name ?? '');

    form.find('[data-jobs]').empty().append([...jobsByCategory].sort(([a], [b]) => a.localeCompare(b)).flatMap(([category, jobs]) => [
        $('<div class="list-group-item bg-body-secondary small fw-semibold text-uppercase">').text(category),
        ...jobs.map((job) => $('<label class="list-group-item bg-surface d-flex align-items-center gap-2 py-3">').append(
            $('<input type="checkbox" class="form-check-input m-0" name="job_type_ids">').val(job.id),
            $('<span>').text(job.name),
        )),
    ]));
    form.find('[data-package-area]').toggleClass('d-none', !snapshot.packages?.length);
    form.find('[data-package]').empty().append($('<option>').val('').text('—'), (snapshot.packages ?? []).map((item) => $('<option>').val(item.id).text(item.name)));
    form.find(warrantyWork(vehicle) === 'APPROVED' ? '#route-internal' : '#route-agency').prop('checked', true);
    fillTypes(vehicle);
    toggleBranch();
    toggleLink();
});

$('[data-service-form]').on('change', '[data-package]', function () {
    const selected = snapshot.packages?.find((item) => item.id === Number(this.value));

    $(this).closest('form').find('[name="job_type_ids"]').each(function () {
        this.checked = Boolean(selected?.job_type_ids.includes(Number(this.value)));
    });
}).on('input', '[name="km"]', toggleBranch).on('change', '[name="type"]', toggleLink).on('change', '[name="route"]', toggleBranch).on('submit', async function (event) {
    event.preventDefault();

    const values = new FormData(this);
    const vehicle = findVehicle(values.get('vehicle_id'));

    if (values.has('reason')) {
        hideModal('#service-modal');
        await queue('request_warranty_work', { vehicle_id: vehicle.id, reason: values.get('reason') }, vehicle.plate);

        return;
    }

    const payload = { vehicle_id: vehicle.id, type: values.get('type'), km: Number(values.get('km')) };
    const agency = isUnderWarranty(vehicle, payload.km) && values.get('route') !== 'internal';

    if (agency) {
        Object.assign(payload, { agency: values.get('agency'), date: values.get('date'), cost: values.get('cost') || null, details: values.get('details') || null });
    } else {
        Object.assign(payload, { workshop_id: Number(values.get('workshop_id')), job_type_ids: values.getAll('job_type_ids').map(Number), service_package_id: Number(values.get('service_package_id')) || null });

        if (values.has('rescue')) {
            Object.assign(payload, { site: 'ROAD', location: await currentLocation() });
        }

        if (linkTypes.includes(payload.type)) {
            payload.linked_vehicle_id = Number(values.get('linked_vehicle_id'));
        }

        if (!payload.workshop_id || (!payload.job_type_ids.length && !linkTypes.includes(payload.type))) {
            $(this).find('[data-service-error]').text(payload.workshop_id ? texts.selectJob : texts.noWorkshop).removeClass('d-none');

            return;
        }

        if (linkTypes.includes(payload.type) && !payload.linked_vehicle_id) {
            $(this).find('[data-service-error]').text(texts.linkNone).removeClass('d-none');

            return;
        }
    }

    payload.justification = values.get('justification') || null;

    try {
        if (hasMeter(vehicle)) {
            payload.image = await compress(values.get('photo'));
        }
    } catch {
        $(this).find('[data-service-error]').text(texts.photoFailed).removeClass('d-none');

        return;
    }

    hideModal('#service-modal');
    await queue(agency ? 'warranty_service' : 'create_service', payload, vehicle.plate);
});

// Delegado en el documento: los modales quedan fuera de #field-app.
$(document).on('click', '[data-order-action]', async function () {
    const type = this.dataset.orderAction;
    const order = openOrders().find((item) => item.uuid === this.dataset.order);

    if (type === 'checklist' || type === 'signature') {
        openControlForm(type, order);

        return;
    }

    if (type === 'evidence') {
        openControlForm('photo', order);

        return;
    }

    if (type === 'start_service' && missingChecklist(order, 'CHECK_IN')) {
        notice(texts.needChecklist);

        return;
    }

    if (type === 'close_service') {
        const minimum = Number(snapshot?.settings?.min_evidence_photos ?? 0);

        const missing = [
            missingChecklist(order, 'CHECK_OUT') ? texts.needChecklist : null,
            photoCount(order) < minimum ? texts.needPhotos.replace(':count', minimum) : null,
            missingRoadPhoto(order, 'AFTER'),
            !(order.signature_required || snapshot?.settings?.signature_required === '1') || order.signatures.includes('CHECK_OUT') ? null : texts.signatureRequired,
        ].filter(Boolean);

        if (missing.length) {
            notice(missing[0]);

            return;
        }

        const form = $('[data-close-form]');
        form[0].reset();
        form.find('[name="order_uuid"]').val(order.uuid);
        showModal('#close-modal');

        return;
    }

    if (type === 'request_purchase') {
        openPurchaseForm(order);

        return;
    }

    if (type === 'return_material') {
        openReturnPanel(order, Number(this.dataset.line));

        return;
    }

    if (type === 'request_void') {
        const form = $('[data-void-form]');
        form[0].reset();
        form.find('[name="order_uuid"]').val(order.uuid);
        showModal('#void-modal');

        return;
    }

    if (type === 'add_task') {
        const form = $('[data-task-form]');
        const groups = Map.groupBy(snapshot.job_types, (job) => job.job_category?.name ?? '');

        form[0].reset();
        form.find('[name="order_uuid"]').val(order.uuid);
        form.find('[name="job_type_id"]').empty().append([...groups].sort(([a], [b]) => a.localeCompare(b)).map(([category, jobs]) => $('<optgroup>').attr('label', category).append(jobs.map((job) => $('<option>').val(job.id).text(job.name)))));
        showModal('#task-modal');

        return;
    }

    if (type === 'pause_service') {
        const form = $('[data-pause-form]');
        form[0].reset();
        form.find('[name="order_uuid"]').val(order.uuid);
        form.find('[name="labor_id"]').val('');
        showModal('#pause-modal');

        return;
    }

    if (type === 'finish_service') {
        if (order.tasks?.some((task) => task.status !== 'DONE')) {
            notice(texts.needTasks);

            return;
        }

        const missing = missingRoadPhoto(order, 'BEFORE');

        if (missing) {
            notice(missing);

            return;
        }

        const form = $('[data-finish-form]');
        form.find('[name="order_uuid"]').val(order.uuid);
        showModal('#finish-modal');

        return;
    }

    if (type === 'issue_material') {
        openMaterialForm(order);

        return;
    }

    this.disabled = true;
    const payload = { order_uuid: order.uuid, vehicle_id: order.vehicle_id };

    if (['arrive_service', 'start_service', 'resume_service'].includes(type)) {
        await queueWithLocation(type, payload, order);
    } else {
        await queue(type, payload, order.plate);
    }
});

$('[data-close-form]').on('submit', async function (event) {
    event.preventDefault();

    const values = Object.fromEntries(new FormData(this));
    const order = openOrders().find((item) => item.uuid === values.order_uuid);

    hideModal('#close-modal');
    const location = order.site === 'ROAD' ? await currentLocation() : null;
    await queue('close_service', { order_uuid: order.uuid, vehicle_id: order.vehicle_id, delivered_to: values.delivered_to.trim() || null, location }, order.plate);
});

// Compra de emergencia: solicitar, y confirmar lo comprado cuando ya está aprobada.
const openPurchaseForm = (order) => {
    const form = $('[data-purchase-form]');
    const waiting = new Set(operations.filter((operation) => operation.status === 'PENDING' && operation.type === 'receive_purchase').map((operation) => operation.payload.purchase_id));

    form[0].reset();
    form.find('[name="order_uuid"]').val(order.uuid);
    const cash = snapshot.suppliers.filter((supplier) => supplier.payment_terms === 'CASH');
    const options = (suppliers) => suppliers.map((supplier) => $('<option>').val(supplier.id).text(supplier.name));

    form.find('[data-purchase-request] [name="supplier_id"]').empty().append(options(snapshot.suppliers));
    form.find('[data-purchase-now] [name="supplier_id"]').empty().append(options(cash));
    form.find('[name="item_id"]').empty().append(snapshot.items.map((item) => $('<option>').val(item.id).text(`${item.name} (${item.unit})`)));
    form.find('[data-purchase-modes]').toggleClass('d-none', !cash.length);
    togglePurchaseReceipt(null, cash.length ? 'now' : 'request');
    $('[data-purchase-list]').empty().append((order.purchases ?? []).map((purchase) => $('<div class="list-group-item bg-surface d-flex justify-content-between align-items-center gap-2">').append(
        $('<div>').append(
            $('<div>').text(`${purchase.item} × ${Number(purchase.quantity)}`),
            $('<div class="small text-body-secondary">').text(`${purchase.supplier} · ${waiting.has(purchase.id) ? texts.pending : purchase.label}`),
        ),
        purchase.receivable && !waiting.has(purchase.id)
            ? $('<button type="button" class="btn btn-sm btn-primary portal-icon-btn">').attr('data-confirm-purchase', purchase.id).data('purchase', purchase).text(texts.types.receive_purchase)
            : null,
    )));
    showModal('#purchase-modal');
};

const togglePurchaseReceipt = (purchase, mode = 'request') => {
    const now = !purchase && mode === 'now';

    $('[data-purchase-now]').toggleClass('d-none', !now).prop('disabled', !now);
    $('[data-purchase-modes]').toggleClass('d-none', Boolean(purchase) || !$('[data-purchase-now] [name="supplier_id"] option').length);
    $('[data-purchase-mode]').each(function () {
        const active = $(this).data('purchase-mode') === (now ? 'now' : 'request');

        $(this).toggleClass('btn-primary', active).toggleClass('btn-outline-primary', !active);
    });
    $('[data-purchase-request]').toggleClass('d-none', Boolean(purchase) || now).prop('disabled', Boolean(purchase) || now);
    $('[data-purchase-receipt]').toggleClass('d-none', !purchase).prop('disabled', !purchase);
    $('[data-purchase-form] [name="purchase_id"]').val(purchase?.id ?? '');
    $('[data-purchase-form] [name="received_quantity"]').val(purchase ? Number(purchase.quantity) : '');
    $('[data-purchase-form] [name="actual_unit_cost"]').val(purchase?.estimated_cost ?? '');
};

$('[data-purchase-mode]').on('click', function () {
    togglePurchaseReceipt(null, $(this).data('purchase-mode'));
});

$('[data-purchase-list]').on('click', '[data-confirm-purchase]', function () {
    togglePurchaseReceipt($(this).data('purchase'));
});

$('[data-purchase-form]').on('submit', async function (event) {
    event.preventDefault();

    const values = new FormData(this);
    const order = openOrders().find((item) => item.uuid === values.get('order_uuid'));
    const base = { order_uuid: order.uuid, vehicle_id: order.vehicle_id };

    if (values.has('unit_cost')) {
        const photos = (await Promise.all(values.getAll('photo').filter((file) => file?.size).map((file) => compress(file).catch(() => null)))).filter(Boolean);

        hideModal('#purchase-modal');
        await queue('emergency_purchase', { ...base, supplier_id: Number(values.get('supplier_id')), item_id: Number(values.get('item_id')), quantity: Number(values.get('quantity')), unit_cost: Number(values.get('unit_cost')), reference: values.get('reference') || null, ...(photos.length ? { images: photos } : {}) }, order.plate);

        return;
    }

    if (!values.has('received_quantity')) {
        hideModal('#purchase-modal');
        await queue('request_purchase', { ...base, supplier_id: Number(values.get('supplier_id')), item_id: Number(values.get('item_id')), quantity: Number(values.get('quantity')), estimated_cost: values.get('estimated_cost') || null }, order.plate);

        return;
    }

    const images = (await Promise.all(values.getAll('photo').filter((file) => file?.size).map((file) => compress(file).catch(() => null)))).filter(Boolean);

    hideModal('#purchase-modal');
    await queue('receive_purchase', { ...base, purchase_id: Number(values.get('purchase_id')), quantity: Number(values.get('received_quantity')), actual_unit_cost: Number(values.get('actual_unit_cost')), reference: values.get('reference') || null, ...(images.length ? { images } : {}) }, order.plate);
});

$('[data-void-form]').on('submit', async function (event) {
    event.preventDefault();

    const values = Object.fromEntries(new FormData(this));
    const order = openOrders().find((item) => item.uuid === values.order_uuid);

    hideModal('#void-modal');
    await queue('request_void', { ...values, vehicle_id: order.vehicle_id }, order.plate);
});

// Devolución dentro del mismo modal de materiales; la cantidad máxima es lo que queda sin devolver.
let returning = null;

const closeReturnPanel = () => {
    returning = null;
    $('[data-return-panel]').addClass('d-none').prop('disabled', true);
};

const openReturnPanel = (order, lineId) => {
    const line = order.lines.find((item) => item.id === lineId && !item.pending);

    if (!line) {
        return;
    }

    const panel = $('[data-return-panel]');

    returning = { uuid: order.uuid, lineId };
    panel.find('input, textarea').val('');
    panel.find('select').prop('selectedIndex', 0);
    panel.find('[data-return-label]').text(line.item);
    panel.find('#return-quantity').attr('max', line.quantity).attr('placeholder', `${Number(line.quantity.toFixed(3))} ${line.unit}`);
    panel.prop('disabled', false).removeClass('d-none');
    panel[0].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    panel.find('#return-quantity').trigger('focus');
};

$('[data-return-cancel]').on('click', closeReturnPanel);

$('[data-return-save]').on('click', async () => {
    const panel = $('[data-return-panel]');
    const fields = panel.find('input, select, textarea').toArray();

    if (!returning || fields.some((field) => !field.reportValidity())) {
        return;
    }

    const order = openOrders().find((item) => item.uuid === returning.uuid);
    const payload = {
        order_uuid: order.uuid,
        vehicle_id: order.vehicle_id,
        line_id: returning.lineId,
        quantity: Number(panel.find('#return-quantity').val()),
        condition: panel.find('#return-condition').val(),
        reason: panel.find('#return-reason').val().trim(),
    };

    closeReturnPanel();
    await queue('return_material', payload, order.plate);
});

$('[data-pause-form]').on('submit', async function (event) {
    event.preventDefault();

    const values = new FormData(this);
    const order = openOrders().find((item) => item.uuid === values.get('order_uuid'));
    // Un botón de motivo frecuente o el texto libre.
    const reason = event.originalEvent?.submitter?.value || values.get('reason').trim();

    if (!reason) {
        $(this).find('[name="reason"]').trigger('focus');

        return;
    }

    hideModal('#pause-modal');

    if (values.get('labor_id')) {
        await queue('pause_task', { order_uuid: order.uuid, vehicle_id: order.vehicle_id, labor_id: Number(values.get('labor_id')), reason }, order.plate);

        return;
    }

    await queueWithLocation('pause_service', { order_uuid: order.uuid, vehicle_id: order.vehicle_id, reason }, order);
});

// Mecánicos del taller para elegir quién hizo el trabajo: con búsqueda y de pocos en pocos.
const doerPageSize = 5;
let doerState = { workshop: null, page: 0 };

function renderDoers() {
    const form = $('[data-doer-form]');
    const term = form.find('[data-doer-search]').val().trim().toLowerCase();
    const selected = Number(form.find('[name="mechanic_id"]').val());
    const all = (snapshot?.mechanics ?? []).filter((mechanic) => mechanic.workshop_ids.includes(doerState.workshop) && mechanic.name.toLowerCase().includes(term));
    const pages = Math.max(1, Math.ceil(all.length / doerPageSize));

    doerState.page = Math.min(doerState.page, pages - 1);
    form.find('[data-doer-list]').empty().append(all.slice(doerState.page * doerPageSize, (doerState.page + 1) * doerPageSize).map((mechanic) => $('<button type="button" class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-3">')
        .attr('data-doer', mechanic.id).toggleClass('active', mechanic.id === selected)
        .append('<i class="fa-solid fa-user"></i>', $('<span>').text(mechanic.name))));
    form.find('[data-doer-empty]').toggleClass('d-none', all.length > 0);
    form.find('[data-doer-pager]').toggleClass('d-none', pages < 2);
    form.find('[data-doer-page]').text(`${doerState.page + 1} / ${pages}`);
    form.find('[data-doer-prev]').prop('disabled', doerState.page === 0);
    form.find('[data-doer-next]').prop('disabled', doerState.page >= pages - 1);
}

$(document).on('input', '[data-doer-search]', () => { doerState.page = 0; renderDoers(); });
$(document).on('click', '[data-doer-prev]', () => { doerState.page -= 1; renderDoers(); });
$(document).on('click', '[data-doer-next]', () => { doerState.page += 1; renderDoers(); });
$(document).on('click', '[data-doer]', function () { $('[data-doer-form] [name="mechanic_id"]').val(this.dataset.doer); renderDoers(); });

$(document).on('click', '[data-task-action]', async function () {
    const order = openOrders().find((item) => item.uuid === this.dataset.order);
    const laborId = Number(this.dataset.task);
    const action = this.dataset.taskAction;

    if (!order || Number.isNaN(laborId)) {
        return;
    }

    if (action === 'pause') {
        const form = $('[data-pause-form]');
        form[0].reset();
        form.find('[name="order_uuid"]').val(order.uuid);
        form.find('[name="labor_id"]').val(laborId);
        showModal('#pause-modal');

        return;
    }

    // Con varios mecánicos en la orden se pregunta quién hizo el trabajo.
    if (action === 'who' && snapshot?.me) {
        const form = $('[data-doer-form]');

        form.find('[name="order_uuid"]').val(order.uuid);
        form.find('[name="labor_id"]').val(laborId);
        form.find('[name="action"]').val(action === 'who' ? 'start' : action);
        form.find('[name="mechanic_id"]').val(snapshot.me.id);
        form.find('[data-doer-search]').val('');
        doerState = { workshop: order.workshop_id, page: 0 };
        renderDoers();
        showModal('#doer-modal');

        return;
    }

    await queue(action === 'start' ? 'start_task' : 'complete_task', { order_uuid: order.uuid, vehicle_id: order.vehicle_id, labor_id: laborId }, order.plate);
});

$('[data-doer-form]').on('submit', async function (event) {
    event.preventDefault();

    const values = new FormData(this);
    const order = openOrders().find((item) => item.uuid === values.get('order_uuid'));

    hideModal('#doer-modal');
    await queue(values.get('action') === 'start' ? 'start_task' : 'complete_task', { order_uuid: order.uuid, vehicle_id: order.vehicle_id, labor_id: Number(values.get('labor_id')), mechanic_id: Number(values.get('mechanic_id')) }, order.plate);
});

$('[data-task-form]').on('submit', async function (event) {
    event.preventDefault();

    const values = new FormData(this);
    const order = openOrders().find((item) => item.uuid === values.get('order_uuid'));

    hideModal('#task-modal');
    await queue('add_task', { order_uuid: order.uuid, vehicle_id: order.vehicle_id, job_type_id: Number(values.get('job_type_id')), note: values.get('note').trim() || null }, order.plate);
});

// Existencias por repuesto: lo descargado menos lo que aún no se ha enviado.
const availableStock = (order) => (snapshot?.stock ?? [])
    .filter((stock) => stock.workshop_id === order.workshop_id && stock.company_id === order.company_id)
    .map((stock) => ({
        ...stock,
        quantity: operations
            .filter((operation) => operation.status === 'PENDING' && operation.type === 'issue_material' && operation.payload.item_id === stock.item_id)
            .reduce((total, operation) => total - operation.payload.quantity, Number(stock.quantity)),
    }))
    .filter((stock) => stock.quantity > 0);

let refreshMaterial = () => {};

const openMaterialForm = (order) => {
    const form = $('[data-material-form]');
    const hasStock = availableStock(order).length > 0;

    form[0].reset();
    form.find('[name="order_uuid"]').val(order.uuid);
    closeReturnPanel();
    // Sin existencias del inventario solo queda la compra externa.
    setMaterialMode(hasStock ? 'stock' : 'external');
    refreshMaterial(order);
    showModal('#material-modal');
};

// Lotes disponibles y materiales ya tomados; se vuelve a pintar con cada cambio local.
refreshMaterial = (order) => {
    const form = $('[data-material-form]');
    const batch = form.find('[name="item_id"]');
    const selected = batch.val();
    const stock = availableStock(order);
    const lines = (order.lines ?? []).filter((line) => line.quantity > 0);

    batch.empty().append(stock.map((item) => $('<option>').val(item.item_id)
        .text(`${item.item} · ${Number(item.quantity.toFixed(3))} ${item.unit}`)));

    if (selected && batch.find(`[value="${selected}"]`).length) {
        batch.val(selected);
    }

    batch.trigger('change');

    if (returning) {
        const line = lines.find((item) => item.id === returning.lineId && !item.pending);

        line ? $('#return-quantity').attr('max', line.quantity) : closeReturnPanel();
    }

    const expenses = order.expenses ?? [];
    const expenseStatus = { PENDING: texts.awaitingApproval, REJECTED: texts.rejected };
    const row = () => $('<div class="list-group-item bg-surface d-flex align-items-center gap-2 py-2">');

    const customerParts = order.customer_parts ?? [];

    form.find('[data-suggested-parts]').toggleClass('d-none', !order.suggested_parts?.length).text(`${texts.suggestedParts}: ${(order.suggested_parts ?? []).join(', ')}`);

    form.find('[data-material-lines]').toggleClass('d-none', !lines.length && !expenses.length && !customerParts.length);
    form.find('[data-material-lines-list]').empty().append(customerParts.map((part) => row().append(
        $('<i class="fa-solid fa-hand-holding text-body-secondary" aria-hidden="true"></i>'),
        $('<div class="me-auto small">').text(`${part.description} · ${Number(part.quantity)} ${part.unit ?? ''}`.trim()),
        part.pending ? $('<span class="text-body-secondary px-2" role="img">').attr({ title: texts.pending, 'aria-label': texts.pending }).append('<i class="fa-solid fa-clock"></i>') : null,
    )), expenses.map((expense) => row().append(
        $('<i class="fa-solid fa-receipt text-body-secondary" aria-hidden="true"></i>'),
        $('<div class="me-auto small">').text(`${expense.description} · ${config.currency} ${expense.amount.toLocaleString(config.locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`),
        expense.pending
            ? $('<span class="text-body-secondary px-2" role="img">').attr({ title: texts.pending, 'aria-label': texts.pending }).append('<i class="fa-solid fa-clock"></i>')
            : (expenseStatus[expense.status] ? $('<span class="badge rounded-pill bg-warning-subtle text-warning-emphasis">').text(expenseStatus[expense.status]) : null),
    )), lines.map((line) => $('<div class="list-group-item bg-surface d-flex align-items-center gap-2 py-2">').append(
        $('<div class="me-auto small">').text(`${line.item} · ${Number(line.quantity.toFixed(3))} ${line.unit}`),
        line.pending
            ? $('<span class="text-body-secondary px-2" role="img">').attr({ title: texts.pending, 'aria-label': texts.pending }).append('<i class="fa-solid fa-clock"></i>')
            : $('<button type="button" class="btn portal-action portal-action-primary">')
                .attr({ 'data-order-action': 'return_material', 'data-order': order.uuid, 'data-line': line.id, 'aria-label': texts.types.return_material, title: texts.types.return_material })
                .append('<i class="fa-solid fa-rotate-left"></i>'),
    )));
};

// Material del inventario o compra fuera de inventario (gasto externo) en el mismo modal.
const setMaterialMode = (mode) => {
    const form = $('[data-material-form]');

    ['stock', 'external', 'customer'].forEach((name) => form.find(`[data-${name}-fields]`).prop('disabled', mode !== name).toggleClass('d-none', mode !== name));
    form.find('[data-material-mode]').each(function () {
        const active = this.dataset.materialMode === mode;

        $(this).toggleClass('btn-primary', active).toggleClass('btn-outline-primary', !active);
    });
};

$('[data-material-mode]').on('click', function () {
    setMaterialMode(this.dataset.materialMode);
});



$('[data-order-form]').on('submit', async function (event) {
    event.preventDefault();

    const { photo, ...values } = Object.fromEntries(new FormData(this));
    const order = openOrders().find((item) => item.uuid === values.order_uuid);
    const isMaterial = !$(this).find('[data-stock-fields]').prop('disabled');
    const isCustomer = !$(this).find('[data-customer-fields]').prop('disabled');
    const payload = { ...values, vehicle_id: order.vehicle_id };

    if (photo?.size) {
        try {
            payload.image = await compress(photo);
        } catch {
            notice(texts.photoFailed);

            return;
        }
    }

    if (isCustomer) {
        payload.part_quantity = Number(values.part_quantity);
    } else if (isMaterial) {
        Object.assign(payload, { item_id: Number(values.item_id), quantity: Number(values.quantity) });
    } else {
        payload.amount = Number(values.amount);
    }

    // Se queda abierto para ver el listado actualizado.
    $(this).find(isCustomer ? '[data-customer-fields] input' : (isMaterial ? '[name="quantity"], [name="position"]' : '[data-external-fields] input:not([type="file"]), [data-external-fields] textarea')).val('');

    if (!isMaterial && !isCustomer) {
        resetPhotoFields(this);
    }

    await queue(isCustomer ? 'customer_part' : (isMaterial ? 'issue_material' : 'external_expense'), payload, order.plate);
});

$('[data-finish-form]').on('submit', async function (event) {
    event.preventDefault();

    const uuid = new FormData(this).get('order_uuid');
    const order = openOrders().find((item) => item.uuid === uuid);

    hideModal('#finish-modal');

    if (order) {
        await queueWithLocation('finish_service', { order_uuid: order.uuid, vehicle_id: order.vehicle_id }, order);
    }
});

$('[data-mileage-form]').on('submit', async function (event) {
    event.preventDefault();

    const values = new FormData(this);
    const vehicle = findVehicle(values.get('vehicle_id'));
    const km = values.get('km') === '' ? null : Number(values.get('km'));
    const hours = values.get('hours') ? Number(values.get('hours')) : null;

    if (km === null && hours === null) {
        $(this).find('[data-form-error]').text(texts.needReading).removeClass('d-none');

        return;
    }

    const message = (km !== null && isUnusualKm(vehicle, km)) || (hours !== null && isUnusualHours(vehicle, hours)) ? texts.lower : texts.saved;
    let image = null;

    try {
        image = values.get('photo')?.size ? await compress(values.get('photo')) : null;
    } catch {
        $(this).find('[data-form-error]').text(texts.photoFailed).removeClass('d-none');

        return;
    }

    hideModal('#mileage-modal');
    await queue('odometer_reading', { vehicle_id: vehicle.id, ...(km !== null ? { km } : {}), ...(hours !== null ? { hours } : {}), justification: values.get('justification') || null, ...(image ? { image } : {}) }, vehicle.plate, message);
});

// Ubicación y geocerca: advierte, nunca bloquea.
const currentLocation = () => busy(texts.busy.location, () => new Promise((resolve) => {
    if (!navigator.geolocation) {
        resolve(null);

        return;
    }

    navigator.geolocation.getCurrentPosition(
        ({ coords }) => resolve({ latitude: coords.latitude, longitude: coords.longitude, accuracy: coords.accuracy }),
        () => resolve(null),
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 30000 },
    );
}));

const distanceTo = (workshop, point) => {
    const rad = (degrees) => degrees * Math.PI / 180;
    const a = Math.sin(rad(point.latitude - workshop.latitude) / 2) ** 2
        + Math.cos(rad(workshop.latitude)) * Math.cos(rad(point.latitude)) * Math.sin(rad(point.longitude - workshop.longitude) / 2) ** 2;

    return 12742000 * Math.asin(Math.min(1, Math.sqrt(a)));
};

let outsideAction = null;

const queueWithLocation = async (type, payload, order) => {
    const location = await currentLocation();
    const workshop = snapshot.workshops.find((item) => item.id === order.workshop_id);
    const maximum = Number(snapshot.settings?.gps_max_accuracy_m || 0);
    const send = (comment = null) => queue(type, { ...payload, location, comment }, order.plate);

    if (location && order.site !== 'ROAD' && workshop?.requires_location && workshop.latitude !== null && (!maximum || location.accuracy <= maximum)) {
        const distance = distanceTo(workshop, location);

        if (distance > workshop.radius_meters + workshop.tolerance_meters) {
            // Se conserva la hora real aunque el comentario tarde.
            const at = new Date().toISOString();
            outsideAction = (comment) => queue(type, { ...payload, location, comment }, order.plate, texts.saved, at);
            $('[data-outside-form]')[0].reset();
            $('[data-distance]').text(texts.outside.replace(':meters', Math.round(distance)));
            showModal('#outside-modal');

            return;
        }
    }

    await send();
};

// Cerrar el aviso no cancela la acción: se guarda sin comentario.
const confirmOutside = async () => {
    const action = outsideAction;
    outsideAction = null;
    await action?.($('[data-outside-form] textarea').val() || null);
};

$('[data-outside-form]').on('submit', (event) => {
    event.preventDefault();
    hideModal('#outside-modal');
});
$('#outside-modal').on('hidden.bs.modal', confirmOutside);

const canvas = document.querySelector('.portal-signature');
const pen = canvas.getContext('2d');
let drawing = false;
let hasInk = false;

const point = (event) => {
    const box = canvas.getBoundingClientRect();

    return [(event.clientX - box.left) * canvas.width / box.width, (event.clientY - box.top) * canvas.height / box.height];
};

const clearSignature = () => {
    pen.fillStyle = '#fff';
    pen.fillRect(0, 0, canvas.width, canvas.height);
    hasInk = false;
};

canvas.addEventListener('pointerdown', (event) => {
    drawing = true;
    canvas.setPointerCapture(event.pointerId);
    Object.assign(pen, { strokeStyle: '#000', lineWidth: 3, lineCap: 'round' });
    pen.beginPath();
    pen.moveTo(...point(event));
});
canvas.addEventListener('pointermove', (event) => {
    if (drawing) {
        pen.lineTo(...point(event));
        pen.stroke();
        hasInk = true;
    }
});
['pointerup', 'pointercancel'].forEach((name) => canvas.addEventListener(name, () => { drawing = false; }));
$('[data-signature-clear]').on('click', clearSignature);

// Reduce la foto antes de guardarla en el teléfono.
const compress = (file) => busy(texts.busy.photo, async () => {
    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
    const target = Object.assign(document.createElement('canvas'), { width: Math.round(bitmap.width * scale), height: Math.round(bitmap.height * scale) });
    target.getContext('2d').drawImage(bitmap, 0, 0, target.width, target.height);

    return target.toDataURL('image/jpeg', 0.7);
});

const openControlForm = (name, order) => {
    const form = $(`[data-${name}-form]`);
    const stage = stageOf(order);

    form[0].reset();
    form.find('[name="order_uuid"]').val(order.uuid);
    form.find('[data-form-error]').addClass('d-none');

    if (name === 'signature') {
        clearSignature();
    }

    if (name === 'photo') {
        form.find('[name="type"]').val(order.status === 'FINISHED' ? 'AFTER' : 'BEFORE');
        renderPhotos(order.uuid);
    }

    if (name === 'checklist') {
        const template = templateFor(stage);
        form.find('[name="template_id"]').val(template.id);
        form.find('[data-points]').empty().append([...template.template_items].sort((a, b) => a.sort_order - b.sort_order).map((item) => $('<fieldset class="mb-3">').attr('data-point', item.id).append(
            $('<legend class="fs-6 mb-1">').text(`${item.description}${item.required ? ' *' : ''}`),
            $('<div class="btn-group w-100" role="group">').append(Object.entries(texts.results).flatMap(([value, label]) => {
                const id = `point-${item.id}-${value}`;

                return [
                    $('<input type="radio" class="btn-check">').attr({ id, name: `result-${item.id}`, value, required: item.required }),
                    $('<label class="btn btn-outline-primary portal-icon-btn">').attr('for', id).text(label),
                ];
            })),
            $('<input type="text" class="form-control mt-1" maxlength="500">').attr('data-note', item.id),
        )));
    }

    showModal(`#${name}-modal`);
};

const submitControl = async (form, name, type, build) => {
    const order = openOrders().find((item) => item.uuid === $(form).find('[name="order_uuid"]').val());

    try {
        const payload = await build(order);
        hideModal(`#${name}-modal`);
        await queue(type, { order_uuid: order.uuid, vehicle_id: order.vehicle_id, ...payload }, order.plate);
    } catch (error) {
        $(form).find('[data-form-error]').text(error.message).removeClass('d-none');
    }
};

// Fotos aún sin enviar: se pueden descartar las que salieron mal.
const renderPendingPhotos = (orderUuid) => {
    const pending = operations.filter((operation) => operation.status === 'PENDING' && operation.type === 'evidence' && operation.payload.order_uuid === orderUuid);

    $('[data-pending-title]').toggleClass('d-none', !pending.length);
    $('[data-pending-photos]').empty().append(pending.map((operation) => $('<div class="col-4">').append(
        $('<img class="img-fluid rounded-3 border">').attr({ src: operation.payload.image, alt: texts.photos }),
        $('<button type="button" class="btn btn-outline-danger portal-icon-btn w-100 mt-1">').attr({ 'data-discard-photo': operation.uuid, 'aria-label': texts.discard, title: texts.discard }).append('<i class="fa-solid fa-trash"></i>'),
    )));
};

$('[data-pending-photos]').on('click', '[data-discard-photo]', async function () {
    // Mientras se envía no se toca la cola.
    if (syncing) {
        return;
    }

    const orderUuid = $(this).closest('form').find('[name="order_uuid"]').val();
    await busy(texts.deletePhoto, async () => {
        await store('operations', 'readwrite', (target) => target.delete(this.dataset.discardPhoto));
        await load();
        renderPhotos(orderUuid);
    });
});

// Fotos ya guardadas en la orden: se ven y se pueden eliminar, también sin conexión.
const renderSavedPhotos = (orderUuid) => {
    const saved = openOrders().find((order) => order.uuid === orderUuid)?.evidences ?? [];

    $('[data-saved-title]').toggleClass('d-none', !saved.length);
    $('[data-saved-photos]').empty().append(saved.map((evidence) => $('<div class="col-6 col-sm-4">').append(
        $('<div class="ratio ratio-4x3 rounded-3 border bg-body-secondary overflow-hidden">').append(
            $('<img class="object-fit-cover" loading="lazy">').attr({ src: evidence.url, alt: texts.evidenceTypes[evidence.type] ?? texts.photos }).on('error', function () {
                $(this).replaceWith('<div class="d-flex align-items-center justify-content-center text-body-secondary"><i class="fa-solid fa-image fa-2x"></i></div>');
            }),
        ),
        $('<div class="small text-body-secondary text-truncate mt-1">').text(texts.evidenceTypes[evidence.type] ?? evidence.type),
        $('<button type="button" class="btn btn-outline-danger btn-sm w-100 mt-1">').attr({ 'data-delete-photo': evidence.id, 'aria-label': texts.deletePhoto, title: texts.deletePhoto }).append('<i class="fa-solid fa-trash"></i>'),
    )));
};

const renderPhotos = (orderUuid) => {
    renderSavedPhotos(orderUuid);
    renderPendingPhotos(orderUuid);
};

$('[data-saved-photos]').on('click', '[data-delete-photo]', async function () {
    const orderUuid = $(this).closest('form').find('[name="order_uuid"]').val();
    const order = openOrders().find((item) => item.uuid === orderUuid);

    await busy(texts.deletePhoto, async () => {
        await enqueue('delete_evidence', { order_uuid: orderUuid, vehicle_id: order.vehicle_id, evidence_id: Number(this.dataset.deletePhoto) }, order.plate);
        await load();
        renderPhotos(orderUuid);
    });
    await send(texts.busy.sending.replace(':action', texts.types.delete_evidence));
    renderPhotos(orderUuid);
});

$('[data-all-ok]').on('click', () => $('[data-points] input[value="OK"]').prop('checked', true));

$('[data-checklist-form]').on('submit', function (event) {
    event.preventDefault();
    submitControl(this, 'checklist', 'checklist', (order) => ({
        stage: stageOf(order),
        template_id: Number(this.elements.template_id.value),
        answers: $(this).find('[data-point]').toArray().map((point) => ({
            item_id: Number(point.dataset.point),
            result: $(point).find('input:checked').val(),
            note: $(point).find('[data-note]').val() || null,
        })).filter((answer) => answer.result),
    }));
});

// Cada foto se guarda como su propia evidencia, con el mismo tipo y la misma ubicación.
$('[data-photo-form]').on('submit', async function (event) {
    event.preventDefault();

    const form = $(this);
    const error = (message) => form.find('[data-form-error]').text(message).removeClass('d-none');
    const order = openOrders().find((item) => item.uuid === form.find('[name="order_uuid"]').val());

    const files = [...this.elements.photo.files];

    if (!files.length) {
        error(texts.needPhotoFile);

        return;
    }

    try {
        const images = await Promise.all(files.map(compress)).catch(() => { throw new Error(texts.photoFailed); });
        const location = await currentLocation();
        const at = new Date().toISOString();
        const type = this.elements.type.value;

        await busy(texts.busy.saving.replace(':action', texts.types.evidence), async () => {
            for (const [index, image] of images.entries()) {
                await enqueue('evidence', { order_uuid: order.uuid, vehicle_id: order.vehicle_id, type, image, latitude: location?.latitude ?? null, longitude: location?.longitude ?? null }, order.plate, at, Date.now() + index);
            }

            hideModal('#photo-modal');
            notice(texts.saved);
            await load();
        });
        await send(texts.busy.sending.replace(':action', texts.types.evidence));
    } catch (failure) {
        error(failure.message);
    }
});

$('[data-signature-form]').on('submit', function (event) {
    event.preventDefault();
    submitControl(this, 'signature', 'signature', (order) => {
        if (!hasInk) {
            throw new Error(texts.needSignature);
        }

        return { stage: stageOf(order), signer_name: this.elements.signer_name.value, image: canvas.toDataURL('image/png') };
    });
});

// El cronómetro avanza mientras la pantalla está abierta.
setInterval(renderOrders, 30000);
window.addEventListener('online', sync);
// Reintenta al volver a la app y cada minuto mientras haya pendientes.
document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && sync());
setInterval(() => operations.some((operation) => operation.status === 'PENDING') && sync(), 60000);
window.addEventListener('offline', render);
load().then(sync);
