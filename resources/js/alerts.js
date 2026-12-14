import Swal from "sweetalert2";

window.Swal = Swal;

const isDark = () => document.documentElement.classList.contains("dark");

// Matches the app theme (light / dark) at the moment the alert opens.
const colors = () =>
    isDark()
        ? { background: "#0f172a", color: "#e2e8f0" }
        : { background: "#ffffff", color: "#0f172a" };

const modalBase = () => ({
    ...colors(),
    confirmButtonColor: "#4f46e5",
    cancelButtonColor: "#64748b",
    customClass: {
        popup: "!rounded-3xl",
        confirmButton: "!rounded-xl !px-5 !py-2.5 !font-semibold",
        cancelButton: "!rounded-xl !px-5 !py-2.5 !font-semibold",
    },
});

/** Small message in the top-right corner. Good for "saved", "created", "deleted". */
export function toast(type, message) {
    Swal.fire({
        ...colors(),
        toast: true,
        position: "top-end",
        icon: type,
        title: message,
        showConfirmButton: false,
        timer: 3500,
        timerProgressBar: true,
        customClass: { popup: "!rounded-2xl" },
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
        ...modalBase(),
        icon: type,
        title,
        text,
        confirmButtonText: confirmText,
    });
}
/** Ask first, then dispatch a Livewire event if the user agrees. */
export async function confirmAction({
    title = "",
    text = "",
    callback, // was "event"
    params = {},
    confirmText = "Yes",
    cancelText = "Cancel",
    danger = false,
}) {
    const result = await Swal.fire({
        ...modalBase(),
        icon: "warning",
        title,
        text,
        showCancelButton: true,
        reverseButtons: true,
        focusCancel: danger,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        confirmButtonColor: danger ? "#e11d48" : "#4f46e5",
    });

    if (result.isConfirmed && callback) {
        window.Livewire.dispatch(callback, params); // was "event"
    }
}

// Livewire 3/4 puts named dispatch params directly on event.detail (older versions wrap them in an array).
const payload = (e) => (Array.isArray(e.detail) ? e.detail[0] : e.detail) ?? {};

window.addEventListener("swal:toast", (e) => {
    const d = payload(e);
    toast(d.type ?? "success", d.message ?? "");
});
window.addEventListener("swal:alert", (e) => alertBox(payload(e)));
window.addEventListener("swal:confirm", (e) => confirmAction(payload(e)));

// Messages flashed with session()->flash('success', '...') before a redirect.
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
