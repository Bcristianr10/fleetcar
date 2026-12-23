import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;
import jQuery from 'jquery';
import { storage } from './storage';
window.$ = jQuery;
window.jQuery = jQuery;

import DataTable from 'datatables.net-bs5';
import 'datatables.net-bs5/css/dataTables.bootstrap5.css';

import './camera';
import { busyText, hideLoader, lockButtons, showLoader, whileBusy } from './busy';

import * as FilePond from 'filepond';
import FilePondPluginFileValidateSize from 'filepond-plugin-file-validate-size';
import FilePondPluginFileValidateType from 'filepond-plugin-file-validate-type';

FilePond.registerPlugin(FilePondPluginFileValidateSize, FilePondPluginFileValidateType);

window.FilePond = FilePond;

// Se importa después de exponer jQuery.
import('./passkeys');
import('./push');

// El mapa se descarga solo en el formulario que lo usa (página completa o modal).
const loadGeofence = () => {
    const box = document.querySelector('[data-geofence]');

    if (box) {
        import('./geofence').then(({ initGeofence }) => initGeofence(box));
    }

    const orderMap = document.querySelector('[data-order-map]');

    if (orderMap) {
        import('./geofence').then(({ initOrderMap }) => initOrderMap(orderMap));
    }
};

jQuery(document).on('shown.bs.modal', '#form-modal', loadGeofence);
// Aplica el filtro inicial de las listas dependientes (formulario en modal o en página).
jQuery(document).on('shown.bs.modal', '#form-modal', () => jQuery('select[data-filters], select[data-reveals]').trigger('change'));
jQuery(() => jQuery('select[data-filters], select[data-reveals]').trigger('change'));
jQuery(loadGeofence);

// Las gráficas se descargan solo en las pantallas que las usan.
jQuery(() => {
    const charts = document.querySelectorAll('[data-chart]');

    if (charts.length) {
        import('./charts').then(({ initCharts }) => initCharts(charts));
    }
});

// Tema claro, oscuro o automático de la parte pública.
const themeKey = 'portal-theme';
const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
const savedTheme = () => storage.get(themeKey) ?? 'auto';

const applyTheme = () => {
    const theme = savedTheme();
    document.documentElement.dataset.bsTheme = theme === 'auto' ? (systemDark.matches ? 'dark' : 'light') : theme;

    // La barra de estado de la PWA toma el color de la superficie del tema activo.
    const surface = getComputedStyle(document.documentElement).getPropertyValue('--brand-surface').trim();
    jQuery('meta[name="theme-color"]').attr('content', surface);
    jQuery('meta[name="color-scheme"]').attr('content', document.documentElement.dataset.bsTheme === 'dark' ? 'dark' : 'only light');

    jQuery('[data-theme-value]').each(function () {
        const isSelected = this.dataset.themeValue === theme;
        jQuery(this).toggleClass('active', isSelected).attr('aria-pressed', String(isSelected));
    });
};

jQuery(document).on('click', '[data-theme-value]', function () {
    storage.set(themeKey, this.dataset.themeValue);
    applyTheme();
});

systemDark.addEventListener('change', applyTheme);
applyTheme();


// Panel lateral de escritorio: recuerda si está contraído.
jQuery(document).on('click', '[data-sidebar-toggle]', () => {
    const collapsed = document.documentElement.classList.toggle('portal-sidebar-collapsed');
    storage.set('portal-sidebar', collapsed ? 'collapsed' : 'expanded');
});

// Selección múltiple con buscador: lo elegido pasa a etiquetas con una x para quitarlo.
const refreshMulti = (box, open) => {
    const term = box.find('[data-multi-search]').val().trim().toLowerCase();
    const chosen = box.find('[data-multi-chip]').map((index, chip) => String(chip.dataset.value)).get();
    const options = box.find('[data-multi-option]').each((index, option) => option.classList.toggle('d-none', chosen.includes(option.dataset.value) || !option.textContent.toLowerCase().includes(term)));

    box.find('[data-multi-options]').toggleClass('d-none', !open || !options.not('.d-none').length);
};

// Formularios con líneas dinámicas, filtros y confirmaciones.
jQuery(document)
    .on('click', '[data-row-add]', function () {
        const form = jQuery(this).closest('form');
        form.find('[data-rows]').append(form.find('[data-row-template]').html().replaceAll('__INDEX__', Date.now()));
    })
    .on('click', '[data-row-remove]', function () {
        const row = jQuery(this).closest('[data-row]');

        if (row.siblings('[data-row]').length) {
            row.remove();
        }
    })
    // Orden de compra: solo los artículos del proveedor (si tiene) y el último costo como sugerencia.
    .on('focus mousedown', 'form[data-supplier-items] select[name$="[item_id]"]', function () {
        const form = this.closest('form');
        const items = JSON.parse(form.dataset.supplierItems)[form.querySelector('[name="supplier_id"]').value] ?? [];

        Array.from(this.options).forEach((option) => {
            const allowed = !option.value || option.selected || !items.length || items.includes(Number(option.value));
            option.hidden = !allowed;
            option.disabled = !allowed;
        });
    })
    .on('change', 'form[data-supplier-items] select[name$="[item_id]"]', function () {
        const option = this.selectedOptions[0];
        const row = jQuery(this).closest('[data-row]');

        if (option?.value) {
            row.find('[data-conv-unit]').val(option.dataset.purchaseUnit ?? '');
            row.find('[data-conv-factor]').val(option.dataset.factor || 1);
        }

        const cost = jQuery(this).closest('[data-row]').find('input[name$="[estimated_cost]"]');
        const last = JSON.parse(this.form.dataset.lastCosts)[this.value];

        if (last !== undefined && (!cost.val() || cost.data('suggested'))) {
            cost.val(last).data('suggested', true);
        }
    })
    .on('focusin input', '[data-multi-search]', function () {
        refreshMulti(jQuery(this).closest('[data-multi]'), true);
    })
    .on('keydown', '[data-multi-search]', function (event) {
        if (event.key === 'Escape') {
            refreshMulti(jQuery(this).closest('[data-multi]'), false);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            jQuery(this).closest('[data-multi]').find('[data-multi-option]:not(.d-none)').first().trigger('click');
        }
    })
    .on('click', '[data-multi-option]', function () {
        const box = jQuery(this).closest('[data-multi]');
        const option = jQuery(this);

        box.find('[data-multi-chips]').append(
            jQuery('<span class="badge rounded-pill bg-info-subtle text-info-emphasis fw-normal small d-inline-flex align-items-center ps-2 portal-chip" data-multi-chip>').attr('data-value', option.data('value')).append(
                document.createTextNode(option.text()),
                jQuery('<input type="hidden">').attr({ name: `${box.data('name')}[]`, value: option.data('value') }),
                jQuery('<button type="button" class="btn border-0 text-reset portal-chip-remove" data-multi-remove><i class="fa-solid fa-xmark"></i></button>').attr('aria-label', `${box.data('remove')} ${option.text()}`),
            ),
        );
        box.find('[data-multi-search]').val('').trigger('focus');
        refreshMulti(box, true);
    })
    .on('click', '[data-multi-remove]', function () {
        const box = jQuery(this).closest('[data-multi]');

        jQuery(this).closest('[data-multi-chip]').remove();
        refreshMulti(box, box.find('[data-multi-options]').is(':visible'));
    })
    .on('click', (event) => {
        jQuery('[data-multi]').not(jQuery(event.target).closest('[data-multi]')).each((index, box) => refreshMulti(jQuery(box), false));
    })
    .on('change', 'select[data-reveals]', function () {
        // Muestra un bloque solo si la opción elegida lo pide (p. ej. el monto de un alquiler).
        const shown = jQuery(this).find('option:selected').is('[data-reveal]');

        jQuery(this.form).find(`#${this.dataset.reveals}`).toggleClass('d-none', !shown).find('input').prop('disabled', !shown);
    })
    .on('change', 'select[data-filters]', function () {
        // Limita las opciones de otra lista a las del grupo elegido (p. ej. equipos por tipo).
        const target = jQuery(this.form).find(`#${this.dataset.filters}`);

        target.find('option[data-group]').each((index, option) => {
            const hidden = this.value !== '' && option.dataset.group !== this.value;
            option.hidden = hidden;
            option.disabled = hidden;
        });

        target.find('option:selected').is(':disabled') && target.val('');
    })
    .on('change', 'select', function () {
        // Campos que solo aplican a un valor de otro (p. ej. el motor de un cabezal).
        jQuery(this.form).find(`[data-show-if="${this.name}"]`).each((index, box) => jQuery(box).toggleClass('d-none', box.dataset.showValue !== this.value));
    })
    .on('input', '[data-color-input]', function () {
        // El color elegido se guarda en el campo oculto y se ve al instante en la ilustración.
        const field = jQuery(this).closest('[data-color-field]');
        field.find('[data-color-value]').val(this.value);
        field.find('[data-color-preview]')[0].style.setProperty('--fleet-tint', this.value);
    })
    .on('change', '[data-autosubmit]', function () {
        this.form.requestSubmit();
    });

// Confirmación en un modal antes de enviar formularios destructivos.
let formToConfirm = null;

jQuery(document)
    .on('submit', 'form[data-confirm]', function (event) {
        event.preventDefault();
        formToConfirm = this;

        const modal = jQuery('#confirm-modal');
        modal.find('[data-confirm-message]').text(this.dataset.confirm);
        modal.find('[data-confirm-accept]').text(this.dataset.confirmButton).prop('disabled', false);
        modal.find('[data-confirm-reason-box]').toggleClass('d-none', !('confirmReason' in this.dataset)).find('textarea').val('').removeClass('is-invalid');
        bootstrap.Modal.getOrCreateInstance(modal[0]).show();
    })
    .on('click', '[data-confirm-accept]', function () {
        // El motivo, cuando se pide, es obligatorio y viaja como `reason`.
        if (formToConfirm && 'confirmReason' in formToConfirm.dataset) {
            const field = jQuery('#confirm-reason');
            const reason = field.val().trim();

            if (!reason) {
                field.addClass('is-invalid').trigger('focus');

                return;
            }

            jQuery('<input type="hidden" name="reason">').val(reason).appendTo(formToConfirm);
        }

        this.disabled = true;
        showLoader(busyText('processing'));
        // submit() nativo: no vuelve a disparar la confirmación.
        formToConfirm?.submit();
    });

// Tablas con búsqueda, orden y paginación.
const datatableLanguage = JSON.parse(document.getElementById('datatable-language')?.textContent ?? '{}');

document.querySelectorAll('table[data-datatable]').forEach((table) => {
    new DataTable(table, {
        language: datatableLanguage,
        pageLength: 10,
        order: [],
        autoWidth: false,
        columnDefs: [{ targets: '.no-sort', orderable: false, searchable: false }],
    });
});

// Crear y editar en modal: carga el formulario, lo envía y muestra los errores sin salir de la pantalla.
const formModal = () => document.getElementById('form-modal');

const requestModal = (url, options = {}) => fetch(url, {
    ...options,
    headers: { 'X-Modal': '1', 'X-Requested-With': 'XMLHttpRequest', ...options.headers },
});

const loadModal = async (url) => {
    showLoader();
    const response = await requestModal(url).catch(() => null);
    hideLoader();

    // Sesión vencida o sin permiso: navegación normal.
    if (!response?.ok || response.redirected) {
        window.location.assign(url);

        return;
    }

    jQuery(formModal()).find('[data-modal-body]').html(await response.text());
    bootstrap.Modal.getOrCreateInstance(formModal()).show();
};

const showModalErrors = (form, messages) => {
    const list = jQuery('<ul class="mb-0 ps-3">').append(messages.map((message) => jQuery('<li>').text(message)));

    jQuery(form).find('[data-modal-errors]').remove();
    jQuery('<div class="alert alert-danger" role="alert" data-modal-errors>').append(list).prependTo(form)[0].scrollIntoView({ block: 'nearest' });
};

jQuery(document)
    .on('click', 'a[data-modal]', function (event) {
        if (!formModal() || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }

        event.preventDefault();
        loadModal(this.href);
    })
    .on('click', '#form-modal [data-modal-close]', (event) => {
        event.preventDefault();
        bootstrap.Modal.getInstance(formModal()).hide();
    })
    .on('submit', '#form-modal form', async function (event) {
        event.preventDefault();

        if (this.method === 'get') {
            loadModal(`${this.action}?${new URLSearchParams(new FormData(this))}`);

            return;
        }

        if (this.dataset.busy === '1') {
            return;
        }

        this.dataset.busy = '1';
        const unlock = lockButtons(this, event.originalEvent?.submitter);
        const [response, data] = await whileBusy(busyText('saving'), async () => {
            const result = await requestModal(this.action, {
                method: 'POST',
                body: new FormData(this),
                headers: { Accept: 'application/json' },
            }).catch(() => null);

            return [result, await result?.json().catch(() => null)];
        });

        if (data?.redirect) {
            showLoader(busyText('processing'));
            window.location.assign(data.redirect);

            return;
        }

        unlock();
        delete this.dataset.busy;
        showModalErrors(this, data?.errors ? Object.values(data.errors).flat() : [formModal().dataset.error]);
    });

// Pantalla de escaneo: lo leído se busca de inmediato.
$(document).on('click', '[data-scan-camera]', async function () {
    const form = this.closest('[data-scan-form]');
    const { startScanner } = await import('./scanner');

    startScanner(form.querySelector('[data-scan-area]'), form.dataset.scanError, (code) => {
        form.querySelector('[name="code"]').value = code;
        showLoader(busyText('searching'));
        form.submit();
    });
});

// Recibir una orden escaneando: cada artículo leído marca su línea y deja lista su cantidad; solo se recibe lo escaneado.
const scanReceiptLine = (form, rawCode) => {
    const code = rawCode.trim().toUpperCase();
    const status = form.find('[data-receipt-status]');
    const lines = form.find('[data-receipt-line]');
    const line = lines.filter((index, element) => JSON.parse(element.dataset.codes).map((value) => value.toUpperCase()).includes(code)).first();

    if (!code) {
        return;
    }

    if (!line.length) {
        status.removeClass('text-body-secondary text-success').addClass('text-danger').text(form[0].dataset.unknown);

        return;
    }

    // Con el primer escaneo, lo que no se lea queda en cero.
    if (!form.data('scanning')) {
        form.data('scanning', true);
        lines.find('[data-receipt-quantity]').val('');
    }

    const quantity = line.find('[data-receipt-quantity]');

    if (!line.data('scanned')) {
        line.data('scanned', true);
        quantity.val(line[0].dataset.pending);
    }

    line.addClass('border-success').find('[data-receipt-check]').removeClass('d-none');
    line[0].scrollIntoView({ block: 'center', behavior: 'smooth' });
    quantity.trigger('focus').trigger('select');

    const done = lines.filter((index, element) => jQuery(element).data('scanned')).length;
    status.removeClass('text-body-secondary text-danger').addClass('text-success').text(`${done} / ${lines.length}`);
};

jQuery(document)
    .on('keydown', '[data-receipt-code]', function (event) {
        if (event.key !== 'Enter') {
            return;
        }

        event.preventDefault();
        scanReceiptLine(jQuery(this).closest('[data-receipt-form]'), this.value);
        this.value = '';
    })
    .on('click', '[data-receipt-camera]', async function () {
        const form = jQuery(this).closest('[data-receipt-form]');
        const { startScanner } = await import('./scanner');
        const open = () => startScanner(form.find('[data-receipt-area]')[0], form[0].dataset.cameraError, (code) => {
            scanReceiptLine(form, code);
            // Lectura continua: sigue abierta hasta que se vuelva a tocar el botón.
            setTimeout(() => form.data('camera') && open(), 900);
        });

        form.data('camera', !form.data('camera'));
        open();
    });

// Compras por empaque: muestra cuántas unidades entran al inventario y a qué costo cada una.
const refreshConversion = (box) => {
    const factor = Number(box.find('[data-conv-factor]').val() || box.data('factor') || 1);
    const unit = box.find('select option:selected').data('unit') || box.data('unit') || '';
    const quantity = Number(box.find('[data-conv-quantity]').val() || 0);
    const cost = box.find('[data-conv-cost]').val();
    const locale = document.documentElement.lang || undefined;
    const text = [];

    if (factor !== 1 && quantity) {
        text.push(`= ${(quantity * factor).toLocaleString(locale)} ${unit}`);
    }

    if (factor !== 1 && cost !== '' && cost !== undefined) {
        text.push(`${(Number(cost) / factor).toLocaleString(locale, { minimumFractionDigits: 2, maximumFractionDigits: 4 })} / ${unit}`);
    }

    box.find('[data-conv-summary]').text(text.join(' · '));
};

jQuery(document)
    .on('input change', '[data-conv] input, [data-conv] select', function () {
        refreshConversion(jQuery(this).closest('[data-conv]'));
    })
    // Alta rápida de un producto sin salir de la orden de compra.
    .on('click', '[data-quick-item]', function () {
        const form = jQuery(this).closest('form');
        const panel = form.find('[data-quick-item-panel]');

        panel.data('row', jQuery(this).closest('[data-row]')).removeClass('d-none').find('[data-quick="name"]').trigger('focus');
        panel[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
    })
    .on('click', '[data-quick-item-cancel]', function () {
        jQuery(this).closest('[data-quick-item-panel]').addClass('d-none');
    })
    .on('click', '[data-quick-item-save]', function () {
        const panel = jQuery(this).closest('[data-quick-item-panel]');
        const form = panel.closest('form');
        const data = { _token: form.find('[name="_token"]').val(), supplier_id: form.find('[name="supplier_id"]').val() || null };

        panel.find('[data-quick]').each(function () {
            data[this.dataset.quick] = this.value;
        });

        jQuery.post(panel.data('url'), data).done((item) => {
            const option = () => jQuery('<option>').val(item.id).text(item.text).attr({ 'data-unit': item.unit, 'data-purchase-unit': item.purchase_unit ?? '', 'data-factor': item.factor });
            const allowed = JSON.parse(form[0].dataset.supplierItems);

            form.find('select[name$="[item_id]"]').append(option());
            form.find('template[data-row-template]').each(function () {
                this.innerHTML = this.innerHTML.replace('</select>', `${option().prop('outerHTML')}</select>`);
            });

            if (data.supplier_id) {
                allowed[data.supplier_id] = [...(allowed[data.supplier_id] ?? []), item.id];
                form[0].dataset.supplierItems = JSON.stringify(allowed);
            }

            panel.data('row')?.find('select[name$="[item_id]"]').val(item.id).trigger('change');
            panel.addClass('d-none').find('[data-quick="name"], [data-quick="purchase_unit"]').val('');
            panel.find('[data-quick-item-error]').addClass('d-none');
        }).fail((response) => {
            const errors = Object.values(response.responseJSON?.errors ?? {}).flat();

            panel.find('[data-quick-item-error]').removeClass('d-none').find('.alert').text(errors.join(' ') || response.responseJSON?.message || '');
        });
    });

// Área de firma (<x-signature-pad>): se dibuja con el puntero y la imagen queda en el input oculto.
(() => {
    const pads = new WeakMap();
    const state = (canvas) => {
        if (!pads.has(canvas)) {
            const pen = canvas.getContext('2d');

            pen.fillStyle = '#fff';
            pen.fillRect(0, 0, canvas.width, canvas.height);
            Object.assign(pen, { strokeStyle: '#000', lineWidth: 3, lineCap: 'round' });
            pads.set(canvas, { pen, drawing: false });
        }

        return pads.get(canvas);
    };
    const point = (canvas, event) => {
        const box = canvas.getBoundingClientRect();

        return [(event.clientX - box.left) * canvas.width / box.width, (event.clientY - box.top) * canvas.height / box.height];
    };

    jQuery(document)
        .on('pointerdown', '[data-signature-pad] canvas', function (event) {
            const pad = state(this);

            pad.drawing = true;
            this.setPointerCapture(event.originalEvent.pointerId);
            pad.pen.beginPath();
            pad.pen.moveTo(...point(this, event.originalEvent));
        })
        .on('pointermove', '[data-signature-pad] canvas', function (event) {
            const pad = state(this);

            if (pad.drawing) {
                pad.pen.lineTo(...point(this, event.originalEvent));
                pad.pen.stroke();
            }
        })
        .on('pointerup pointercancel', '[data-signature-pad] canvas', function () {
            const pad = state(this);

            if (pad.drawing) {
                pad.drawing = false;
                jQuery(this).closest('[data-signature-pad]').find('[data-signature-value]').val(this.toDataURL('image/png'));
            }
        })
        .on('click', '[data-signature-pad-clear]', function () {
            const root = jQuery(this).closest('[data-signature-pad]');
            const canvas = root.find('canvas')[0];

            pads.delete(canvas);
            state(canvas);
            root.find('[data-signature-value]').val('');
        });
})();
