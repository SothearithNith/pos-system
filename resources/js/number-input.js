// resources/js/number-input.js
document.addEventListener("alpine:init", () => {
    window.Alpine.data("numberInput", (decimals = 2) => ({
        value: "",

        format(v) {
            const [int, dec] = String(v ?? "").split(".");
            return (
                int.replace(/\B(?=(\d{3})+(?!\d))/g, ",") +
                (dec === undefined ? "" : "." + dec)
            );
        },

        clean(v) {
            const [int, ...dec] = v.replace(/[^\d.]/g, "").split(".");
            return dec.length && decimals > 0
                ? int + "." + dec.join("").slice(0, decimals)
                : int;
        },

        // Reformats while typing, keeps the cursor in place, returns the raw number
        type(el) {
            let chars = el.value
                .slice(0, el.selectionStart)
                .replace(/,/g, "").length;
            const raw = this.clean(el.value);
            el.value = this.format(raw);
            let pos = 0;
            while (pos < el.value.length && chars > 0) {
                if (el.value[pos] !== ",") chars--;
                pos++;
            }
            el.setSelectionRange(pos, pos);
            return raw;
        },
    }));
});
