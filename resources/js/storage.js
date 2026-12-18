// localStorage puede estar bloqueado (iframes, navegadores con el almacenamiento denegado): nunca debe romper la página.
const attempt = (action, fallback = null) => {
    try {
        return action();
    } catch {
        return fallback;
    }
};

export const storage = {
    get: (key) => attempt(() => localStorage.getItem(key)),
    set: (key, value) => attempt(() => localStorage.setItem(key, value)),
    remove: (key) => attempt(() => localStorage.removeItem(key)),
};
