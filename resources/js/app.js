// Admin and client account pages: SweetAlert for "are you sure?" questions and saved messages.
import { alertStyle, loadSweetAlert } from './alerts';

loadSweetAlert().catch(() => {});

const ask = async (question, inside) => {
    let Swal;

    try {
        Swal = await loadSweetAlert();
    } catch (error) {
        return window.confirm(question);
    }

    const answer = await Swal.fire({
        ...alertStyle(),
        target: inside ?? document.body,
        icon: 'warning',
        title: question,
        showCancelButton: true,
        focusCancel: true,
        reverseButtons: true,
        confirmButtonText: 'Yes',
        confirmButtonColor: '#dc2626',
        cancelButtonText: 'No',
    });

    return answer.isConfirmed;
};

// Buttons with wire:confirm ask with SweetAlert instead of the browser's own box
document.addEventListener('click', (event) => {
    const button = event.target.closest('[wire\\:confirm]');

    if (! button || button.matches('form')) {
        return;
    }

    button.__livewire_confirm = async (action, instead) => {
        const yes = await ask(button.getAttribute('wire:confirm') || 'Are you sure?', button.closest('dialog[open]'));

        yes ? action() : instead();
    };
}, { capture: true });

// "Saved" messages
let lastToast = null;

const showToast = ({ title, icon, timer }) => {
    window.Swal.fire({
        theme: alertStyle().theme,
        toast: true,
        position: 'top-end',
        icon,
        title,
        timer,
        timerProgressBar: true,
        showConfirmButton: false,
    });
};

window.addEventListener('toast-show', (event) => {
    const text = event.detail?.slots?.text;

    // Until SweetAlert is ready, the normal message shows instead.
    if (! window.Swal || ! text) {
        return;
    }

    event.stopImmediatePropagation();

    const icons = { success: 'success', danger: 'error', warning: 'warning' };

    lastToast = { title: text, icon: icons[event.detail.dataset?.variant] ?? 'info', timer: 3500, at: Date.now() };
    showToast(lastToast);
}, { capture: true });

// When saving opens another page, keep the message on screen
document.addEventListener('livewire:navigated', () => {
    if (lastToast && Date.now() - lastToast.at < 2500) {
        showToast(lastToast);
    }

    lastToast = null;
});
