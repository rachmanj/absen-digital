let modelsReady = null;

export async function resizeDataUrl(dataUrl, maxWidth = 800) {
    return new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => {
            const scale = Math.min(1, maxWidth / image.width);
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(image.width * scale));
            canvas.height = Math.max(1, Math.round(image.height * scale));
            canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
            resolve(canvas.toDataURL('image/jpeg', 0.72));
        };
        image.onerror = () => reject(new Error('Foto tidak bisa diproses.'));
        image.src = dataUrl;
    });
}

export async function describeFace(dataUrl) {
    const faceapi = await import('@vladmandic/face-api');

    if (! modelsReady) {
        modelsReady = Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri('/models'),
            faceapi.nets.faceLandmark68TinyNet.loadFromUri('/models'),
            faceapi.nets.faceRecognitionNet.loadFromUri('/models'),
        ]).catch((error) => {
            modelsReady = null;

            throw error;
        });
    }

    await modelsReady;

    const image = await faceapi.fetchImage(dataUrl);
    const detection = await faceapi
        .detectSingleFace(image, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.45 }))
        .withFaceLandmarks(true)
        .withFaceDescriptor();

    if (! detection) {
        return null;
    }

    return Array.from(detection.descriptor);
}
