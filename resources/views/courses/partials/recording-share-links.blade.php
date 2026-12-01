@php
    $recordingShareLinks = $course->relationLoaded('recordingShareLinks')
        ? $course->recordingShareLinks
        : collect();
@endphp
<div class="card mb-4" id="recording-share-links">
    <div class="card-header">
        <h5 class="mb-0"><i class="fas fa-link me-1"></i> Link do nagrania dla szkoły</h5>
    </div>
    <div class="card-body">
        <p class="small text-muted mb-3">
            Jeden link dla jednej szkoły. Dyrektor przekazuje go nauczycielom. Otwiera nagranie na pnedu.pl bez konta i bez logowania.
            Kolejna szkoła dostaje osobny link, z własną datą, hasłem i licznikiem.
        </p>

        @if($errors->has('school_name') || $errors->has('expires_on') || $errors->has('password'))
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach(['school_name', 'expires_on', 'password'] as $field)
                        @foreach($errors->get($field) as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    @endforeach
                </ul>
            </div>
        @endif

        @if(! $course->relationLoaded('recordingShareLinks'))
            <p class="text-muted mb-0">Linki do nagrania będą dostępne po aktualizacji bazy.</p>
        @elseif($course->videos->isEmpty())
            <p class="text-muted mb-0">Najpierw dodaj nagranie w karcie Nagrania. Potem da się utworzyć link.</p>
        @else
            <form method="post" action="{{ route('courses.recording-share-links.store', $course) }}" class="row g-2 align-items-end mb-4">
                @csrf
                <div class="col-md-4">
                    <label for="recording-share-school" class="form-label">Szkoła</label>
                    <input type="text" name="school_name" id="recording-share-school" class="form-control"
                           value="{{ old('school_name') }}" maxlength="255" required autocomplete="organization"
                           placeholder="np. SP 1 w Krakowie">
                </div>
                <div class="col-md-3">
                    <label for="recording-share-expires" class="form-label">Ważny do końca dnia</label>
                    <input type="date" name="expires_on" id="recording-share-expires" class="form-control"
                           value="{{ old('expires_on', now('Europe/Warsaw')->addDays(14)->toDateString()) }}" required>
                </div>
                <div class="col-md-3">
                    <label for="recording-share-password" class="form-label">Hasło <span class="text-muted">(opcjonalnie)</span></label>
                    <input type="text" name="password" id="recording-share-password" class="form-control"
                           value="{{ old('password') }}" maxlength="100" autocomplete="off" placeholder="puste = sam link">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Utwórz link</button>
                </div>
                <div class="col-12">
                    <p class="form-text mb-0">
                        Hasła nie da się później podejrzeć. Licznik rośnie przy każdym kliknięciu odtworzenia na stronie.
                        Samo otwarcie linku się nie liczy. Odświeżenie i ponowne kliknięcie liczy się jeszcze raz.
                    </p>
                </div>
            </form>
        @endif

        @if($recordingShareLinks->isNotEmpty())
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Szkoła</th>
                            <th>Ważny do</th>
                            <th>Hasło</th>
                            <th>Odtworzenia</th>
                            <th>Link</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recordingShareLinks as $shareLink)
                            @php
                                $shareUrl = $shareLink->publicUrl();
                                $shareInputId = 'recording-share-url-'.$shareLink->id;
                            @endphp
                            <tr>
                                <td>{{ $shareLink->school_name }}</td>
                                <td style="min-width: 16rem;">
                                    @if($shareLink->isRevoked())
                                        <span class="text-muted">{{ $shareLink->expires_on?->format('d.m.Y') }}</span>
                                    @else
                                        <form method="post" action="{{ route('courses.recording-share-links.update', [$course, $shareLink]) }}" class="d-flex gap-1">
                                            @csrf
                                            @method('PUT')
                                            <input type="date" name="expires_on" class="form-control form-control-sm"
                                                   value="{{ $shareLink->expires_on?->toDateString() }}" required aria-label="Data ważności dla {{ $shareLink->school_name }}">
                                            <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap">Zapisz datę</button>
                                        </form>
                                    @endif
                                    <div class="mt-1">
                                        @if($shareLink->isRevoked())
                                            <span class="badge bg-secondary">Wyłączony</span>
                                        @elseif($shareLink->isExpired())
                                            <span class="badge bg-warning text-dark">Po terminie</span>
                                        @else
                                            <span class="badge bg-success">Aktywny</span>
                                        @endif
                                    </div>
                                </td>
                                <td>{{ $shareLink->hasPassword() ? 'tak' : 'brak' }}</td>
                                <td>
                                    <strong>{{ $shareLink->play_count }}</strong>
                                    @if($shareLink->last_played_at)
                                        <div class="small text-muted">ost. {{ $shareLink->last_played_at->timezone('Europe/Warsaw')->format('d.m.Y H:i') }}</div>
                                    @endif
                                </td>
                                <td style="min-width: 16rem;">
                                    @if($shareUrl)
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control font-monospace" id="{{ $shareInputId }}" value="{{ $shareUrl }}" readonly>
                                            <button type="button" class="btn btn-outline-secondary"
                                                    onclick="navigator.clipboard.writeText(document.getElementById('{{ $shareInputId }}').value); this.textContent='Skopiowano'; setTimeout(() => this.textContent='Kopiuj', 2000);">Kopiuj</button>
                                        </div>
                                    @else
                                        <span class="text-muted small">Brak adresu pnedu.pl w konfiguracji.</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    @if(! $shareLink->isRevoked())
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#revokeRecordingShareModal{{ $shareLink->id }}">
                                            Wyłącz
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="form-text mb-0 mt-2">Zmiana daty zostawia ten sam adres i ten sam licznik. Wyłączenie działa od razu, przed końcem dnia.</p>
        @endif
    </div>
</div>

@foreach($recordingShareLinks as $shareLink)
    @if(! $shareLink->isRevoked())
        <div class="modal fade" id="revokeRecordingShareModal{{ $shareLink->id }}" tabindex="-1" aria-labelledby="revokeRecordingShareLabel{{ $shareLink->id }}" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="revokeRecordingShareLabel{{ $shareLink->id }}">Wyłączyć link?</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">Szkoła: <strong>{{ $shareLink->school_name }}</strong></p>
                        <div class="alert alert-warning mb-0">
                            Nauczyciele przestaną otwierać nagranie tym adresem. Licznik odtworzeń zostaje.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Wróć</button>
                        <form method="post" action="{{ route('courses.recording-share-links.revoke', [$course, $shareLink]) }}">
                            @csrf
                            <button type="submit" class="btn btn-danger">Wyłącz link</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endforeach
