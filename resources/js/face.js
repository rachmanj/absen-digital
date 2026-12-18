let modelsReady = null;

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
