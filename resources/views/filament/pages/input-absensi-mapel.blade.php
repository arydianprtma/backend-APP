<x-filament::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-16 pt-4">
            @if ($students && count($students) > 0)
                {{-- Catatan Informasi --}}
                <div
                    class="mb-16 p-4 bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800 rounded-xl">
                    <div class="flex items-start gap-3">
                        <x-heroicon-o-information-circle class="w-5 h-5 text-blue-500 mt-0.5 flex-shrink-0" />
                        <div class="text-sm text-blue-800 dark:text-blue-300">
                            <p class="font-semibold mb-2">Keterangan Aturan Absensi Mapel:</p>
                            <ul class="space-y-1 list-disc list-inside text-blue-700 dark:text-blue-400">
                                <li><strong>Belum Check-In</strong> → Otomatis <span
                                        class="text-red-600 dark:text-red-400 font-bold">Alpha</span> (tidak bisa diubah)
                                </li>
                                <li><strong>Izin / Sakit</strong> (surat disetujui) → Otomatis mengikuti status harian
                                    (tidak bisa diubah)</li>
                                <li><strong>Hadir / Terlambat</strong> → Bisa diubah oleh guru (Hadir, Izin, Sakit, Alpha)
                                </li>
                            </ul>
                            <p class="mt-2 text-xs text-blue-600 dark:text-blue-500 italic">* Siswa wajib melakukan presensi
                                masuk melalui aplikasi agar bisa diabsen di mata pelajaran.</p>
                        </div>
                    </div>
                </div>

                <div style="margin-top: 20px;"
                    class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-white/10 rounded-xl overflow-hidden shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead
                                class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-white/5 dark:text-gray-400 border-b dark:border-white/10">
                                <tr>
                                    <th scope="col" class="px-6 py-4 font-bold tracking-wider">
                                        Nama Siswa
                                    </th>
                                    <th scope="col" class="px-4 py-4 text-center w-24 text-green-600 dark:text-green-400">
                                        Hadir
                                    </th>
                                    <th scope="col" class="px-4 py-4 text-center w-24 text-yellow-600 dark:text-yellow-400">
                                        Izin
                                    </th>
                                    <th scope="col" class="px-4 py-4 text-center w-24 text-blue-600 dark:text-blue-400">
                                        Sakit
                                    </th>
                                    <th scope="col" class="px-4 py-4 text-center w-24 text-red-600 dark:text-red-400">
                                        Alpha
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                                @foreach ($students as $student)
                                    <tr class="group hover:bg-gray-50 dark:hover:bg-white/5 transition duration-150">
                                        @php
                                            $isDisabled = $this->disabledStudents[$student->id] ?? false;
                                            $statusHarian = $attendanceData[$student->id] ?? 'alpha';
                                        @endphp
                                        <th scope="row"
                                            class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap dark:text-white">
                                            {{ $student->name }}
                                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 opacity-70">
                                                {{ $student->nis }}
                                                @if($isDisabled && $statusHarian == 'alpha')
                                                    <span class="ml-2 text-red-500 font-bold">(Belum Check-In)</span>
                                                @endif
                                            </div>
                                        </th>

                                        <!-- Hadir -->
                                        <td class="px-4 py-4 text-center">
                                            <div class="flex items-center justify-center">
                                                <input type="radio" value="present"
                                                    wire:model="attendanceData.{{ $student->id }}"
                                                    name="attendance_{{ $student->id }}" @if($isDisabled) disabled @endif
                                                    class="w-5 h-5 text-green-600 bg-gray-100 border-gray-300 focus:ring-green-500 dark:focus:ring-green-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600 transition-all hover:scale-110 {{ $isDisabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}">
                                            </div>
                                        </td>

                                        <!-- Izin -->
                                        <td class="px-4 py-4 text-center">
                                            <div class="flex items-center justify-center">
                                                <input type="radio" value="permission"
                                                    wire:model="attendanceData.{{ $student->id }}"
                                                    name="attendance_{{ $student->id }}" @if($isDisabled) disabled @endif
                                                    class="w-5 h-5 text-yellow-400 bg-gray-100 border-gray-300 focus:ring-yellow-500 dark:focus:ring-yellow-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600 transition-all hover:scale-110 {{ $isDisabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}">
                                            </div>
                                        </td>

                                        <!-- Sakit -->
                                        <td class="px-4 py-4 text-center">
                                            <div class="flex items-center justify-center">
                                                <input type="radio" value="sick" wire:model="attendanceData.{{ $student->id }}"
                                                    name="attendance_{{ $student->id }}" @if($isDisabled) disabled @endif
                                                    class="w-5 h-5 text-blue-600 bg-gray-100 border-gray-300 focus:ring-blue-500 dark:focus:ring-blue-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600 transition-all hover:scale-110 {{ $isDisabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}">
                                            </div>
                                        </td>

                                        <!-- Alpha -->
                                        <td class="px-4 py-4 text-center">
                                            <div class="flex items-center justify-center">
                                                <input type="radio" value="alpha" wire:model="attendanceData.{{ $student->id }}"
                                                    name="attendance_{{ $student->id }}" @if($isDisabled) disabled @endif
                                                    class="w-5 h-5 text-red-600 bg-gray-100 border-gray-300 focus:ring-red-500 dark:focus:ring-red-600 dark:ring-offset-gray-800 focus:ring-2 dark:bg-gray-700 dark:border-gray-600 transition-all hover:scale-110 {{ $isDisabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }}">
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div style="margin-top: 20px; padding: 16px;" class="flex justify-end">
                    <x-filament::button type="submit" size="lg" wire:loading.attr="disabled">
                        Simpan Absensi
                    </x-filament::button>
                </div>

            @elseif($data['classroom_id'] && $data['schedule_id'])
                <div
                    class="flex flex-col items-center justify-center p-12 text-center bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-white/10 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 mt-8">
                    <div class="p-4 bg-gray-50 dark:bg-white/5 rounded-full mb-4">
                        <x-heroicon-o-users class="w-10 h-10 text-gray-400 dark:text-gray-500" />
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">Tidak Ada Siswa</h3>
                    <p class="text-gray-500 dark:text-gray-400 mt-2 max-w-sm">
                        Belum ada data siswa yang terdaftar di kelas ini. Silakan hubungi admin jika ini adalah kesalahan.
                    </p>
                </div>
            @elseif(!$data['classroom_id'])
                <!-- Empty State Awal -->
                <div
                    class="flex flex-col items-center justify-center p-12 text-center border-2 border-dashed border-gray-300 dark:border-gray-700 rounded-xl mt-8">
                    <div class="p-4 rounded-full mb-4">
                        <x-heroicon-o-cursor-arrow-rays class="w-10 h-10 text-gray-400 dark:text-gray-500" />
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">Pilih Kelas & Mapel</h3>
                    <p class="text-gray-500 dark:text-gray-400 mt-2">
                        Silakan pilih Kelas dan Mata Pelajaran di atas untuk menampilkan daftar siswa.
                    </p>
                </div>
            @endif
        </div>
    </form>
</x-filament::page>