@extends('project-owner.layout')

@section('title', 'Pelamar')

@section('content')
    <header class="mb-5">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Pelamar</h1>
        <p class="mt-1 text-sm text-slate-500">Tinjau profil dan skill pemohon, lalu terima atau tolak.</p>
    </header>

    @include('project-owner._flash')

    <form method="GET" action="{{ route('project-owner.pelamar') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <select name="project" aria-label="Filter proyek" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua proyek</option>
            @foreach ($projectOptions as $option)
                <option value="{{ $option->id }}" @selected($projectId === $option->id)>{{ $option->name }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="Filter status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">Semua status</option>
            @foreach (['pending', 'accepted', 'rejected'] as $option)
                <option value="{{ $option }}" @selected($status === $option)>{{ $option }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700">Terapkan</button>
    </form>

    <div class="space-y-3">
        @forelse ($applications as $application)
            @php
                $applicant = $application->user;
                $full = $application->project->team_members_count >= $application->project->max_members;
                $inActiveProject = in_array($applicant->id, $activeMemberIds ?? [], true);
                $cannotAccept = $full || $inActiveProject;
                $blockReason = $inActiveProject
                    ? 'Mahasiswa ini sudah tergabung di proyek aktif lain'
                    : ($full ? "Kuota penuh ({$application->project->team_members_count}/{$application->project->max_members})" : null);
                $modalId = 'dlg-pelamar-' . $application->id;
            @endphp

            <article class="rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-sm">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-semibold text-slate-900">{{ $applicant->name }}</h2>
                            @include('project-owner._status-badge', ['status' => $application->status])
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            Melamar: <span class="font-medium text-slate-700">{{ $application->project->name }}</span>
                            &middot; {{ $application->created_at->diffForHumans() }}
                            @if ($applicant->profile?->nim)
                                &middot; NIM {{ $applicant->profile->nim }}
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button"
                            onclick="document.getElementById('{{ $modalId }}').showModal()"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            Detail
                        </button>

                        @if ($application->status === 'pending')
                            <form method="POST" action="{{ route('project-owner.pelamar.status', $application) }}">
                                @csrf
                                <input type="hidden" name="status" value="accepted">
                                <button type="submit" @disabled($cannotAccept)
                                    @if ($blockReason) title="{{ $blockReason }}" @endif
                                    class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                                    Terima
                                </button>
                            </form>
                            <form method="POST" action="{{ route('project-owner.pelamar.status', $application) }}">
                                @csrf
                                <input type="hidden" name="status" value="rejected">
                                <button type="submit"
                                    class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                    Tolak
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                @if ($application->status === 'pending' && $blockReason)
                    <p class="mt-2 text-xs text-rose-600">
                        {{ $blockReason }}
                    </p>
                @endif
            </article>

            <dialog id="{{ $modalId }}"
                class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 text-left shadow-xl backdrop:bg-slate-900/40">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-lg font-bold text-slate-900">{{ $applicant->name }}</h3>
                            @include('project-owner._status-badge', ['status' => $application->status])
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            Melamar: <span class="font-medium text-slate-700">{{ $application->project->name }}</span>
                            &middot; {{ $application->created_at->diffForHumans() }}
                            @if ($applicant->profile?->nim)
                                &middot; NIM {{ $applicant->profile->nim }}
                            @endif
                        </p>
                        <div class="mt-1.5">
                            @include('project-owner._rating', ['rating' => $ratings[$applicant->id] ?? null])
                        </div>
                    </div>

                    <button type="button"
                        onclick="document.getElementById('{{ $modalId }}').close()"
                        aria-label="Tutup detail pelamar"
                        class="rounded-lg px-2 py-1 text-sm font-semibold text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                        &#10005;
                    </button>
                </div>

                <div class="space-y-4 py-4 text-sm">
                    @if ($application->message)
                        <div>
                            <p class="mb-1 text-xs font-semibold text-slate-500">Pesan lamaran</p>
                            <p class="rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-700">&ldquo;{{ $application->message }}&rdquo;</p>
                        </div>
                    @endif

                    <div>
                        <p class="mb-1 text-xs font-semibold text-slate-500">Bio</p>
                        @if ($applicant->profile?->bio)
                            <p class="text-sm leading-relaxed text-slate-600">{{ $applicant->profile->bio }}</p>
                        @else
                            <p class="text-xs text-slate-400">Belum mencantumkan bio.</p>
                        @endif
                    </div>

                    <div>
                        <p class="mb-1.5 text-xs font-semibold text-slate-500">Skill</p>
                        <div class="flex flex-wrap gap-2">
                            @forelse ($applicant->skills as $skill)
                                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-800">
                                    {{ $skill->name }} &middot; {{ $skill->pivot->level }}
                                </span>
                            @empty
                                <span class="text-xs text-slate-500">Belum mencantumkan skill.</span>
                            @endforelse
                        </div>
                    </div>

                    @if ($applicant->profile?->cv_path)
                        <div>
                            <a href="{{ asset('storage/' . $applicant->profile->cv_path) }}" target="_blank" rel="noopener"
                                class="inline-block rounded-lg border border-slate-300 px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                Lihat CV
                            </a>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
                    <div>
                        @if ($application->status === 'pending' && $blockReason)
                            <span class="text-xs text-rose-600">
                                {{ $blockReason }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center gap-2">
                        @if ($application->status === 'pending')
                            <form method="POST" action="{{ route('project-owner.pelamar.status', $application) }}">
                                @csrf
                                <input type="hidden" name="status" value="accepted">
                                <button type="submit" @disabled($cannotAccept)
                                    @if ($blockReason) title="{{ $blockReason }}" @endif
                                    class="rounded-lg bg-indigo-600 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
                                    Terima
                                </button>
                            </form>
                            <form method="POST" action="{{ route('project-owner.pelamar.status', $application) }}">
                                @csrf
                                <input type="hidden" name="status" value="rejected">
                                <button type="submit"
                                    class="rounded-lg border border-slate-300 px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                    Tolak
                                </button>
                            </form>
                        @endif

                        <button type="button"
                            onclick="document.getElementById('{{ $modalId }}').close()"
                            class="rounded-lg bg-slate-100 px-3.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200">
                            Tutup
                        </button>
                    </div>
                </div>
            </dialog>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-500 shadow-sm">Belum ada pelamar.</div>
        @endforelse
    </div>
@endsection