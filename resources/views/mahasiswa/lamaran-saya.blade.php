@extends('mahasiswa.layout')

@section('title', 'Lamaran Saya')

@section('content')
    <h2 class="text-3xl font-bold text-slate-900 tracking-tight mb-6">Lamaran Saya</h2>

    @if (session('success'))
        <div class="mb-6 p-4 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-700 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm font-medium">
            {{ session('error') }}
        </div>
    @endif

    @php
        $status = [
            null => 'Semua',
            'pending' => 'pending',
            'accepted' => 'accepted',
            'rejected' => 'rejected',
        ];
    @endphp

    <div class="flex items-center gap-2 mb-8 flex-wrap">
        @foreach ($status as $key => $label)
            @php
                $isActive = ($currentStatus === $key);
                $url = $key
                    ? route('mahasiswa.lamaran-saya', ['status' => $key])
                    : route('mahasiswa.lamaran-saya');
            @endphp
            <a href="{{ $url }}"
                class="px-4 py-1.5 rounded-full text-xs transition {{ $isActive ? 'bg-indigo-100 text-indigo-700 font-semibold' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 font-medium' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-slate-400 text-xs font-semibold tracking-wider">
                        <th class="py-4 px-6">Proyek</th>
                        <th class="py-4 px-6">Owner</th>
                        <th class="py-4 px-6">Tanggal</th>
                        <th class="py-4 px-6">Status</th>
                        <th class="py-4 px-6 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($applications ?? collect() as $application)
                        @php
                            $projectModel = $application->project;
                            $isCompletedProject = $projectModel?->status === 'completed';
                            $statusVal = $application->status ?? 'pending';
                            $badgeClass = match ($statusVal) {
                                'accepted' => 'bg-indigo-50 text-indigo-700 font-semibold',
                                'rejected' => 'bg-indigo-50/40 text-indigo-400 font-medium',
                                default => 'bg-indigo-50/60 text-indigo-600 font-medium',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="py-4 px-6 font-semibold text-slate-900">
                                <span>{{ $projectModel?->name ?? '-' }}</span>
                                @if ($statusVal === 'accepted' && $isCompletedProject)
                                    <span class="ml-2 inline-block px-2.5 py-0.5 text-[11px] font-medium rounded-full bg-slate-100 text-slate-600">
                                        Riwayat · Selesai
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-slate-500">
                                {{ $projectModel?->owner?->name ?? '-' }}
                            </td>
                            <td class="py-4 px-6 text-slate-500">
                                {{ $application->created_at?->translatedFormat('d M Y') ?? '-' }}
                            </td>
                            <td class="py-4 px-6">
                                <span class="inline-block px-3 py-1 text-xs rounded-full {{ $badgeClass }}">
                                    {{ $statusVal }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    @if ($statusVal === 'accepted' && $projectModel)
                                        @if ($isCompletedProject)
                                            <a href="{{ route('mahasiswa.tim-saya', $projectModel) }}"
                                                class="inline-block py-2 px-4 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium rounded-xl text-xs transition">
                                                Riwayat tim
                                            </a>
                                        @else
                                            <a href="{{ route('mahasiswa.tim-saya') }}"
                                                class="inline-block py-2 px-4 btn-indigo-custom text-white font-medium rounded-xl text-xs transition shadow-sm">
                                                Buka tim
                                            </a>
                                        @endif
                                    @else
                                        <button type="button"
                                            data-project="{{ $projectModel?->name ?? '-' }}"
                                            data-owner="{{ $projectModel?->owner?->name ?? '-' }}"
                                            data-date="{{ $application->created_at?->translatedFormat('d M Y') ?? '-' }}"
                                            data-status="{{ $statusVal }}"
                                            data-motivation="{{ $application->message ?? '-' }}"
                                            onclick="openDetailModal(this)"
                                            class="py-2 px-4 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 font-medium rounded-xl text-xs transition">
                                            Lihat
                                        </button>

                                        @if ($statusVal === 'pending')
                                            <form action="{{ route('mahasiswa.lamaran-saya.destroy', $application) }}" method="POST"
                                                onsubmit="return confirm('Batalkan lamaran ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                    class="py-2 px-3.5 bg-white border border-rose-200 text-rose-600 hover:bg-rose-50 font-medium rounded-xl text-xs transition">
                                                    Batalkan
                                                </button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 px-6 text-center text-sm text-slate-500">
                                Belum ada lamaran{{ $currentStatus ? " dengan status {$currentStatus}" : '' }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div id="detailModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm hidden items-center justify-center p-4 z-50">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-lg w-full p-6 lg:p-8">
            <h3 id="detailProject" class="text-xl font-bold text-slate-900 mb-1"></h3>
            <p id="detailMeta" class="text-xs text-slate-500 mb-5"></p>

            <div class="mb-4">
                <span class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Status</span>
                <span id="detailStatus" class="inline-block px-3 py-1 bg-indigo-50 text-indigo-700 font-semibold text-xs rounded-full"></span>
            </div>

            <div class="mb-6">
                <span class="block text-xs font-semibold text-slate-400 uppercase tracking-wider mb-1">Pesan Motivasi</span>
                <p id="detailMotivation" class="text-sm text-slate-700 bg-slate-50 border border-slate-200 rounded-xl p-3.5"></p>
            </div>

            <button type="button" onclick="closeDetailModal()"
                class="py-2.5 px-5 bg-white border border-slate-300 text-slate-700 font-medium rounded-xl text-sm hover:bg-slate-50 transition">
                Tutup
            </button>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function openDetailModal(button) {
        document.getElementById('detailProject').innerText = button.getAttribute('data-project');
        document.getElementById('detailMeta').innerText =
            'Owner: ' + button.getAttribute('data-owner') + ' • Tanggal: ' + button.getAttribute('data-date');
        document.getElementById('detailStatus').innerText = button.getAttribute('data-status');
        document.getElementById('detailMotivation').innerText = button.getAttribute('data-motivation');
        const modal = document.getElementById('detailModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeDetailModal() {
        const modal = document.getElementById('detailModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
</script>
@endpush