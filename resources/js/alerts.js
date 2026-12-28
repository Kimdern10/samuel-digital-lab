// SweetAlert2, shared by the website and the admin. The files live in public/sweetalert2 and
// are only downloaded when an alert may be needed, so pages stay fast.

let loading = null;

export const loadSweetAlert = () => {
    if (window.Swal) {
        return Promise.resolve(window.Swal);
    }

    loading ??= new Promise((resolve, reject) => {
        const styles = document.createElement('link');
        styles.rel = 'stylesheet';
        styles.href = '/sweetalert2/sweetalert2.min.css';

        const script = document.createElement('script');
        script.src = '/sweetalert2/sweetalert2.min.js';
        script.onload = () => resolve(window.Swal);
        script.onerror = () => {
            loading = null;
            reject(new Error('SweetAlert could not load.'));
        };

        document.head.append(styles, script);
    });

    return loading;
};

// Match the light or dark mode of the page (the website uses data-theme, the admin a "dark" class)
export const alertStyle = () => {
    const root = document.documentElement;
    const dark = root.classList.contains('dark')
        || root.dataset.theme === 'dark'
        || (! root.dataset.theme && document.querySelector('.site-header') && window.matchMedia('(prefers-color-scheme: dark)').matches);

    return {
        theme: dark ? 'dark' : 'light',
        confirmButtonColor: '#0b7a4b',
        heightAuto: false,
        scrollbarPadding: false,
    };
};
