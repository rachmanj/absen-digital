<div class="flex flex-col gap-4" x-data="faceEnroll()">
    <div>
        <h1 class="text-2xl font-semibold">Foto wajah</h1>
        <p class="mt-1 text-sm text-zinc-500">Unggah satu foto wajah yang jelas. Foto baru dipakai sebagai acuan setelah admin menyetujuinya.</p>
    </div>

    @if ($errorMessage)
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ $errorMessage }}</div>
    @endif

    @if ($successMessage)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200">{{ $successMessage }}</div>
    @endif

    @if ($hasPhoto)
        <div>
            <p class="mb-2 text-sm font-medium text-emerald-700 dark:text-emerald-300">Foto acuan yang berlaku</p>
            <img src="{{ route('attendance.face-photo', auth()->user()) }}" alt="Foto wajah yang disetujui" class="w-full rounded-2xl border border-emerald-200 dark:border-emerald-900" />
        </div>
    @endif

    @if ($hasPending)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950">
            <p class="text-sm font-medium text-amber-800 dark:text-amber-200">Menunggu persetujuan admin. Anda belum bisa mengirim foto lain.</p>
            <img src="{{ route('attendance.face-photo', ['user' => auth()->user(), 'status' => 'pending']) }}" alt="Foto wajah yang diajukan" class="mt-3 w-full rounded-2xl" />
        </div>
    @endif

    <p class="text-sm" x-text="status"></p>
    <video x-ref="video" class="hidden w-full rounded-2xl bg-black" autoplay playsinline></video>
    <canvas x-ref="canvas" class="hidden"></canvas>
    <img x-show="preview" :src="preview" alt="Pratinjau foto wajah" class="w-full rounded-2xl" />

    @unless ($hasPending)
        <input x-ref="file" type="file" accept="image/*" class="hidden" @change="onFile($event)" />

        <button type="button" class="w-full rounded-xl bg-emerald-600 px-4 py-3 font-medium text-white" @click="$refs.file.click()">Unggah foto</button>
        <button type="button" class="w-full rounded-xl border border-emerald-300 px-4 py-3 font-medium text-emerald-800 dark:border-emerald-800 dark:text-emerald-200" x-show="!cameraOn" @click="openCamera()">Ambil dari kamera</button>
        <button type="button" class="w-full rounded-xl bg-emerald-600 px-4 py-3 font-medium text-white" x-show="cameraOn" @click="capture()">Pakai foto ini</button>
    @endunless
</div>
