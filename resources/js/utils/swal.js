const getSwal = () => (typeof window !== 'undefined' ? window.Swal : null);

export const swalSuccess = (message, title = 'Success!') => {
    const Swal = getSwal();
    if (!Swal) return alert(message);
    return Swal.fire({
        icon: 'success',
        title,
        text: message,
        confirmButtonColor: '#2563eb',
        timer: 3000,
        timerProgressBar: true,
    });
};

export const swalError = (message, title = 'Error!') => {
    const Swal = getSwal();
    if (!Swal) return alert(message);
    return Swal.fire({
        icon: 'error',
        title,
        text: message,
        confirmButtonColor: '#dc2626',
    });
};

export const swalWarning = (message, title = 'Notice') => {
    const Swal = getSwal();
    if (!Swal) return alert(message);
    return Swal.fire({
        icon: 'warning',
        title,
        text: message,
        confirmButtonColor: '#d97706',
    });
};

export const swalConfirm = async ({
    title = 'Are you sure?',
    text = '',
    confirmButtonText = 'Yes, continue',
    confirmButtonColor = '#2563eb',
    icon = 'warning',
} = {}) => {
    const Swal = getSwal();
    if (!Swal) return confirm(text || title);
    const result = await Swal.fire({
        title,
        text,
        icon,
        showCancelButton: true,
        confirmButtonColor,
        cancelButtonColor: '#6b7280',
        confirmButtonText,
        cancelButtonText: 'Cancel',
    });
    return result.isConfirmed;
};
