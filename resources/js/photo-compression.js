/** Return a prepared JPEG/PNG File. maxBytes is bytes and maxDimension is pixels. */
export async function compressPhoto(file, { maxBytes = 2 * 1024 * 1024, maxDimension = 1920 } = {}) {
    if (!/\.(jpe?g|png)$/i.test(file.name)) return file;
    if (!(maxBytes > 0) || !(maxDimension > 0)) throw new Error('Photo size limits must be positive.');
    const limit = maxBytes;
    const longestSide = maxDimension;
    const error = () => new Error(file.name + ': could not prepare this photo. Try a smaller JPEG or PNG.');
    if (file.size > 30 * 1024 * 1024) throw error();
    let image;
    let canvas;
    try {
        image = await createImageBitmap(file);
        canvas = document.createElement('canvas');
        const type = /\.png$/i.test(file.name) ? 'image/png' : 'image/jpeg';
        const scale = Math.min(1, longestSide / Math.max(image.width, image.height));
        for (const factor of [1, 0.8, 0.64, 0.5]) {
            canvas.width = Math.max(1, Math.round(image.width * scale * factor));
            canvas.height = Math.max(1, Math.round(image.height * scale * factor));
            canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise(resolve => canvas.toBlob(resolve, type, 0.82));
            if (blob?.type === type && blob.size > 0 && blob.size <= limit) {
                return new File([blob], file.name, { type });
            }
        }
    } catch {
        throw error();
    } finally {
        image?.close();
        if (canvas) canvas.width = canvas.height = 0;
    }
    throw error();
}

