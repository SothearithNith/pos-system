import Swal from "sweetalert2";

window.Swal = Swal;

// Bootstrap Icons (already loaded in the layout)
const ICONS = {
    success: "bi-check-lg",
    error: "bi-x-lg",
    warning: "bi-exclamation-lg",
    info: "bi-info-lg",
    question: "bi-question-lg",
};

const known = (type) => (ICONS[type] ? type : "info");
const iconHtml = (type) => `<i class="bi ${ICONS[known(type)]}"></i>`;

const modal = ({ type = "info", icon = type, danger = false } = {}) => ({
    buttonsStyling: false,
    iconHtml: iconHtml(icon),
    customClass: {
        popup: `app-modal app-${known(type)}`,
        confirmButton: `app-btn ${danger ? "app-btn--danger" : "app-btn--primary"}`,
        cancelButton: "app-btn app-btn--ghost",
    },
});

/** Small message in the top-right corner. Good for "saved", "created", "deleted". */
export function toast(type = "success", message = "") {
    type = known(type);

    Swal.fire({
        toast: true,
        backdrop: false,
        position: "top-end",
        icon: type,
        iconHtml: iconHtml(type),
        title: message,
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
        showClass: { popup: "app-toast-in" },
        hideClass: { popup: "app-toast-out" },
        customClass: { popup: `app-toast app-${type}` },
        didOpen: (el) => {
            el.addEventListener("mouseenter", Swal.stopTimer);
            el.addEventListener("mouseleave", Swal.resumeTimer);
        },
    });
}

/** Centered dialog. Good for errors the user must read, like a failed login. */
export function alertBox({
    type = "info",
    title = "",
    text = "",
    confirmText = "OK",
}) {
    Swal.fire({
        ...modal({ type }),
        icon: known(type),
        title,
        text,
        confirmButtonText: confirmText,
    });
}

/** Ask first, then dispatch a Livewire event if the user agrees. */
export async function confirmAction({
    title = "",
    text = "",
    callback,
    params = {},
    confirmText = "Yes",
    cancelText = "Cancel",
    danger = false,
}) {
    const result = await Swal.fire({
        ...modal({
            type: danger ? "error" : "warning",
            icon: "warning",
            danger,
        }),
        icon: "warning",
        title,
        text,
        showCancelButton: true,
        reverseButtons: true,
        focusCancel: danger,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
    });

    if (result.isConfirmed && callback) {
        window.Livewire.dispatch(callback, params);
    }
}

// Livewire 3/4 puts named dispatch params directly on event.detail (older versions wrap them in an array).
const eventPayload = (e) =>
    (Array.isArray(e.detail) ? e.detail[0] : e.detail) ?? {};

window.addEventListener("swal:toast", (e) => {
    const d = eventPayload(e);
    toast(d.type ?? "success", d.message ?? "");
});
window.addEventListener("swal:alert", (e) => alertBox(eventPayload(e)));
window.addEventListener("swal:confirm", (e) => confirmAction(eventPayload(e)));

// Legacy event name used by older components: { icon, title }
window.addEventListener("swal-toast", (e) => {
    const d = eventPayload(e);
    toast(d.icon ?? "warning", d.title ?? "");
});

// Messages flashed with session()->flash(...) before a redirect.
function readFlash() {
    const el = document.getElementById("flash-data");
    if (!el || el.dataset.done) return;
    el.dataset.done = "1";

    try {
        JSON.parse(el.dataset.flash).forEach((f) => toast(f.type, f.message));
    } catch (e) {}
}

document.addEventListener("DOMContentLoaded", readFlash);
document.addEventListener("livewire:navigated", readFlash);
