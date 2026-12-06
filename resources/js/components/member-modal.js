// Modal detail anggota squad
export default (members) => ({
    members,
    open: false,
    m: null,

    buka(id) {
        this.m = this.members[id] ?? null;
        this.open = !!this.m;
        document.body.style.overflow = this.open ? 'hidden' : '';
    },

    tutup() {
        this.open = false;
        document.body.style.overflow = '';
    },
});
