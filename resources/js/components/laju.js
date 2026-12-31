// Seberapa sering tiap HP kirim posisi. Makin ramai makin jarang, biar jatah hosting cukup buat semua.
export const longgar = (n) => (n <= 3 ? 1 : n <= 5 ? 1.25 : 1.6);
/** Lagi nonton / tabnya nggak kelihatan: cukup sesekali */
export const santai = () => document.hidden;
