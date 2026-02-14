<x-filament-panels::page>
    <style>
        /* Hide number input arrows */
        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type=number] {
            -moz-appearance: textfield;
        }
    </style>

    <form wire:submit.prevent="save">
        {{ $this->form }}

        <div class="mt-16 pt-4">
            @if(!empty($students) && count($students) > 0)
                {{-- Catatan Singkatan --}}
                <div
                    class="mb-16 p-4 bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800 rounded-xl">
                    <div class="flex items-start gap-3">
                        <x-heroicon-o-information-circle class="w-5 h-5 text-blue-500 mt-0.5 flex-shrink-0" />
                        <div class="text-sm text-blue-800 dark:text-blue-300">
                            <p class="font-semibold mb-2">Keterangan Singkatan Kolom Nilai:</p>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-1 text-blue-700 dark:text-blue-400">
                                <span><strong>UH</strong> = Ulangan Harian</span>
                                <span><strong>UTS</strong> = Ujian Tengah Semester</span>
                                <span><strong>UAS</strong> = Ujian Akhir Semester</span>
                                <span><strong>Tugas</strong> = Nilai Tugas</span>
                                <span><strong>Keterampilan</strong> = Nilai Keterampilan</span>
                            </div>
                            <p class="mt-2 text-xs text-blue-600 dark:text-blue-500 italic">* Rentang nilai: 0 – 100.
                                Kosongkan jika belum ada nilai.</p>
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
                                    <th scope="col" class="px-6 py-4 font-bold tracking-wider min-w-[200px]">Nama Siswa</th>
                                    <th scope="col" class="px-2 py-4 text-center w-24">UH</th>
                                    <th scope="col" class="px-2 py-4 text-center w-24">UTS</th>
                                    <th scope="col" class="px-2 py-4 text-center w-24">UAS</th>
                                    <th scope="col" class="px-2 py-4 text-center w-24">Tugas</th>
                                    <th scope="col" class="px-2 py-4 text-center w-24">Keterampilan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                                @foreach($students as $student)
                                    <tr class="group hover:bg-gray-50 dark:hover:bg-white/5 transition duration-150">
                                        <th scope="row"
                                            class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap dark:text-white">
                                            {{ $student->name }}
                                            <div class="flex items-center gap-2 mt-1">
                                                <span
                                                    class="text-xs px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-500 border border-gray-200 dark:border-gray-700 font-mono">{{ $student->nis }}</span>
                                            </div>
                                        </th>

                                        @foreach(['UH', 'UTS', 'UAS', 'Tugas', 'Keterampilan'] as $type)
                                            <td class="px-2 py-3 text-center">
                                                <input type="number" wire:model.blur="scores.{{ $student->id }}.{{ $type }}"
                                                    class="w-full text-center bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-primary-500 focus:border-primary-500 block p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-primary-500 dark:focus:border-primary-500 transition-colors focus:bg-white dark:focus:bg-gray-800"
                                                    placeholder="-" min="0" max="100">
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div style="margin-top: 20px; padding: 16px;" class="flex justify-end w-full">
                    <x-filament::button type="submit" size="lg">
                        Simpan Semua Nilai
                    </x-filament::button>
                </div>

            @elseif(isset($data['classroom_id']) && isset($data['subject_id']))
                <div
                    class="flex flex-col items-center justify-center p-12 text-center bg-white dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-white/10 shadow-sm ring-1 ring-gray-950/5 dark:ring-white/10 mt-8">
                    <div class="p-4 bg-gray-50 dark:bg-white/5 rounded-full mb-4">
                        <x-heroicon-o-users class="w-10 h-10 text-gray-400 dark:text-gray-500" />
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">Tidak Ada Siswa</h3>
                    <p class="text-gray-500 dark:text-gray-400 mt-2 max-w-sm">
                        Belum ada data siswa yang terdaftar di kelas ini.
                    </p>
                </div>
            @else
                <div
                    class="flex flex-col items-center justify-center p-12 text-center border-2 border-dashed border-gray-300 dark:border-gray-700 rounded-xl mt-8">
                    <div class="p-4 rounded-full mb-4">
                        <x-heroicon-o-pencil-square class="w-10 h-10 text-gray-400 dark:text-gray-500" />
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white">Input Nilai Siswa</h3>
                    <p class="text-gray-500 dark:text-gray-400 mt-2">
                        Silakan pilih <strong>Kelas</strong> dan <strong>Mata Pelajaran</strong> untuk menampilkan form
                        input nilai.
                    </p>
                </div>
            @endif
        </div>
    </form>
</x-filament-panels::page>