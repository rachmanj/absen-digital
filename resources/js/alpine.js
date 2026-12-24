import { describeFace, resizeDataUrl } from './face';

document.addEventListener('alpine:init', () => {
    Alpine.data('officeMap', (lat, lng, radius) => ({
        map: null,
        marker: null,
        circle: null,
        boot() {
            if (typeof L === 'undefined') {
                this.$el.textContent = 'Peta tidak dapat dimuat. Isi latitude dan longitude secara manual.';

                return;
            }

            this.map = L.map(this.$el).setView([lat, lng], 16);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap',
            }).addTo(this.map);

            this.marker = L.marker([lat, lng], { draggable: true }).addTo(this.map);
            this.circle = L.circle([lat, lng], { radius: Number(radius) || 100 }).addTo(this.map);

            const sync = (latitude, longitude) => {
                this.$wire.set('latitude', Number(latitude).toFixed(7));
                this.$wire.set('longitude', Number(longitude).toFixed(7));
                this.circle.setLatLng([latitude, longitude]);
            };

            this.marker.on('dragend', (event) => {
                const point = event.target.getLatLng();
                sync(point.lat, point.lng);
            });

            this.map.on('click', (event) => {
                this.marker.setLatLng(event.latlng);
                sync(event.latlng.lat, event.latlng.lng);
            });

            this.$watch('$wire.radius_meters', (value) => {
                this.circle.setRadius(Number(value) || 0);
            });

            setTimeout(() => this.map.invalidateSize(), 250);
        },
    }));

    Alpine.data('qrScanner', () => ({
        scanner: null,
        message: 'Menyalakan kamera...',
        async start() {
            try {
                const { Html5Qrcode } = await import('html5-qrcode');
                this.scanner = new Html5Qrcode('qr-reader');
                await this.scanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: 220 },
                    async (text) => {
                        this.message = 'QR terbaca, mengirim absen...';
                        await this.stop();
                        await this.$wire.submitQr(text);
                    },
                );
                this.message = 'Arahkan kamera ke QR di layar kantor.';
            } catch (error) {
                this.message = 'Kamera tidak bisa dipakai. Izinkan akses kamera lalu coba lagi.';
            }
        },
        async stop() {
            if (! this.scanner) {
                return;
            }

            try {
                await this.scanner.stop();
                this.scanner.clear();
            } catch (error) {
                // Kamera sudah berhenti.
            }
        },
        destroy() {
            this.stop();
        },
    }));

    Alpine.data('selfieCapture', () => ({
        lat: null,
        lng: null,
        accuracy: null,
        offices: [],
        officeId: null,
        preview: null,
        stream: null,
        ready: false,
        cameraOn: false,
        status: 'Mengambil lokasi GPS...',
        locate() {
            if (! navigator.geolocation) {
                this.status = 'HP ini tidak mendukung GPS.';

                return;
            }

            navigator.geolocation.getCurrentPosition(
                async (position) => {
                    this.lat = position.coords.latitude;
                    this.lng = position.coords.longitude;
                    this.accuracy = position.coords.accuracy;
                    this.ready = true;
                    this.status = `Lokasi siap. Akurasi sekitar ${Math.round(this.accuracy)} m.`;

                    try {
                        const list = await this.$wire.selfieOffices(this.lat, this.lng, this.accuracy);
                        this.offices = list ?? [];
                        this.officeId = this.offices[0]?.id ?? null;
                    } catch (error) {
                        this.offices = [];
                        this.officeId = null;
                    }
                },
                () => {
                    this.status = 'Lokasi ditolak. Izinkan GPS lalu muat ulang halaman.';
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 },
            );
        },
        async openCamera() {
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user' },
                    audio: false,
                });
                this.$refs.video.srcObject = this.stream;
                this.$refs.video.classList.remove('hidden');
                this.cameraOn = true;
                this.status = 'Posisikan wajah, lalu ambil foto.';
            } catch (error) {
                this.status = 'Kamera depan tidak bisa dipakai.';
            }
        },
        capture() {
            const video = this.$refs.video;
            const canvas = this.$refs.canvas;
            canvas.width = video.videoWidth || 640;
            canvas.height = video.videoHeight || 480;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            this.preview = canvas.toDataURL('image/jpeg', 0.72);
            this.stopCamera();
            this.status = 'Foto siap dikirim.';
        },
        stopCamera() {
            this.stream?.getTracks().forEach((track) => track.stop());
            this.stream = null;
            this.cameraOn = false;
            if (this.$refs.video) {
                this.$refs.video.srcObject = null;
                this.$refs.video.classList.add('hidden');
            }
        },
        async submit() {
            if (this.lat === null || ! this.preview) {
                this.status = 'Lokasi dan foto selfie wajib ada.';

                return;
            }

            this.status = 'Mengenali wajah...';
            let descriptor = [];
            let measured = false;
            let photo = this.preview;

            try {
                photo = await resizeDataUrl(this.preview);
                descriptor = await describeFace(photo) ?? [];
                measured = true;
            } catch (error) {
                this.status = 'Model wajah tidak termuat. Absen dikirim tanpa skor.';
            }

            await this.$wire.submitSelfie(this.lat, this.lng, this.accuracy, photo, JSON.stringify(descriptor), measured, this.officeId ?? null);
        },
        destroy() {
            this.stopCamera();
        },
    }));

    Alpine.data('faceEnroll', () => ({
        preview: null,
        stream: null,
        cameraOn: false,
        status: 'Unggah foto wajah, atau ambil dari kamera depan.',
        async onFile(event) {
            const file = event.target.files?.[0];
            event.target.value = '';

            if (! file) {
                return;
            }

            const dataUrl = await new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = () => resolve(reader.result);
                reader.onerror = () => reject(new Error('Foto tidak bisa dibaca.'));
                reader.readAsDataURL(file);
            });

            await this.enroll(dataUrl);
        },
        async openCamera() {
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user' },
                    audio: false,
                });
                this.$refs.video.srcObject = this.stream;
                this.$refs.video.classList.remove('hidden');
                this.cameraOn = true;
                this.status = 'Posisikan wajah, lalu pakai foto ini.';
            } catch (error) {
                this.status = 'Kamera depan tidak bisa dipakai.';
            }
        },
        async capture() {
            const video = this.$refs.video;
            const canvas = this.$refs.canvas;
            canvas.width = video.videoWidth || 640;
            canvas.height = video.videoHeight || 480;
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            this.stopCamera();
            await this.enroll(canvas.toDataURL('image/jpeg', 0.72));
        },
        async enroll(dataUrl) {
            this.status = 'Memproses foto...';

            try {
                const prepared = await resizeDataUrl(dataUrl);
                this.preview = prepared;
                this.status = 'Mengenali wajah...';

                const descriptor = await describeFace(prepared);

                if (! descriptor) {
                    this.status = 'Wajah tidak terdeteksi. Gunakan foto yang lebih jelas.';

                    return;
                }

                await this.$wire.save(prepared, JSON.stringify(descriptor));
                this.status = 'Foto dikirim. Menunggu persetujuan admin.';
            } catch (error) {
                this.status = 'Gagal memproses foto. Pastikan model wajah sudah termuat lalu coba lagi.';
            }
        },
        stopCamera() {
            this.stream?.getTracks().forEach((track) => track.stop());
            this.stream = null;
            this.cameraOn = false;
            if (this.$refs.video) {
                this.$refs.video.srcObject = null;
                this.$refs.video.classList.add('hidden');
            }
        },
        destroy() {
            this.stopCamera();
        },
    }));
});
