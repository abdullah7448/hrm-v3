const getSwal = () => (typeof window !== 'undefined' ? window.Swal : null);

// Shared look for every dialog: plain, compact, buttons styled by app.css (.btn-*).
const dialogClasses = {
    popup: 'hrm-swal',
    confirmButton: 'btn btn-primary',
    cancelButton: 'btn btn-secondary',
    actions: 'hrm-swal-actions',
};

const toast = (icon, message) => {
    const Swal = getSwal();
    if (!Swal) return alert(message);
    return Swal.fire({
        toast: true,
        position: 'top-end',
        icon,
        title: message,
        showConfirmButton: false,
        timer: icon === 'success' ? 3500 : 6000,
        timerProgressBar: false,
        customClass: { popup: 'hrm-toast' },
    });
};

export const swalSuccess = (message) => toast('success', message);

export const swalError = (message, title = 'Something went wrong') => {
    const Swal = getSwal();
    if (!Swal) return alert(message);
    return Swal.fire({
        icon: 'error',
        title,
        text: message,
        buttonsStyling: false,
        customClass: dialogClasses,
    });
};

export const swalWarning = (message, title = 'Heads up') => {
    const Swal = getSwal();
    if (!Swal) return alert(message);
    return Swal.fire({
        icon: 'warning',
        title,
        text: message,
        buttonsStyling: false,
        customClass: dialogClasses,
    });
};

export const swalConfirm = async ({
    title = 'Are you sure?',
    text = '',
    confirmButtonText = 'Continue',
    icon = 'warning',
    danger = icon === 'warning',
} = {}) => {
    const Swal = getSwal();
    if (!Swal) return confirm(text || title);
    const result = await Swal.fire({
        title,
        text,
        icon,
        showCancelButton: true,
        reverseButtons: true,
        buttonsStyling: false,
        confirmButtonText,
        cancelButtonText: 'Cancel',
        customClass: { ...dialogClasses, confirmButton: danger ? 'btn btn-danger' : 'btn btn-primary' },
    });
    return result.isConfirmed;
};
