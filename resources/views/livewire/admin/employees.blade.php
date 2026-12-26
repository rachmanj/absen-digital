<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold">Karyawan</h1>
            <p class="text-sm text-zinc-500">Akun dibuat admin. Karyawan masuk dengan email dan kata sandi ini.</p>
        </div>
        <flux:button variant="primary" wire:click="create">Tambah karyawan</flux:button>
    </div>

    @include('livewire.admin.partials.scope-notice', ['message' => $scopeMessage ?? null])

    @if ($faceMessage)
        <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-200">{{ $faceMessage }}</div>
    @endif

    <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
        <table class="min-w-full text-sm">
            <thead class="bg-zinc-50 text-left dark:bg-zinc-900">
                <tr>
                    <th class="px-4 py-3 font-medium">Nama</th>
                    <th class="px-4 py-3 font-medium">Kantor</th>
                    <th class="px-4 py-3 font-medium">Shift</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($employees as $employee)
                    <tr class="border-t border-zinc-200 dark:border-zinc-700" wire:key="employee-{{ $employee->id }}">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <span class="font-medium">{{ $employee->name }}</span>
                                @if ($employee->isKiosk())
                                    <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-700 dark:bg-indigo-900 dark:text-indigo-200">Petugas QR</span>
                                @endif
                            </div>
                            <div class="text-xs text-zinc-500">{{ $employee->employee_code }} · {{ $employee->email }}</div>
                        </td>
                        <td class="px-4 py-3">{{ $employee->office?->name ?? '—' }}</td>
                        <td class="px-4 py-3">{{ $employee->shift?->name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            {{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}
                            <div class="text-xs text-zinc-500">
                                @if ($employee->face_photo)
                                    Foto acuan ada
                                @else
                                    Foto acuan belum ada
                                @endif
                                @if ($employee->face_photo_pending)
                                    · menunggu persetujuan
                                @endif
                            </div>
                            @if ($employee->face_photo_pending)
                                <img src="{{ route('attendance.face-photo', ['user' => $employee, 'status' => 'pending']) }}" alt="Pengajuan foto {{ $employee->name }}" class="mt-2 h-16 w-16 rounded-lg object-cover" />
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex flex-wrap justify-end gap-2">
                                @if (! $employee->isKiosk() && $employee->face_photo_pending)
                                    <flux:button size="sm" variant="primary" wire:click="approveFace({{ $employee->id }})" wire:confirm="Jadikan foto ini sebagai acuan wajah?">Setujui</flux:button>
                                    <flux:button size="sm" wire:click="rejectFace({{ $employee->id }})" wire:confirm="Tolak pengajuan foto wajah ini?">Tolak</flux:button>
                                @endif
                                <flux:button size="sm" wire:click="edit({{ $employee->id }})">Ubah</flux:button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-zinc-500">Belum ada karyawan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $employees->links() }}

    <flux:modal wire:model="showForm" class="md:w-lg">
        <form wire:submit="save" class="space-y-4">
            <h2 class="text-lg font-semibold">{{ $editingId ? 'Ubah karyawan' : 'Karyawan baru' }}</h2>
            <flux:input wire:model="name" label="Nama" required />
            <flux:input wire:model="email" label="Email" type="email" required />
            <flux:input wire:model="password" label="{{ $editingId ? 'Kata sandi baru (kosongkan jika tidak diubah)' : 'Kata sandi' }}" type="password" :required="! $editingId" />
            @if ($editingId)
                <flux:select wire:model="role" label="Peran" disabled>
                    <option value="employee">Karyawan</option>
                    <option value="kiosk">Petugas QR</option>
                </flux:select>
            @else
                <flux:select wire:model="role" label="Peran" required>
                    <option value="employee">Karyawan</option>
                    <option value="kiosk">Petugas QR</option>
                </flux:select>
            @endif
            <div class="grid grid-cols-2 gap-3">
                <flux:input wire:model="employee_code" label="Kode karyawan" :required="$role === 'employee'" />
                <flux:input wire:model="phone" label="Telepon" />
            </div>
            @if ($readOnlyOffice)
                <flux:select wire:model="office_id" label="Kantor" disabled>
                    @foreach ($offices as $office)
                        <option value="{{ $office->id }}">{{ $office->name }}</option>
                    @endforeach
                </flux:select>
            @else
                <flux:select wire:model="office_id" label="Kantor" required>
                    <option value="">Pilih kantor</option>
                    @foreach ($offices as $office)
                        <option value="{{ $office->id }}">{{ $office->name }}</option>
                    @endforeach
                </flux:select>
            @endif
            <flux:select wire:model="shift_id" label="Shift" :required="$role === 'employee'">
                <option value="">Pilih shift</option>
                @foreach ($shifts as $shift)
                    <option value="{{ $shift->id }}">{{ $shift->name }} ({{ $shift->startsAtLabel() }}–{{ $shift->endsAtLabel() }})</option>
                @endforeach
            </flux:select>
            <flux:checkbox wire:model="is_active" label="Akun aktif" />
            <div class="flex justify-end gap-2">
                <flux:button type="button" wire:click="$set('showForm', false)">Batal</flux:button>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
