// Lightbox galeri polaroid
export default (items) => ({
    items,
    open: false,
    index: 0,

    get item() { return this.items[this.index] ?? null; },

    buka(i) {
        this.index = i;
        this.open = true;
    },

    geser(arah) {
        if (!this.items.length) return;
        this.index = (this.index + arah + this.items.length) % this.items.length;
    },
});
