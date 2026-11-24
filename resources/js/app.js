import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Shrink a photo to at most `maxSide` pixels on its longest side and re-encode it as JPEG,
 * so phone photos stay well under the server's upload limit.
 */
async function resizePhoto(file, maxSide = 1600, quality = 0.82) {
    const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
    const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close?.();

    const blob = await new Promise((resolve, reject) => {
        canvas.toBlob((result) => (result ? resolve(result) : reject(new Error('encode failed'))), 'image/jpeg', quality);
    });

    return new File([blob], 'bukti-barang-datang.jpg', { type: 'image/jpeg', lastModified: Date.now() });
}

Alpine.data('receiptPhotoPicker', () => ({
    previewUrl: null,
    processing: false,
    submitting: false,
    error: '',

    async pick(event) {
        const file = event.target.files?.[0];
        event.target.value = '';
        if (!file) return;

        this.processing = true;
        this.error = '';

        try {
            const photo = await resizePhoto(file);
            const transfer = new DataTransfer();
            transfer.items.add(photo);
            this.$refs.photo.files = transfer.files;

            if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
            this.previewUrl = URL.createObjectURL(photo);
        } catch (error) {
            this.error = 'Foto tidak bisa dibaca. Coba ambil ulang atau pilih foto lain.';
        } finally {
            this.processing = false;
        }
    },

    reset() {
        if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
        this.previewUrl = null;
        this.processing = false;
        this.submitting = false;
        this.error = '';
        this.$refs.form?.reset();
    },

    submit(event) {
        if (!this.$refs.photo.files.length) {
            event.preventDefault();
            this.error = 'Foto bukti wajib. Tekan "Ambil Foto" atau "Pilih dari Galeri" dulu.';
            return;
        }

        this.submitting = true;
    },

    destroy() {
        if (this.previewUrl) URL.revokeObjectURL(this.previewUrl);
    },
}));

Alpine.start();
