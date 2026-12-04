import * as bootstrap from 'bootstrap';
window.bootstrap = bootstrap;
import jQuery from 'jquery';
window.$ = jQuery;
window.jQuery = jQuery;

import * as FilePond from 'filepond';
import FilePondPluginFileValidateSize from 'filepond-plugin-file-validate-size';
import FilePondPluginFileValidateType from 'filepond-plugin-file-validate-type';

FilePond.registerPlugin(FilePondPluginFileValidateSize, FilePondPluginFileValidateType);

window.FilePond = FilePond;

// Tema claro, oscuro o automático de la parte pública.
const themeKey = 'portal-theme';
const systemDark = window.matchMedia('(prefers-color-scheme: dark)');
const savedTheme = () => localStorage.getItem(themeKey) ?? 'auto';

const applyTheme = () => {
    const theme = savedTheme();
    document.documentElement.dataset.bsTheme = theme === 'auto' ? (systemDark.matches ? 'dark' : 'light') : theme;

    jQuery('[data-theme-value]').each(function () {
        const isSelected = this.dataset.themeValue === theme;
        jQuery(this).toggleClass('active', isSelected).attr('aria-pressed', String(isSelected));
    });
};

jQuery(document).on('click', '[data-theme-value]', function () {
    localStorage.setItem(themeKey, this.dataset.themeValue);
    applyTheme();
});

systemDark.addEventListener('change', applyTheme);
applyTheme();

