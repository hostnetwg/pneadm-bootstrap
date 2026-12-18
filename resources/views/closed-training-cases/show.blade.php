<x-app-layout>
    <x-slot name="header">
        <div class="d-flex justify-content-between align-items-center gap-3">
            @include('closed-training-cases.partials.topic-editor', [
                'inputId' => 'case_topic_header',
                'compact' => true,
                'formClass' => 'flex-grow-1 mb-0',
            ])
            <a href="{{ route('closed-training-cases.index') }}" class="btn btn-outline-secondary text-nowrap">Lista spraw</a>
        </div>
    </x-slot>

    @include('growth-os.partials.readable-styles')

    <div class="container-fluid growth-readable">
            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">{{ session('error') }}</div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning">{{ session('warning') }}</div>
            @endif

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="card mb-4">
                        <div class="card-header fw-semibold">Temat szkolenia</div>
                        <div class="card-body">
                            @include('closed-training-cases.partials.topic-editor', [
                                'inputId' => 'case_topic',
                                'compact' => false,
                                'formClass' => 'mb-0',
                            ])
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-body">
                            <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                                <span class="badge {{ $case->statusBadgeClass() }}">{{ $case->statusLabel() }}</span>
                                @if($case->course)
                                    <span class="badge text-bg-success" title="Szkolenie jest już w kalendarzu">ZAPLANOWANE</span>
                                @endif
                                @if($case->status === \App\Models\ClosedTrainingCase::STATUS_CLOSED)
                                    <span class="badge text-bg-light border">{{ $case->closedOutcomeLabel() }}</span>
                                @endif
                                <span class="text-secondary small">{{ $case->sourceLabel() }}</span>
                            </div>
                            <h3 class="h6 text-uppercase text-secondary">Następne działanie</h3>
                            <p class="fs-5 mb-1 {{ $case->nextActionIsOverdue() ? 'text-danger' : '' }}">{{ $case->next_action ?: 'Nie ustawiono.' }}</p>
                            @if($case->next_action_at)
                                <p class="mb-0 {{ $case->nextActionIsOverdue() ? 'text-danger' : 'text-secondary' }}">Do {{ $case->formatLocal($case->next_action_at) }}</p>
                            @endif
                            <p class="mt-3 mb-0 text-secondary">Opiekun: {{ $case->assignee?->name ?: 'nieprzypisany' }}</p>
                            @if(filled($case->trainer_note))
                                <div class="alert alert-info mt-3 mb-0">
                                    <div class="fw-semibold">Notatka trenera</div>
                                    <div style="white-space: pre-wrap;">{{ $case->trainer_note }}</div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header fw-semibold">Kontakt szkoły</div>
                        <div class="card-body">
                            <form method="POST" action="{{ route('closed-training-cases.contact.update', $case) }}" class="mb-4">
                                @csrf
                                @method('PUT')
                                <div class="mb-3">
                                    <label for="contact_name" class="form-label">Osoba</label>
                                    <input type="text" name="contact_name" id="contact_name" value="{{ old('contact_name', $case->contact_name) }}" required maxlength="255" class="form-control @error('contact_name') is-invalid @enderror">
                                    @error('contact_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label for="contact_email" class="form-label">E-mail (główny)</label>
                                    <input type="email" name="contact_email" id="contact_email" value="{{ old('contact_email', $case->contact_email) }}" maxlength="255" class="form-control @error('contact_email') is-invalid @enderror">
                                    @error('contact_email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label for="contact_email_alt1" class="form-label">E-mail dodatkowy 1</label>
                                    <input type="email" name="contact_email_alt1" id="contact_email_alt1" value="{{ old('contact_email_alt1', $case->contact_email_alt1) }}" maxlength="255" class="form-control @error('contact_email_alt1') is-invalid @enderror" placeholder="np. dyrektor@szkola.edu.pl">
                                    <div class="form-text">Opcjonalnie — drugi adres (np. dyrektor).</div>
                                    @error('contact_email_alt1')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label for="contact_email_alt2" class="form-label">E-mail dodatkowy 2</label>
                                    <input type="email" name="contact_email_alt2" id="contact_email_alt2" value="{{ old('contact_email_alt2', $case->contact_email_alt2) }}" maxlength="255" class="form-control @error('contact_email_alt2') is-invalid @enderror" placeholder="np. sekretariat@szkola.edu.pl">
                                    <div class="form-text">Opcjonalnie — trzeci adres.</div>
                                    @error('contact_email_alt2')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label for="contact_phone" class="form-label">Telefon</label>
                                    <input type="text" name="contact_phone" id="contact_phone" value="{{ old('contact_phone', $case->contact_phone) }}" maxlength="50" class="form-control @error('contact_phone') is-invalid @enderror">
                                    @error('contact_phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label for="institution" class="form-label">Nazwa szkoły / placówki (opcjonalnie)</label>
                                    <input type="text" name="institution" id="institution" value="{{ old('institution', $case->institution) }}" maxlength="255" class="form-control @error('institution') is-invalid @enderror">
                                    @error('institution')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label for="pedagogical_council_size" class="form-label">Liczba osób w radzie pedagogicznej</label>
                                    <input type="number"
                                           name="pedagogical_council_size"
                                           id="pedagogical_council_size"
                                           value="{{ old('pedagogical_council_size', $case->pedagogical_council_size) }}"
                                           min="1"
                                           max="9999"
                                           step="1"
                                           inputmode="numeric"
                                           class="form-control @error('pedagogical_council_size') is-invalid @enderror"
                                           style="max-width: 10rem;"
                                           placeholder="np. 42">
                                    <div class="form-text">Opcjonalnie. Ile osób liczy rada pedagogiczna.</div>
                                    @error('pedagogical_council_size')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label for="institution_www" class="form-label">WWW</label>
                                    <input type="text" name="institution_www" id="institution_www" value="{{ old('institution_www', $case->institution_www) }}" maxlength="2048" placeholder="https://szkola.edu.pl" inputmode="url" autocomplete="url" class="form-control @error('institution_www') is-invalid @enderror">
                                    <div class="form-text">Adres strony szkoły / placówki.</div>
                                    @error('institution_www')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    @if($case->institution_www)
                                        <a href="{{ $case->institution_www }}" class="small" target="_blank" rel="noopener">Otwórz stronę</a>
                                    @endif
                                </div>
                                <div class="mb-3">
                                    <label for="institution_type" class="form-label">Rodzaj placówki</label>
                                    <select name="institution_type" id="institution_type" class="form-select @error('institution_type') is-invalid @enderror">
                                        <option value="">Wybierz rodzaj placówki…</option>
                                        @foreach(\App\Models\ClosedTrainingCase::institutionTypeOptions() as $value => $label)
                                            <option value="{{ $value }}" @selected(old('institution_type', $case->institution_type) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('institution_type')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3" id="institution_type_other_wrap" @if(old('institution_type', $case->institution_type) !== \App\Models\ClosedTrainingCase::INSTITUTION_OTHER) hidden @endif>
                                    <label for="institution_type_other" class="form-label">Jaki rodzaj placówki?</label>
                                    <input type="text" name="institution_type_other" id="institution_type_other" value="{{ old('institution_type_other', $case->institution_type_other) }}" maxlength="255" class="form-control @error('institution_type_other') is-invalid @enderror" placeholder="np. poradnia psychologiczno-pedagogiczna" @disabled(old('institution_type', $case->institution_type) !== \App\Models\ClosedTrainingCase::INSTITUTION_OTHER)>
                                    @error('institution_type_other')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label for="preferred_format" class="form-label">Forma</label>
                                    <select name="preferred_format" id="preferred_format" class="form-select @error('preferred_format') is-invalid @enderror">
                                        <option value="">Nie wybrano</option>
                                        @foreach(\App\Models\ClosedTrainingCase::formatOptions() as $value => $label)
                                            <option value="{{ $value }}" @selected(old('preferred_format', $case->preferred_format) === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('preferred_format')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label for="inquired_at" class="form-label">Data pierwszego zapytania <span class="text-danger">*</span></label>
                                    <input type="datetime-local"
                                           name="inquired_at"
                                           id="inquired_at"
                                           value="{{ old('inquired_at', $case->inquired_at?->timezone('Europe/Warsaw')->format('Y-m-d\TH:i')) }}"
                                           required
                                           class="form-control @error('inquired_at') is-invalid @enderror"
                                           style="max-width: 16rem;">
                                    <div class="form-text">Z formularza pnedu = moment wysłania. Przy wpisie ręcznym = data kontaktu.</div>
                                    @error('inquired_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label for="training_offer_id" class="form-label">Oferta</label>
                                    <select name="training_offer_id" id="training_offer_id" class="form-select @error('training_offer_id') is-invalid @enderror">
                                        <option value="">Brak powiązania z ofertą</option>
                                        @foreach($offers as $offer)
                                            <option value="{{ $offer->id }}" @selected((string) old('training_offer_id', $case->training_offer_id) === (string) $offer->id)>{{ $offer->title }}</option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Oferta z katalogu, której dotyczyło zapytanie. Temat szkolenia zostaje bez zmian.</div>
                                    @error('training_offer_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    @if($case->trainingOffer)
                                        <a href="{{ route('training-offers.show', $case->trainingOffer) }}" class="small">Otwórz ofertę w panelu</a>
                                    @elseif($case->offer_url)
                                        <a href="{{ $case->offer_url }}" class="small" target="_blank" rel="noopener">Strona oferty</a>
                                    @endif
                                </div>
                                <script>
                                    (function () {
                                        const select = document.getElementById('institution_type');
                                        const wrap = document.getElementById('institution_type_other_wrap');
                                        const input = document.getElementById('institution_type_other');
                                        if (!select || !wrap || !input) {
                                            return;
                                        }

                                        const sync = function () {
                                            const other = select.value === 'other';
                                            wrap.hidden = !other;
                                            input.required = other;
                                            input.disabled = !other;
                                        };

                                        select.addEventListener('change', function () {
                                            if (select.value !== 'other') {
                                                input.value = '';
                                            }
                                            sync();
                                        });
                                        sync();
                                    })();
                                </script>
                                <button type="submit" class="btn btn-primary">Zapisz dane zapytania</button>
                            </form>
                            <dl class="row mb-0">
                                <dt class="col-sm-4">Zgoda z formularza</dt>
                                <dd class="col-sm-8">{{ $case->consent_at ? $case->formatLocal($case->consent_at) : 'Brak (wpis ręczny albo inny kanał)' }}</dd>
                                <dt class="col-sm-4">Pierwsze zapytanie</dt>
                                <dd class="col-sm-8">{{ $case->inquired_at ? $case->formatLocal($case->inquired_at) : '—' }}</dd>
                            </dl>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header fw-semibold">{{ $case->originalSubmissionHeading() }}</div>
                        <div class="card-body">
                            @if($originalRows = $case->originalSubmissionRows())
                                @php
                                    $originalMessage = $originalRows['Wiadomość'] ?? null;
                                    $originalMetaRows = collect($originalRows)->except('Wiadomość');
                                @endphp
                                <dl class="row mb-0">
                                    @foreach($originalMetaRows as $label => $value)
                                        <dt class="col-sm-4">{{ $label }}</dt>
                                        <dd class="col-sm-8">{{ $value }}</dd>
                                    @endforeach
                                </dl>
                                @if($originalMessage !== null)
                                    <hr class="my-3">
                                    <div class="fw-semibold mb-1">Wiadomość</div>
                                    <div style="white-space: pre-wrap;">{{ $originalMessage }}</div>
                                @endif
                            @else
                                <p class="mb-0">Oryginał nie został zapisany.</p>
                            @endif
                        </div>
                    </div>

                    <div class="card mb-4 border-warning">
                        <div class="card-header fw-semibold bg-warning-subtle border-warning">Ustalenia (negocjacja)</div>
                        <div class="card-body bg-warning-subtle">
                            <p class="small text-secondary mb-3">
                                Cena = ryczałt za całe szkolenie zamknięte, PLN brutto.
                                Wynagrodzenie instruktora = osobna kwota PLN brutto.
                                @if($negotiationLocked)
                                    Po powiązaniu ze szkoleniem aktualny trener i termin pochodzą ze szkolenia; poniżej widać ustalenia sprzed powiązania (tylko do odczytu).
                                @endif
                            </p>

                            @if($negotiationLocked)
                                <div class="mb-3">
                                    <div class="small text-uppercase text-secondary">Aktualnie ze szkolenia</div>
                                    <p class="mb-1">
                                        Trener:
                                        <strong>{{ $case->course?->instructor?->full_title_name ?: '—' }}</strong>
                                    </p>
                                    <p class="mb-2">
                                        Termin:
                                        <strong>{{ $case->formatScheduleRange($case->course?->start_date, $case->course?->end_date, true) }}</strong>
                                    </p>
                                    @if($canEmailInstructor ?? false)
                                        <form method="POST" action="{{ route('closed-training-cases.email.prepare-instructor-details', $case) }}" class="mb-0">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="bi bi-envelope me-1" aria-hidden="true"></i>E-mail ze szczegółami dla prowadzącego
                                            </button>
                                            <div class="form-check mt-2">
                                                <input class="form-check-input" type="checkbox" name="include_school_contact" id="include_school_contact" value="1" checked>
                                                <label class="form-check-label" for="include_school_contact">Dodaj kontakt do szkoły</label>
                                            </div>
                                        </form>
                                        <p class="form-text mb-0 mt-2">Wstawi temat i treść do formularza po prawej. Wynagrodzenie jest w treści. Ceny dla szkoły nie ma. Kontakt do szkoły zależy od pola powyżej.</p>
                                    @else
                                        <p class="form-text mb-0">Brak e-maila prowadzącego. Przypisz instruktora ze skrzynką, żeby przygotować wiadomość ze szczegółami.</p>
                                    @endif
                                    @if($case->linkedCourseInstructorMismatch() || $case->linkedCourseScheduleMismatch())
                                        <div class="alert alert-warning py-2 small mt-2 mb-0">
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                                <div>
                                                    Ustalenia na sprawie różnią się od szkolenia — źródłem realizacji jest szkolenie.
                                                    Przycisk <strong>Synchronizuj</strong> nadpisze trenera i termin na sprawie danymi ze szkolenia.
                                                </div>
                                                <form method="POST" action="{{ route('closed-training-cases.course.sync-negotiation', $case) }}" class="m-0">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-warning">Synchronizuj</button>
                                                </form>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                                <hr>
                                <div class="small text-uppercase text-secondary mb-2">Ustalenia sprzed powiązania (historyczne)</div>
                            @endif

                            <form id="trainer-panel-send" method="POST" action="{{ route('closed-training-cases.trainer-panel.send', $case) }}" class="d-none">
                                @csrf
                            </form>
                            @if($case->show_in_trainer_panel)
                                <form id="trainer-panel-hide" method="POST" action="{{ route('closed-training-cases.trainer-panel.hide', $case) }}" class="d-none">
                                    @csrf
                                </form>
                            @endif

                            <form method="POST" action="{{ route('closed-training-cases.negotiation.update', $case) }}" id="negotiation-form">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="show_in_trainer_panel" id="show_in_trainer_panel_value" value="{{ $case->show_in_trainer_panel ? '1' : '0' }}">
                                <div class="mb-3">
                                    <label for="instructor_id" class="form-label">Instruktor</label>
                                    <select name="instructor_id" id="instructor_id" class="form-select @error('instructor_id') is-invalid @enderror" @disabled($negotiationLocked)>
                                        <option value="">— nie wybrano —</option>
                                        @foreach($instructors as $instructor)
                                            <option value="{{ $instructor->id }}"
                                                    data-phone="{{ $instructor->phone }}"
                                                    data-smsable="{{ $instructor->hasSmsablePhone() ? '1' : '0' }}"
                                                    @selected((string) old('instructor_id', $case->instructor_id) === (string) $instructor->id)>
                                                {{ $instructor->full_title_name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('instructor_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    <div class="form-text">Przypisanie nie oznacza potwierdzenia dostępności. Najpierw zapisz instruktora, a dopiero potem wyślij zapytanie do jego panelu.</div>
                                    @php
                                        $trainerShareOpen = $case->show_in_trainer_panel
                                            || $errors->has('trainer_panel_message')
                                            || $errors->has('show_in_trainer_panel');
                                    @endphp
                                    <div class="border rounded p-3 mt-3 bg-light">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" id="show_in_trainer_panel" @checked($trainerShareOpen)>
                                            <label class="form-check-label" for="show_in_trainer_panel">Pokaż w panelu trenera</label>
                                        </div>
                                        @error('show_in_trainer_panel')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                        @if($case->show_in_trainer_panel)
                                            <div class="mt-2">
                                                <button type="submit" form="trainer-panel-hide" class="btn btn-outline-danger btn-sm">Wyłącz w panelu trenera</button>
                                                <div class="form-text">Odznaczenie checkboxa i „Zapisz ustalenia” też wyłącza zapytanie. Termin zostaje na sprawie.</div>
                                            </div>
                                        @endif
                                        @php
                                            $selectedInstructor = $instructors->firstWhere('id', (int) old('instructor_id', $case->instructor_id));
                                            $selectedHasSmsPhone = $selectedInstructor?->hasSmsablePhone() ?? false;
                                            $selectedSmsPhoneLabel = $selectedInstructor?->phone
                                                ? trim((string) $selectedInstructor->phone)
                                                : 'brak numeru';
                                        @endphp
                                        <div id="trainer-share-fields" class="mt-3 {{ $trainerShareOpen ? '' : 'd-none' }}">
                                            <label for="trainer_panel_message" class="form-label">Wiadomość do trenera</label>
                                            <textarea form="trainer-panel-send" name="trainer_panel_message" id="trainer_panel_message" rows="4" maxlength="2000" class="form-control @error('trainer_panel_message') is-invalid @enderror">{{ old('trainer_panel_message', $case->trainer_panel_message) }}</textarea>
                                            @error('trainer_panel_message')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                            <div class="form-text">Trener zobaczy ją w panelu jako wiadomość od administratora. Zapytanie pojawi się u niego dopiero po wysłaniu.</div>
                                            <div class="d-flex flex-wrap align-items-center gap-3 mt-2">
                                                <button type="submit" form="trainer-panel-send" class="btn btn-primary btn-sm">Wyślij</button>
                                                <div class="small">
                                                    <span class="me-1">Wyślij powiadomienia</span>
                                                    <div class="form-check form-check-inline mb-0">
                                                        <input class="form-check-input" type="checkbox" form="trainer-panel-send" name="notify_panel" id="notify_panel" value="1" @checked(old('notify_panel', '1') === '1')>
                                                        <label class="form-check-label" for="notify_panel">Panel trenera</label>
                                                    </div>
                                                    <div class="form-check form-check-inline mb-0">
                                                        <input class="form-check-input" type="checkbox" form="trainer-panel-send" name="notify_email" id="notify_email" value="1" @checked(old('notify_email', '1') === '1')>
                                                        <label class="form-check-label" for="notify_email">E-mail</label>
                                                    </div>
                                                    <div class="form-check form-check-inline mb-0">
                                                        <input class="form-check-input" type="checkbox" form="trainer-panel-send" name="notify_sms" id="notify_sms" value="1" @checked(old('notify_sms') === '1') @disabled(! $selectedHasSmsPhone)>
                                                        <label class="form-check-label" for="notify_sms" id="notify_sms_label">SMS ({{ $selectedSmsPhoneLabel }})</label>
                                                    </div>
                                                    @error('notify_sms')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <script>
                                        (function () {
                                            const showToggle = document.getElementById('show_in_trainer_panel');
                                            const shareFields = document.getElementById('trainer-share-fields');
                                            const value = document.getElementById('show_in_trainer_panel_value');
                                            const instructorSelect = document.getElementById('instructor_id');
                                            const notifySms = document.getElementById('notify_sms');
                                            const notifySmsLabel = document.getElementById('notify_sms_label');

                                            showToggle?.addEventListener('change', function () {
                                                shareFields?.classList.toggle('d-none', !this.checked);
                                                if (value) {
                                                    value.value = this.checked ? '1' : '0';
                                                }
                                            });

                                            function syncSmsOption() {
                                                if (!instructorSelect || !notifySms || !notifySmsLabel) {
                                                    return;
                                                }
                                                const option = instructorSelect.options[instructorSelect.selectedIndex];
                                                const phone = (option?.getAttribute('data-phone') || '').trim();
                                                const smsable = option?.getAttribute('data-smsable') === '1';
                                                notifySms.disabled = !smsable;
                                                if (!smsable) {
                                                    notifySms.checked = false;
                                                }
                                                notifySmsLabel.textContent = 'SMS (' + (phone !== '' ? phone : 'brak numeru') + ')';
                                            }

                                            instructorSelect?.addEventListener('change', syncSmsOption);
                                            syncSmsOption();
                                        })();
                                    </script>
                                    @if($negotiationLocked)
                                        <input type="hidden" name="instructor_id" value="{{ $case->instructor_id }}">
                                    @endif
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="client_price" class="form-label">Cena dla szkoły (brutto)</label>
                                        <input type="number" step="0.01" min="0" name="client_price" id="client_price"
                                               value="{{ old('client_price', $case->client_price) }}"
                                               class="form-control @error('client_price') is-invalid @enderror"
                                               placeholder="np. 2500.00">
                                        @error('client_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <div class="form-check mt-2">
                                            <input type="checkbox" class="form-check-input" name="client_price_confirmed" id="client_price_confirmed" value="1"
                                                   @checked(old('client_price_confirmed', $case->client_price_confirmed_at ? '1' : '') == '1')>
                                            <label class="form-check-label" for="client_price_confirmed">Potwierdzone ze szkołą</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="instructor_fee" class="form-label">Wynagrodzenie instruktora</label>
                                        <div class="input-group">
                                            <input type="number" step="0.01" min="0" name="instructor_fee" id="instructor_fee"
                                                   value="{{ old('instructor_fee', $case->instructor_fee) }}"
                                                   class="form-control @error('instructor_fee') is-invalid @enderror"
                                                   placeholder="np. 1200.00">
                                            <select name="instructor_fee_basis" id="instructor_fee_basis"
                                                    class="form-select @error('instructor_fee_basis') is-invalid @enderror"
                                                    style="max-width: 7.5rem;"
                                                    aria-label="Brutto lub netto">
                                                @foreach(\App\Models\ClosedTrainingCase::instructorFeeBasisOptions() as $value => $label)
                                                    <option value="{{ $value }}" @selected(old('instructor_fee_basis', $case->instructor_fee_basis ?: 'gross') === $value)>{{ $label }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        @error('instructor_fee')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                        @error('instructor_fee_basis')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                        <div class="form-check mt-2">
                                            <input type="checkbox" class="form-check-input" name="instructor_fee_confirmed" id="instructor_fee_confirmed" value="1"
                                                   @checked(old('instructor_fee_confirmed', $case->instructor_fee_confirmed_at ? '1' : '') == '1')>
                                            <label class="form-check-label" for="instructor_fee_confirmed">Potwierdzone z instruktorem</label>
                                        </div>
                                        <div class="form-text">Zmiana trenera, kwoty lub brutto/netto cofa potwierdzenie, jeśli nie zaznaczysz go ponownie.</div>
                                    </div>
                                </div>

                                <div class="form-check mb-2">
                                    <input type="checkbox" class="form-check-input" name="schedule_time_known" id="schedule_time_known" value="1"
                                           @checked(old('schedule_time_known', $case->schedule_time_known ? '1' : '') == '1')
                                           @disabled($negotiationLocked)
                                           onchange="document.getElementById('negotiation-start').type = this.checked ? 'datetime-local' : 'date'; document.getElementById('negotiation-end').type = this.checked ? 'datetime-local' : 'date';">
                                    <label class="form-check-label" for="schedule_time_known">Godzina jest już znana</label>
                                </div>
                                @if($negotiationLocked)
                                    <input type="hidden" name="schedule_time_known" value="{{ $case->schedule_time_known ? '1' : '0' }}">
                                @endif

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="negotiation-start" class="form-label">Początek szkolenia</label>
                                        <input
                                            type="{{ old('schedule_time_known', $case->schedule_time_known ? '1' : '') == '1' ? 'datetime-local' : 'date' }}"
                                            name="start_date"
                                            id="negotiation-start"
                                            value="{{ old('start_date', $case->datetimeLocalValue($case->start_date, (bool) old('schedule_time_known', $case->schedule_time_known))) }}"
                                            class="form-control @error('start_date') is-invalid @enderror"
                                            @disabled($negotiationLocked)>
                                        @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        @if($case->trainer_schedule_is_test && $case->start_date)
                                            <div class="fw-semibold mt-1" style="color: #dc3545;">DATA TESTOWA</div>
                                        @endif
                                        @if($negotiationLocked)
                                            <input type="hidden" name="start_date" value="{{ $case->datetimeLocalValue($case->start_date, (bool) $case->schedule_time_known) }}">
                                        @endif
                                    </div>
                                    <div class="col-md-6">
                                        <label for="negotiation-end" class="form-label">Koniec szkolenia</label>
                                        <input
                                            type="{{ old('schedule_time_known', $case->schedule_time_known ? '1' : '') == '1' ? 'datetime-local' : 'date' }}"
                                            name="end_date"
                                            id="negotiation-end"
                                            value="{{ old('end_date', $case->datetimeLocalValue($case->end_date, (bool) old('schedule_time_known', $case->schedule_time_known))) }}"
                                            class="form-control @error('end_date') is-invalid @enderror"
                                            @disabled($negotiationLocked)>
                                        @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        @if($negotiationLocked)
                                            <input type="hidden" name="end_date" value="{{ $case->datetimeLocalValue($case->end_date, (bool) $case->schedule_time_known) }}">
                                        @endif
                                    </div>
                                </div>
                                @if(filled($case->trainer_note))
                                    <div class="mb-3">
                                        <div class="fw-semibold">Notatka trenera</div>
                                        <div class="border rounded p-2 bg-white" style="white-space: pre-wrap;">{{ $case->trainer_note }}</div>
                                    </div>
                                @endif
                                <div class="form-text mb-3">Można zapisać sam początek. Koniec wymaga początku. Wpisanie terminu nie tworzy szkolenia.</div>
                                @if($case->trainer_declined_at)
                                    <div class="alert alert-warning">
                                        <div class="fw-semibold">Trener rezygnuje z prowadzenia</div>
                                        <div class="small text-muted mb-1">{{ $case->trainer_declined_at->timezone('Europe/Warsaw')->format('d.m.Y H:i') }}</div>
                                        <div style="white-space: pre-wrap;">{{ $case->trainer_decline_reason }}</div>
                                    </div>
                                @endif
                            </form>

                            @unless($case->isLinkedToCourse())
                                @if($case->hasAnyContactEmail())
                                    @php
                                        $proposalShareOn = (string) old(
                                            'share_contacts',
                                            is_array($emailDraft ?? null) && ! empty($emailDraft['share_contacts']) ? '1' : ''
                                        ) === '1';
                                        $proposalIncludeCaseMessage = (string) old(
                                            'include_case_message',
                                            is_array($emailDraft ?? null) && ! empty($emailDraft['include_case_message']) ? '1' : ''
                                        ) === '1';
                                    @endphp
                                    <form method="POST" action="{{ route('closed-training-cases.email.prepare-school-proposal', $case) }}" class="mb-2">
                                        @csrf
                                        <input type="hidden" name="share_contacts" value="{{ $proposalShareOn ? '1' : '0' }}" data-share-sync>
                                        <input type="hidden" name="include_case_message" value="{{ $proposalIncludeCaseMessage ? '1' : '0' }}" data-include-case-message-sync>
                                        <button type="submit" class="btn btn-success">
                                            <i class="bi bi-envelope me-1" aria-hidden="true"></i>Przygotuj propozycję dla szkoły
                                        </button>
                                    </form>
                                @endif
                            @endunless

                            <button type="submit" form="negotiation-form" class="btn btn-primary">Zapisz ustalenia</button>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header fw-semibold">Szkolenie (realizacja)</div>
                        <div class="card-body">
                            @if($case->course)
                                <p class="mb-1">
                                    <a href="{{ route('courses.show', $case->course) }}" class="font-monospace fw-semibold text-decoration-none">
                                        [Szkolenie id: {{ $case->course->id }}]
                                    </a>
                                    <span class="fw-semibold">{{ $case->course->title }}</span>
                                </p>
                                @if($case->course->start_date)
                                    <p class="text-secondary small mb-1">
                                        {{ $case->formatLocal($case->course->start_date) }}
                                        @if($case->course->end_date)
                                            – {{ $case->formatLocal($case->course->end_date) }}
                                        @endif
                                    </p>
                                @endif
                                @if($case->course->instructor)
                                    <p class="text-secondary small mb-3">Trener: {{ $case->course->instructor->full_title_name }}</p>
                                @endif
                                @if($case->linkedCourseOfferMismatch())
                                    <div class="alert alert-warning py-2 small">
                                        Oferta na sprawie i na szkoleniu różni się — zakres mógł zmienić się w negocjacjach. Pola nie są synchronizowane automatycznie.
                                    </div>
                                @endif
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="{{ route('courses.show', $case->course) }}" class="btn btn-outline-primary btn-sm">Otwórz szkolenie</a>
                                    <a href="{{ route('courses.edit', $case->course) }}" class="btn btn-outline-secondary btn-sm">Edytuj termin / trenera</a>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#closedTrainingCaseReplaceCourseModal">
                                        Zmień powiązanie
                                    </button>
                                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#closedTrainingCaseUnbindCourseModal">
                                        Odłącz
                                    </button>
                                </div>
                                @if($canPrepareScheduledEmail ?? false)
                                    <div class="d-flex flex-wrap gap-2 mt-3">
                                        <form method="POST" action="{{ route('closed-training-cases.email.prepare-scheduled', $case) }}" class="mb-0">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="bi bi-envelope me-1" aria-hidden="true"></i>Przygotuj e-mail z terminem
                                            </button>
                                        </form>
                                        @if($canPrepareOnsiteFollowUpEmail ?? false)
                                            <form method="POST" action="{{ route('closed-training-cases.email.prepare-onsite-follow-up', $case) }}" class="mb-0">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm">
                                                    <i class="bi bi-envelope me-1" aria-hidden="true"></i>E-mail po szkoleniu stacjonarnym
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                    <p class="form-text mb-0 mt-2">Wstawi temat i treść do formularza po prawej. Po wysłaniu e-maila z terminem do szkoły sprawa pozostaje w statusie W toku.</p>
                                    @if($canPrepareOnsiteFollowUpEmail ?? false)
                                        <p class="form-text mb-0">E-mail po szkoleniu stacjonarnym potwierdza przeprowadzenie, prosi o przekazanie ankiety nauczycielom (gdy jest na szkoleniu) i o listę uczestników do zaświadczeń. Status sprawy bez zmian.</p>
                                    @endif
                                @elseif($case->course && ($case->course->type ?? '') === 'online')
                                    <p class="form-text text-warning mb-0 mt-3">Aby przygotować e-mail z linkiem, uzupełnij link ClickMeeting (meeting_link) albo włącz gościnny live na pnedu.pl.</p>
                                @endif
                                @if($canPrepareThankYouEmail ?? false)
                                    <form method="POST" action="{{ route('closed-training-cases.email.prepare-thank-you', $case) }}" class="mt-3">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-sm">
                                            <i class="bi bi-envelope me-1" aria-hidden="true"></i>Przygotuj e-mail z podziękowaniem
                                        </button>
                                    </form>
                                    <p class="form-text mb-0 mt-2">Wstawi podziękowanie, listę uczestników oraz link do pobrania zaświadczeń tylko tego szkolenia. Link można otworzyć od razu. Nad tematem ustawisz, ile dni ma działać od wysłania (domyślnie 7). Każde kolejne przygotowanie wyłącza poprzedni link.</p>
                                @elseif($case->course && strtolower((string) ($case->course->type ?? '')) === 'online' && ! $case->course->hasEnded())
                                    <p class="form-text mb-0 mt-3">E-mail z podziękowaniem i listą uczestników będzie dostępny po zakończeniu szkolenia online.</p>
                                @endif
                                @if($case->hasSchoolCertificateToken())
                                    @if($case->schoolCertificateLinkIsActive())
                                        <p class="form-text mb-2 mt-3">Link dla szkoły jest ważny do {{ $case->formatLocal($case->school_certificate_token_expires_at, 'd.m.Y') }} r. Kolejny e-mail z podziękowaniem wyłączy go.</p>
                                    @else
                                        <p class="form-text mb-2 mt-3">Link już działa. Termin ważności zostanie policzony od wysłania wiadomości do szkoły.</p>
                                    @endif
                                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#closedTrainingCaseRevokeCertificatesModal">
                                        Unieważnij link do zaświadczeń
                                    </button>
                                @endif
                                @if($case->status !== \App\Models\ClosedTrainingCase::STATUS_CLOSED)
                                    <p class="form-text mb-0 mt-3">Zwykły e-mail nie zmienia statusu. E-mail z terminem (do szkoły) pozostawia sprawę w toku.</p>
                                @endif
                            @else
                                <p class="text-secondary mb-3">Brak powiązanego szkolenia. Po uzgodnieniu terminu utwórz rekord albo powiąż istniejący.</p>
                                <div class="d-flex flex-wrap gap-2 mb-3">
                                    <a href="{{ route('closed-training-cases.create-course', $case) }}" class="btn btn-primary btn-sm">Utwórz szkolenie ze sprawy</a>
                                </div>
                                @if(session('course_bind_mismatch'))
                                    <div class="alert alert-warning">
                                        <p class="mb-2 fw-semibold">Szkolenie różni się od ustaleń na sprawie:</p>
                                        <ul class="mb-3">
                                            @foreach(session('course_bind_mismatch') as $line)
                                                <li>{{ $line }}</li>
                                            @endforeach
                                        </ul>
                                        <p class="small mb-3">Po powiązaniu źródłem realizacji będzie szkolenie. Ustalenia na sprawie zostaną historyczne.</p>
                                        <form method="POST" action="{{ route('closed-training-cases.course.bind', $case) }}">
                                            @csrf
                                            <input type="hidden" name="course_id" value="{{ session('course_bind_id', old('course_id')) }}">
                                            <input type="hidden" name="confirm_mismatch" value="1">
                                            <button type="submit" class="btn btn-warning">Potwierdź powiązanie mimo różnic</button>
                                        </form>
                                    </div>
                                @endif
                                <form method="POST" action="{{ route('closed-training-cases.course.bind', $case) }}" class="row g-2 align-items-end">
                                    @csrf
                                    <div class="col-sm-8">
                                        <label for="course_id" class="form-label">Powiąż istniejące (ID szkolenia)</label>
                                        <input type="number" name="course_id" id="course_id" min="1" value="{{ old('course_id', session('course_bind_id')) }}" class="form-control @error('course_id') is-invalid @enderror" placeholder="np. 578" required>
                                        @error('course_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-sm-4">
                                        <button type="submit" class="btn btn-outline-primary w-100">Powiąż</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header fw-semibold">Historia</div>
                        <style>
                            .trainer-history-test {
                                background: #fff4e5 !important;
                                border-color: #f59e0b !important;
                                box-shadow: inset 4px 0 0 #ea580c;
                            }
                        </style>
                        <ul class="list-group border-0 p-1 mb-0" style="display: flex; flex-direction: column; gap: 2px;">
                            @foreach($case->events->sortByDesc('happened_at') as $event)
                                <li class="list-group-item rounded border {{ $event->historyItemClass() }}">
                                    <div class="d-flex justify-content-between gap-3 align-items-start">
                                        <div class="d-flex gap-2 align-items-start min-w-0">
                                            <i class="bi {{ $event->historyIconClass() }} flex-shrink-0 mt-1"
                                               title="{{ $event->historyIconTitle() }}"
                                               aria-hidden="true"></i>
                                            <div class="min-w-0">
                                            <strong>{{ $event->typeLabel() }}</strong>
                                            @if($event->isTrainerTrial())
                                                <span class="badge text-bg-warning ms-1">Test</span>
                                            @endif
                                            @if($event->noteContextLabel())
                                                <span class="text-secondary"> · {{ $event->noteContextLabel() }}</span>
                                            @endif
                                            <div class="text-secondary small">{{ $case->formatLocal($event->happened_at) }} · {{ $event->user?->name ?: 'pnedu.pl' }}</div>
                                            </div>
                                        </div>
                                        <script type="application/json" id="closed-training-case-event-body-{{ $event->id }}">@json($event->body ?? '')</script>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button"
                                                class="btn btn-outline-secondary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#closedTrainingCaseEventEditModal"
                                                data-event-update-url="{{ route('closed-training-cases.events.update', [$case, $event]) }}"
                                                data-event-label="{{ $event->typeLabel() }}"
                                                data-event-body-id="closed-training-case-event-body-{{ $event->id }}"
                                                data-event-is-email="{{ $event->event_type === \App\Models\ClosedTrainingCaseEvent::TYPE_EMAIL_SENT ? '1' : '0' }}"
                                                data-event-is-note="{{ $event->event_type === \App\Models\ClosedTrainingCaseEvent::TYPE_NOTE ? '1' : '0' }}"
                                                data-note-channel="{{ $event->note_channel ?? '' }}"
                                                data-note-channel-other="{{ $event->note_channel_other ?? '' }}"
                                                data-note-party="{{ $event->note_party ?? '' }}">
                                                Edytuj
                                            </button>
                                            <button type="button"
                                                class="btn btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#closedTrainingCaseEventDeleteModal"
                                                data-event-delete-url="{{ route('closed-training-cases.events.destroy', [$case, $event]) }}"
                                                data-event-label="{{ $event->typeLabel() }} · {{ $case->formatLocal($event->happened_at) }}">
                                                Usuń
                                            </button>
                                        </div>
                                    </div>
                                    @if($event->event_type === \App\Models\ClosedTrainingCaseEvent::TYPE_EMAIL_SENT)
                                        <p class="mb-0 mt-2" style="white-space: pre-wrap;">{{ $event->schoolEmailMeta() }}</p>
                                        @if($event->schoolEmailHtml())
                                            <div class="border rounded p-2 mt-2 bg-white small">{!! $event->schoolEmailHtml() !!}</div>
                                        @endif
                                    @elseif($event->body)
                                        <p class="mb-0 mt-2" style="white-space: pre-wrap;">{{ $event->body }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <div class="col-lg-5">
                    <form method="POST"
                          action="{{ route('closed-training-cases.update', $case) }}"
                          id="closed-training-handling-form"
                          class="card mb-4 shadow-sm position-sticky"
                          style="top: 1rem; z-index: 1020; max-height: calc(100vh - 2rem); overflow-y: auto;"
                          data-handling-sticky="1">
                        @csrf
                        @method('PUT')
                        <div class="card-header fw-semibold d-flex align-items-center justify-content-between gap-2">
                            <span>Obsługa</span>
                            <button type="button"
                                    id="closed-training-handling-pin"
                                    class="btn btn-sm btn-outline-secondary"
                                    title="Przypnij — zostaje na swoim miejscu"
                                    aria-pressed="false"
                                    aria-label="Przypnij formularz obsługi">
                                <i class="bi bi-pin-angle" aria-hidden="true"></i>
                                <span data-handling-pin-label>Przypnij</span>
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="status" class="form-label">Status</label>
                                <select name="status" id="status" class="form-select @error('status') is-invalid @enderror">
                                    @foreach(\App\Models\ClosedTrainingCase::statusOptions() as $value => $label)
                                        <option value="{{ $value }}" @selected(old('status', $case->status) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Status nie opisuje kroku negocjacji. Szczegół wpisz w następnym działaniu.</div>
                            </div>
                            <div class="mb-3 {{ old('status', $case->status) === \App\Models\ClosedTrainingCase::STATUS_CLOSED ? '' : 'd-none' }}" id="closed_outcome_wrap">
                                <label for="closed_outcome" class="form-label">Wynik zakończenia</label>
                                <select name="closed_outcome" id="closed_outcome" class="form-select @error('closed_outcome') is-invalid @enderror">
                                    <option value="">Wybierz wynik</option>
                                    @foreach(\App\Models\ClosedTrainingCase::closedOutcomeOptions() as $value => $label)
                                        <option value="{{ $value }}" @selected(old('closed_outcome', $case->closed_outcome) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('closed_outcome')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Wymagane tylko wtedy, gdy status sprawy to Zakończona.</div>
                            </div>
                            <div class="mb-3">
                                <label for="assignee_user_id" class="form-label">Opiekun</label>
                                <select name="assignee_user_id" id="assignee_user_id" class="form-select">
                                    <option value="">Nieprzypisany</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}" @selected((string) old('assignee_user_id', $case->assignee_user_id) === (string) $user->id)>{{ $user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="waiting_on" class="form-label">
                                    Czyj ruch
                                    <span class="text-secondary fw-normal">· obecnie: {{ $case->waitingOnLabel() }}</span>
                                </label>
                                <select name="waiting_on" id="waiting_on" class="form-select @error('waiting_on') is-invalid @enderror">
                                    <option value="" @selected(old('waiting_on', '') === null || old('waiting_on', '') === '')>— bez zmiany —</option>
                                    @foreach(\App\Models\ClosedTrainingCase::waitingOnOptions() as $value => $label)
                                        <option value="{{ $value }}" @selected((string) old('waiting_on', '') === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('waiting_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">„Bez zmiany” zostawia dotychczasowy ruch na liście i w historii. „Brak” zapisuje się jawnie (np. po zamknięciu sprawy).</div>
                            </div>
                            @php
                                $instructorOptionLabel = $case->listInstructorName();
                                $instructorOptionLabel = $instructorOptionLabel === '—'
                                    ? 'Trener (brak na sprawie)'
                                    : 'Trener: '.$instructorOptionLabel;
                                $clientOptionLabel = filled($case->contact_name)
                                    ? 'Zamawiający: '.$case->contact_name
                                    : 'Zamawiający (brak osoby)';
                                $noteChannelIsOther = old('note_channel') === \App\Models\ClosedTrainingCaseEvent::NOTE_CHANNEL_OTHER;
                            @endphp
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label for="note_channel" class="form-label">Forma kontaktu</label>
                                    <select name="note_channel" id="note_channel" class="form-select @error('note_channel') is-invalid @enderror">
                                        <option value="">Bez oznaczenia</option>
                                        @foreach(\App\Models\ClosedTrainingCaseEvent::noteChannelOptions() as $value => $label)
                                            <option value="{{ $value }}" @selected(old('note_channel') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('note_channel')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-6">
                                    <label for="note_party" class="form-label">Z kim</label>
                                    <select name="note_party" id="note_party" class="form-select @error('note_party') is-invalid @enderror">
                                        <option value="">Bez oznaczenia</option>
                                        <option value="instructor" @selected(old('note_party') === 'instructor')>{{ $instructorOptionLabel }}</option>
                                        <option value="client" @selected(old('note_party') === 'client')>{{ $clientOptionLabel }}</option>
                                    </select>
                                    @error('note_party')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="mb-2 {{ $noteChannelIsOther ? '' : 'd-none' }}" id="note-channel-other-wrap">
                                <label for="note_channel_other" class="form-label">Doprecyzowanie formy</label>
                                <input type="text"
                                       name="note_channel_other"
                                       id="note_channel_other"
                                       value="{{ old('note_channel_other') }}"
                                       maxlength="100"
                                       class="form-control @error('note_channel_other') is-invalid @enderror"
                                       placeholder="np. spotkanie">
                                @error('note_channel_other')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="form-text mb-3">Puste pola to wewnętrzna notatka. Wypełniona forma albo osoba oznacza kontakt.</div>
                            <div class="mb-3">
                                <label for="handling_note" class="form-label">Notatka</label>
                                <textarea name="handling_note" id="handling_note" rows="4" class="form-control @error('handling_note') is-invalid @enderror" placeholder="Wewnętrzna notatka albo ustalenie z kontaktu.">{{ old('handling_note') }}</textarea>
                                @error('handling_note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="next_action" class="form-label">Następne działanie</label>
                                <textarea name="next_action" id="next_action" rows="3" class="form-control @error('next_action') is-invalid @enderror">{{ old('next_action', $case->next_action) }}</textarea>
                                @error('next_action')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="mb-3">
                                <label for="next_action_at" class="form-label">Termin następnego działania</label>
                                <div class="input-group">
                                    <input type="datetime-local" name="next_action_at" id="next_action_at" value="{{ old('next_action_at', $case->next_action_at?->format('Y-m-d\TH:i')) }}" class="form-control @error('next_action_at') is-invalid @enderror">
                                    <button type="button" class="btn btn-outline-secondary" id="next_action_at_clear" title="Wyczyść termin następnego działania">BRAK</button>
                                </div>
                                @error('next_action_at')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                <div class="form-text">„BRAK” czyści termin (np. po zamknięciu sprawy). Zapisz obsługę, żeby utrwalić.</div>
                            </div>
                            <button type="submit" class="btn btn-primary">Zapisz obsługę</button>
                        </div>
                    </form>
                </div>

                <div class="col-12">
                    @php
                        $emailDraft = $emailDraft ?? null;
                        $canEmailInstructor = $canEmailInstructor ?? false;
                        $instructorEmail = $instructorEmail ?? null;
                        $coordinationInstructor = $coordinationInstructor ?? null;
                        $emailIntent = old('email_intent', is_array($emailDraft) ? ($emailDraft['intent'] ?? 'general') : 'general');
                        $emailSubjectDefault = old('email_subject', is_array($emailDraft) ? ($emailDraft['subject'] ?? $case->defaultSchoolEmailSubject()) : $case->defaultSchoolEmailSubject());
                        $emailBodyDefault = old(
                            'email_body',
                            is_array($emailDraft)
                                ? ($emailDraft['body'] ?? \App\Models\ClosedTrainingCase::defaultSchoolEmailBodyHtml())
                                : \App\Models\ClosedTrainingCase::defaultSchoolEmailBodyHtml()
                        );
                        $contactChoices = $case->contactEmailChoices();
                        $oldRecipients = old('email_recipients');
                        if (! is_array($oldRecipients)) {
                            $oldRecipients = array_values($contactChoices);
                        }
                        $oldSendMode = old(
                            'send_mode',
                            is_array($emailDraft) ? ($emailDraft['send_mode'] ?? 'school') : 'school'
                        );
                        $oldTestRecipient = old('test_recipient', \App\Models\ClosedTrainingCase::TEST_EMAIL_RECIPIENTS[0]);
                        $oldShareContacts = (string) old(
                            'share_contacts',
                            is_array($emailDraft) && ! empty($emailDraft['share_contacts']) ? '1' : ''
                        ) === '1';
                        $oldIncludeCaseMessage = (string) old(
                            'include_case_message',
                            is_array($emailDraft) && ! empty($emailDraft['include_case_message']) ? '1' : ''
                        ) === '1';
                        $oldNotifyInstructor = (string) old('notify_instructor', '') === '1';
                        $canShowEmailForm = $case->hasAnyContactEmail() || $canEmailInstructor;
                    @endphp
                    <div class="card mb-4" id="closed-training-case-email">
                        <div class="card-header fw-semibold">Wyślij e-mail</div>
                        <div class="card-body">
                            @if($canShowEmailForm)
                                @unless($case->isLinkedToCourse())
                                    <div class="d-flex flex-wrap gap-2 mb-3">
                                        @if($case->hasAnyContactEmail())
                                            <form method="POST" action="{{ route('closed-training-cases.email.prepare-school-proposal', $case) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="share_contacts" value="{{ $oldShareContacts ? '1' : '0' }}" data-share-sync>
                                                <input type="hidden" name="include_case_message" value="{{ $oldIncludeCaseMessage ? '1' : '0' }}" data-include-case-message-sync>
                                                <button type="submit" class="btn btn-outline-secondary btn-sm">Przygotuj propozycję dla szkoły</button>
                                            </form>
                                        @endif
                                        @if($canEmailInstructor)
                                            <form method="POST" action="{{ route('closed-training-cases.email.prepare-instructor', $case) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="share_contacts" value="{{ $oldShareContacts ? '1' : '0' }}" data-share-sync>
                                                <button type="submit" class="btn btn-outline-secondary btn-sm">Przygotuj mail do prowadzącego</button>
                                            </form>
                                        @endif
                                    </div>
                                @endunless

                                <form method="POST" action="{{ route('closed-training-cases.email.send', $case) }}" id="closed-training-case-email-form">
                                    @csrf
                                    <input type="hidden" name="email_intent" id="email_intent" value="{{ $emailIntent }}">

                                    <div class="mb-3" id="school-recipients-wrap">
                                        <label class="form-label d-block">Odbiorcy szkoły</label>
                                        @forelse($contactChoices as $key => $email)
                                            <div class="form-check">
                                                <input class="form-check-input"
                                                       type="checkbox"
                                                       name="email_recipients[]"
                                                       id="email_recipient_{{ $key }}"
                                                       value="{{ $email }}"
                                                       @checked(in_array($email, $oldRecipients, true))>
                                                <label class="form-check-label" for="email_recipient_{{ $key }}">
                                                    {{ $email }}
                                                    @if($key === 'primary')
                                                        <span class="text-secondary">(główny)</span>
                                                    @elseif($key === 'alt1')
                                                        <span class="text-secondary">(dodatkowy 1)</span>
                                                    @else
                                                        <span class="text-secondary">(dodatkowy 2)</span>
                                                    @endif
                                                </label>
                                            </div>
                                        @empty
                                            <p class="small text-secondary mb-0">Brak e-maili szkoły — możesz wysłać tylko do prowadzącego.</p>
                                        @endforelse
                                        @error('email_recipients')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                    </div>

                                    @if($canEmailInstructor)
                                        <div class="mb-3" id="instructor-recipient-info">
                                            <label class="form-label d-block">Prowadzący</label>
                                            <p class="mb-1">
                                                {{ $coordinationInstructor?->full_title_name }}
                                                &lt;{{ $instructorEmail }}&gt;
                                            </p>
                                            @unless($case->isLinkedToCourse())
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="notify_instructor" id="notify_instructor" value="1" @checked($oldNotifyInstructor)>
                                                    <label class="form-check-label" for="notify_instructor">
                                                        Przy wysyłce do szkoły — wyślij też bezpieczny brief do prowadzącego (bez ceny)
                                                    </label>
                                                </div>
                                                <div class="form-text">Po zaznaczeniu brief pojawi się obok treści. Można go poprawić przed wysyłką.</div>
                                                @error('notify_instructor')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                            @endunless
                                        </div>
                                    @endif

                                    <div class="form-check mb-3" id="email-waiting-on-wrap">
                                        <input class="form-check-input" type="checkbox" name="update_waiting_on" id="update_waiting_on" value="1" checked>
                                        <input type="hidden" name="suggested_waiting_on" id="suggested_waiting_on" value="{{ \App\Models\ClosedTrainingCase::WAITING_ON_SCHOOL }}">
                                        <label class="form-check-label" for="update_waiting_on" id="update_waiting_on_label">
                                            Po wysyłce ustaw „czyj ruch” na Szkoła
                                        </label>
                                    </div>

                                    @unless($case->isLinkedToCourse())
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" name="share_contacts" id="share_contacts" value="1" @checked($oldShareContacts)>
                                            <label class="form-check-label" for="share_contacts">
                                                Połącz kontakty (opcjonalnie): w briefie dla trenera dane szkoły; w propozycji dla szkoły — telefon prowadzącego
                                            </label>
                                            <div class="form-text">Ułatwia ustalenie terminu, ale strony mogą dogadać się poza PNE. Ceny i tak nie wysyłamy trenerowi.</div>
                                        </div>
                                        @if($case->hasAnyContactEmail())
                                            <div class="form-check mb-3">
                                                <input class="form-check-input" type="checkbox" name="include_case_message" id="include_case_message" value="1" @checked($oldIncludeCaseMessage)>
                                                <label class="form-check-label" for="include_case_message">
                                                    Dołącz opis sprawy do propozycji dla szkoły
                                                </label>
                                                <div class="form-text">Domyślnie wyłączone. Zaznacz przed przygotowaniem propozycji, żeby wstawić treść z pola „Opis sprawy”.</div>
                                            </div>
                                        @endif
                                    @endunless

                                    @if($emailIntent === 'thank_you')
                                        <div class="mb-3">
                                            <label for="certificate_link_days" class="form-label">Ważność linku do zaświadczeń (dni od wysłania)</label>
                                            <input type="number" name="certificate_link_days" id="certificate_link_days" value="{{ old('certificate_link_days', \App\Models\ClosedTrainingCase::SCHOOL_CERTIFICATE_LINK_DEFAULT_DAYS) }}" min="1" max="{{ \App\Models\ClosedTrainingCase::SCHOOL_CERTIFICATE_LINK_MAX_DAYS }}" required class="form-control @error('certificate_link_days') is-invalid @enderror" style="max-width: 8rem;">
                                            @error('certificate_link_days')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            <div class="form-text">Domyślnie 7 dni. Odliczanie startuje w chwili wysłania do szkoły. Każdy kolejny taki e-mail wyłącza poprzedni link. Zdanie przy linku w treści podąża za tą liczbą.</div>
                                        </div>
                                    @endif

                                    <div class="mb-3">
                                        <label for="email_subject" class="form-label">Temat</label>
                                        <input type="text" name="email_subject" id="email_subject" value="{{ $emailSubjectDefault }}" maxlength="255" required class="form-control @error('email_subject') is-invalid @enderror">
                                        @error('email_subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        <div class="form-text">Identyfikator {{ $case->referenceCode() }} zostanie dopisany, jeśli go usuniesz.</div>
                                    </div>
                                    @if($emailIntent === 'scheduled_notice' && $case->course)
                                        @php
                                            $scheduledEmailBuilder = app(\App\Services\ClosedTrainingCaseScheduledEmailBuilder::class);
                                            $hasPriceVariant = $scheduledEmailBuilder->hasActivePriceVariant($case->course);
                                            $orderFormNoticeHtml = $scheduledEmailBuilder->orderFormNoticeHtml($case->course);
                                            $orderFormAlreadyInBody = str_contains((string) $emailBodyDefault, 'W celu oficjalnego potwierdzenia terminu proszę wypełnić formularz zamówienia:');
                                        @endphp
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" id="include_order_form_link" value="1" @checked($orderFormAlreadyInBody)>
                                            <label class="form-check-label {{ $hasPriceVariant ? 'text-success' : 'text-danger' }} fw-semibold" for="include_order_form_link">
                                                Dodaj link do formularza zamówienia
                                                @unless($hasPriceVariant)
                                                    <i class="bi bi-exclamation-triangle-fill ms-1"
                                                       data-bs-toggle="tooltip"
                                                       data-bs-placement="top"
                                                       title="Dla tego szkolenia nie ustalono wariantu cenowego."
                                                       aria-label="Dla tego szkolenia nie ustalono wariantu cenowego."></i>
                                                @endunless
                                            </label>
                                        </div>
                                        <template id="order-form-notice-template">{!! $orderFormNoticeHtml !!}</template>
                                    @endif
                                    <div class="row g-3 mb-3">
                                        <div class="{{ ($oldNotifyInstructor && ($canEmailInstructor ?? false) && ! $case->isLinkedToCourse()) ? 'col-lg-6' : 'col-12' }}" id="school-email-column">
                                            <label for="email_body" class="form-label">Treść</label>
                                            <textarea name="email_body" id="email_body" rows="12" class="form-control @error('email_body') is-invalid @enderror">{!! \App\Models\ClosedTrainingCase::sanitizeSchoolEmailHtml((string) $emailBodyDefault) !!}</textarea>
                                            @error('email_body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                            <div class="form-text">Stopka jest już w treści. Możesz ją edytować przed wysyłką.</div>
                                        </div>
                                        @if($canEmailInstructor && ! $case->isLinkedToCourse())
                                            @php
                                                $instructorBriefBuilder = app(\App\Services\ClosedTrainingCaseCoordinationEmailBuilder::class);
                                                $instructorBriefPlain = $instructorBriefBuilder->buildInstructorBrief($case, false);
                                                $instructorBriefShared = $instructorBriefBuilder->buildInstructorBrief($case, true);
                                            @endphp
                                            <div class="col-lg-6 {{ $oldNotifyInstructor ? '' : 'd-none' }}" id="instructor-brief-panel">
                                                <label for="instructor_brief_subject" class="form-label">Brief dla prowadzącego — temat</label>
                                                <input type="text" name="instructor_brief_subject" id="instructor_brief_subject" value="{{ old('instructor_brief_subject') }}" maxlength="255" class="form-control mb-2 @error('instructor_brief_subject') is-invalid @enderror">
                                                @error('instructor_brief_subject')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                                <label for="instructor_brief_body" class="form-label">Brief dla prowadzącego — treść</label>
                                                <textarea name="instructor_brief_body" id="instructor_brief_body" rows="12" class="form-control @error('instructor_brief_body') is-invalid @enderror">{!! \App\Models\ClosedTrainingCase::sanitizeSchoolEmailHtml((string) old('instructor_brief_body', '')) !!}</textarea>
                                                @error('instructor_brief_body')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                                                <div class="form-text">To ten mail wyjdzie do prowadzącego razem z wysyłką do szkoły. „Połącz kontakty” podmienia go tylko zanim zaczniesz poprawiać.</div>
                                            </div>
                                            @if(($instructorBriefPlain['ok'] ?? false) === true)
                                                <template id="instructor-brief-plain" data-subject="{{ $instructorBriefPlain['subject'] }}">{!! $instructorBriefPlain['html'] !!}</template>
                                            @endif
                                            @if(($instructorBriefShared['ok'] ?? false) === true)
                                                <template id="instructor-brief-shared" data-subject="{{ $instructorBriefShared['subject'] }}">{!! $instructorBriefShared['html'] !!}</template>
                                            @endif
                                        @endif
                                    </div>

                                    <fieldset class="mb-3">
                                        <legend class="form-label fs-6 mb-2">Wysyłka</legend>
                                        @if($case->hasAnyContactEmail())
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="send_mode" id="send_mode_school" value="school" @checked($oldSendMode === 'school' || (! in_array($oldSendMode, ['instructor', 'test'], true) && $case->hasAnyContactEmail()))>
                                                <label class="form-check-label" for="send_mode_school">Do zaznaczonych adresów szkoły</label>
                                            </div>
                                        @endif
                                        @if($canEmailInstructor)
                                            <div class="form-check">
                                                <input class="form-check-input" type="radio" name="send_mode" id="send_mode_instructor" value="instructor" @checked($oldSendMode === 'instructor' || (! $case->hasAnyContactEmail() && $oldSendMode !== 'test'))>
                                                <label class="form-check-label" for="send_mode_instructor">Tylko do prowadzącego</label>
                                            </div>
                                        @endif
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="send_mode" id="send_mode_test" value="test" @checked($oldSendMode === 'test')>
                                            <label class="form-check-label" for="send_mode_test">Test (bez zmiany statusu)</label>
                                        </div>
                                        <div class="ms-4 mt-2" id="test-recipient-wrap">
                                            <label for="test_recipient" class="form-label">Adres testowy</label>
                                            <select name="test_recipient" id="test_recipient" class="form-select form-select-sm @error('test_recipient') is-invalid @enderror" style="max-width: 22rem;">
                                                @foreach(\App\Models\ClosedTrainingCase::testEmailRecipients() as $testEmail)
                                                    <option value="{{ $testEmail }}" @selected($oldTestRecipient === $testEmail)>{{ $testEmail }}</option>
                                                @endforeach
                                            </select>
                                            @error('test_recipient')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                    </fieldset>

                                    @if($emailIntent === 'scheduled_notice')
                                        <div class="alert alert-info py-2 small">
                                            Tryb: info o terminie. Po wysyłce do szkoły sprawa pozostanie w statusie <strong>W toku</strong>. Test / mail do prowadzącego nie zmienia statusu.
                                        </div>
                                    @elseif($emailIntent === 'instructor_brief')
                                        <div class="alert alert-info py-2 small">
                                            Tryb: brief dla prowadzącego (bez ceny). Odpowiedzi trafią na kontakt@pnedu.pl.
                                        </div>
                                    @elseif($emailIntent === 'instructor_details')
                                        <div class="alert alert-info py-2 small">
                                            Tryb: szczegóły zaplanowanego szkolenia dla prowadzącego. W treści jest wynagrodzenie, nie ma ceny dla szkoły. Status sprawy bez zmian.
                                        </div>
                                    @elseif($emailIntent === 'thank_you')
                                        <div class="alert alert-info py-2 small">
                                            Tryb: podziękowanie po szkoleniu online. Lista i link dotyczą tylko powiązanego szkolenia. Status sprawy bez zmian.
                                        </div>
                                    @endif

                                    <button type="submit" class="btn btn-primary" id="closed-training-email-submit">Wyślij e-mail</button>
                                </form>
                            @else
                                <p class="mb-0 text-secondary">Brak e-maila szkoły i prowadzącego. Uzupełnij kontakt szkoły albo przypisz instruktora z adresem e-mail.</p>
                            @endif
                        </div>
                    </div>

                </div>
            </div>
    </div>

    @if($case->course)
        <div class="modal fade" id="closedTrainingCaseUnbindCourseModal" tabindex="-1" aria-labelledby="closedTrainingCaseUnbindCourseModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('closed-training-cases.course.unbind', $case) }}">
                        @csrf
                        @method('DELETE')
                        <div class="modal-header">
                            <h5 class="modal-title" id="closedTrainingCaseUnbindCourseModalLabel">Odłącz szkolenie</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-2">Odłączyć szkolenie od tej sprawy?</p>
                            <div class="alert alert-warning mb-0">
                                Szkolenie #{{ $case->course->id }} „{{ $case->course->title }}” pozostanie w systemie — usunięte zostanie tylko powiązanie. Wpis trafi do historii sprawy.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Wróć</button>
                            <button type="submit" class="btn btn-danger">Odłącz</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="closedTrainingCaseRevokeCertificatesModal" tabindex="-1" aria-labelledby="closedTrainingCaseRevokeCertificatesModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('closed-training-cases.email.revoke-school-certificates', $case) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="closedTrainingCaseRevokeCertificatesModalLabel">Unieważnij link do zaświadczeń</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-2">Unieważnić link, którym szkoła otwiera listę zaświadczeń?</p>
                            <div class="alert alert-warning mb-0">
                                Dotychczasowy adres przestanie działać od razu. Nowy link powstanie przy kolejnym przygotowaniu e-maila z podziękowaniem.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Wróć</button>
                            <button type="submit" class="btn btn-danger">Unieważnij link</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="modal fade" id="closedTrainingCaseReplaceCourseModal" tabindex="-1" aria-labelledby="closedTrainingCaseReplaceCourseModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('closed-training-cases.course.bind', $case) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="closedTrainingCaseReplaceCourseModalLabel">Zmień powiązanie</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-2">Obecne szkolenie: <strong>#{{ $case->course->id }} {{ $case->course->title }}</strong></p>
                            <div class="alert alert-warning">
                                Nowe szkolenie nie może być już powiązane z inną sprawą. Zmiana zostanie zapisana w historii.
                            </div>
                            <label for="replace_course_id" class="form-label">ID nowego szkolenia</label>
                            <input type="number" name="course_id" id="replace_course_id" min="1" class="form-control" required placeholder="np. 578">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Wróć</button>
                            <button type="submit" class="btn btn-primary">Zmień powiązanie</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <div class="modal fade" id="closedTrainingCaseEventEditModal" tabindex="-1" aria-labelledby="closedTrainingCaseEventEditModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" action="#" id="closedTrainingCaseEventEditForm">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title" id="closedTrainingCaseEventEditModalLabel">Edytuj wpis historii</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-secondary small mb-2" id="closedTrainingCaseEventEditType">—</p>
                        <div class="mb-3 d-none" id="closedTrainingCaseEventEditMetaWrap">
                            <label for="closedTrainingCaseEventEditMeta" class="form-label">Nagłówek e-maila</label>
                            <textarea id="closedTrainingCaseEventEditMeta" class="form-control" rows="4" readonly></textarea>
                        </div>
                        <div class="d-none" id="closedTrainingCaseEventEditNoteContextWrap">
                            @php
                                $editInstructorOptionLabel = $case->listInstructorName();
                                $editInstructorOptionLabel = $editInstructorOptionLabel === '—'
                                    ? 'Trener (brak na sprawie)'
                                    : 'Trener: '.$editInstructorOptionLabel;
                                $editClientOptionLabel = filled($case->contact_name)
                                    ? 'Zamawiający: '.$case->contact_name
                                    : 'Zamawiający (brak osoby)';
                            @endphp
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label for="closedTrainingCaseEventEditNoteChannel" class="form-label">Forma kontaktu</label>
                                    <select name="note_channel" id="closedTrainingCaseEventEditNoteChannel" class="form-select">
                                        <option value="">Bez oznaczenia</option>
                                        @foreach(\App\Models\ClosedTrainingCaseEvent::noteChannelOptions() as $value => $label)
                                            <option value="{{ $value }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label for="closedTrainingCaseEventEditNoteParty" class="form-label">Z kim</label>
                                    <select name="note_party" id="closedTrainingCaseEventEditNoteParty" class="form-select">
                                        <option value="">Bez oznaczenia</option>
                                        <option value="instructor">{{ $editInstructorOptionLabel }}</option>
                                        <option value="client">{{ $editClientOptionLabel }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="mb-2 d-none" id="closedTrainingCaseEventEditNoteChannelOtherWrap">
                                <label for="closedTrainingCaseEventEditNoteChannelOther" class="form-label">Doprecyzowanie formy</label>
                                <input type="text"
                                       name="note_channel_other"
                                       id="closedTrainingCaseEventEditNoteChannelOther"
                                       maxlength="100"
                                       class="form-control"
                                       placeholder="np. SMS, spotkanie">
                            </div>
                            <div class="form-text mb-3">Opcjonalnie. Puste „Z kim” = notatka nie z rozmowy z trenerem ani zamawiającym.</div>
                        </div>
                        <label for="closedTrainingCaseEventEditBody" class="form-label">Treść</label>
                        <textarea name="body" id="closedTrainingCaseEventEditBody" rows="10" class="form-control"></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Anuluj</button>
                        <button type="submit" class="btn btn-primary">Zapisz</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="closedTrainingCaseEventDeleteModal" tabindex="-1" aria-labelledby="closedTrainingCaseEventDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="#" id="closedTrainingCaseEventDeleteForm">
                    @csrf
                    @method('DELETE')
                    <div class="modal-header">
                        <h5 class="modal-title" id="closedTrainingCaseEventDeleteModalLabel">Usuń wpis historii</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-2">Czy na pewno usunąć ten wpis z historii?</p>
                        <div class="border rounded p-2 bg-light small fw-semibold" id="closedTrainingCaseEventDeleteSummary">—</div>
                        <div class="alert alert-warning small mt-3 mb-0">
                            Tej operacji nie da się cofnąć. Usunięcie wpisu o e-mailu nie cofa wysłanej wiadomości.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Anuluj</button>
                        <button type="submit" class="btn btn-danger">Usuń</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.6/tinymce.min.js" referrerpolicy="origin" crossorigin="anonymous"></script>
    <script>
        (function () {
            const tinyOptions = {
                menubar: false,
                branding: false,
                plugins: 'link lists autoresize',
                toolbar: 'undo redo | bold italic underline | bullist numlist | link unlink | removeformat',
                relative_urls: false,
                convert_urls: false,
                browser_spellcheck: true,
                autoresize_bottom_margin: 16,
                extended_valid_elements: 'p[style],table[cellpadding|cellspacing|border|style|role],tr,td[align|style],th[align|style],a[href|target|rel]',
                content_style: 'body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; font-size: 15px; line-height: 1.6; } p { margin: 0 0 0.75em; } table { border-collapse: collapse; margin: 0; } td { vertical-align: top; padding: 0; }',
            };

            const statusSelect = document.getElementById('status');
            const closedOutcomeWrap = document.getElementById('closed_outcome_wrap');
            const closedOutcomeSelect = document.getElementById('closed_outcome');
            function syncClosedOutcome() {
                const isClosed = statusSelect && statusSelect.value === '{{ \App\Models\ClosedTrainingCase::STATUS_CLOSED }}';
                if (closedOutcomeWrap) {
                    closedOutcomeWrap.classList.toggle('d-none', !isClosed);
                }
                if (closedOutcomeSelect) {
                    closedOutcomeSelect.required = !!isClosed;
                    if (!isClosed) {
                        closedOutcomeSelect.value = '';
                    }
                }
            }
            if (statusSelect) {
                statusSelect.addEventListener('change', syncClosedOutcome);
            }
            syncClosedOutcome();

            document.getElementById('next_action_at_clear')?.addEventListener('click', function () {
                const nextActionAt = document.getElementById('next_action_at');
                if (nextActionAt) {
                    nextActionAt.value = '';
                    nextActionAt.focus();
                }
            });

            const sendForm = document.getElementById('closed-training-case-email-form');
            let emailEditorReady = Promise.resolve();
            if (sendForm && window.tinymce) {
                const initResult = window.tinymce.init(Object.assign({
                    selector: '#email_body',
                    height: 320,
                }, tinyOptions));
                emailEditorReady = initResult && typeof initResult.then === 'function'
                    ? initResult
                    : Promise.resolve();
                sendForm.addEventListener('submit', function () {
                    window.tinymce.triggerSave();
                });
            }
            emailEditorReady.then(function () {
                bindOrderFormNoticeToggle();
            });

            const sendModeSchool = document.getElementById('send_mode_school');
            const sendModeInstructor = document.getElementById('send_mode_instructor');
            const sendModeTest = document.getElementById('send_mode_test');
            const testRecipientWrap = document.getElementById('test-recipient-wrap');
            const schoolRecipientsWrap = document.getElementById('school-recipients-wrap');
            const notifyInstructor = document.getElementById('notify_instructor');
            const updateWaitingOnWrap = document.getElementById('email-waiting-on-wrap');
            const updateWaitingOnLabel = document.getElementById('update_waiting_on_label');
            const suggestedWaitingOn = document.getElementById('suggested_waiting_on');
            const shareContacts = document.getElementById('share_contacts');
            const emailSubmit = document.getElementById('closed-training-email-submit');
            const emailIntent = document.getElementById('email_intent');

            const orderFormStart = 'W celu oficjalnego potwierdzenia terminu proszę wypełnić formularz zamówienia:';
            const orderFormSentencePattern = /szkolenie(?:\s|&nbsp;|\u00a0)+dla(?:\s|&nbsp;|\u00a0)+Państwa(?:\s|&nbsp;|\u00a0)+placówki(?:\s|&nbsp;|\u00a0)+jest(?:\s|&nbsp;|\u00a0)+już(?:\s|&nbsp;|\u00a0)+zaplanowane\./i;

            function insertOrderFormNotice(html, block) {
                if (html.indexOf(orderFormStart) !== -1) {
                    return html;
                }
                const match = orderFormSentencePattern.exec(html);
                if (!match) {
                    return html;
                }
                const after = match.index + match[0].length;
                return html.slice(0, after) + '<br><br>' + block + html.slice(after);
            }

            function removeOrderFormNotice(html) {
                return html.replace(/(?:<br\s*\/?>\s*){0,2}(?:<strong>\s*)?W celu oficjalnego potwierdzenia terminu proszę wypełnić formularz zamówienia:(?:<\/strong>)?[\s\S]*?zostanie wystawiona w dniu szkolenia\.\s*/i, '');
            }

            function locatePlannedSentence(root) {
                const blocks = root.querySelectorAll('p, div, li');
                const list = blocks.length ? Array.from(blocks) : [root];
                const re = /szkolenie\s+dla\s+Państwa\s+placówki\s+jest\s+już\s+zaplanowane\./i;
                for (let i = 0; i < list.length; i++) {
                    const block = list[i];
                    const plain = block.textContent.replace(/\u00a0/g, ' ');
                    const match = re.exec(plain);
                    if (!match) {
                        continue;
                    }
                    const target = match.index + match[0].length;
                    const walker = document.createTreeWalker(block, NodeFilter.SHOW_TEXT);
                    let seen = 0;
                    let textNode;
                    while ((textNode = walker.nextNode())) {
                        const value = textNode.nodeValue.replace(/\u00a0/g, ' ');
                        const nextSeen = seen + value.length;
                        if (nextSeen >= target) {
                            return { node: textNode, offset: target - seen };
                        }
                        seen = nextSeen;
                    }
                }
                return null;
            }

            function insertNoticeInEditor(editor, blockHtml) {
                const body = editor.getBody();
                if (body.textContent.indexOf(orderFormStart) !== -1) {
                    return;
                }
                const found = locatePlannedSentence(body);
                if (!found) {
                    return;
                }
                const after = found.node.splitText(found.offset);
                const parent = found.node.parentNode;
                parent.insertBefore(editor.dom.create('br'), after);
                parent.insertBefore(editor.dom.create('br'), after);
                const holder = document.createElement('div');
                holder.innerHTML = blockHtml;
                while (holder.firstChild) {
                    parent.insertBefore(holder.firstChild, after);
                }
                if (after.nodeValue === '') {
                    after.remove();
                }
            }

            function removeNoticeInEditor(editor) {
                const body = editor.getBody();
                const walker = document.createTreeWalker(body, NodeFilter.SHOW_TEXT);
                let startNode = null;
                let endNode = null;
                let textNode;
                const endRe = /zostanie wystawiona w dniu szkolenia\./;
                while ((textNode = walker.nextNode())) {
                    if (!startNode && textNode.nodeValue.indexOf(orderFormStart) !== -1) {
                        startNode = textNode;
                    }
                    if (startNode && endRe.test(textNode.nodeValue)) {
                        endNode = textNode;
                        break;
                    }
                }
                if (!startNode || !endNode) {
                    return;
                }
                const startIdx = startNode.nodeValue.indexOf(orderFormStart);
                if (startIdx > 0) {
                    startNode = startNode.splitText(startIdx);
                }
                const endMatch = endRe.exec(endNode.nodeValue);
                const endCut = endMatch.index + endMatch[0].length;
                if (endCut < endNode.nodeValue.length) {
                    endNode.splitText(endCut);
                } else if (endMatch.index > 0) {
                    endNode = endNode.splitText(endMatch.index);
                }
                let startEl = startNode;
                if (startNode.parentNode && startNode.parentNode.nodeName === 'STRONG' && startNode === startNode.parentNode.firstChild) {
                    startEl = startNode.parentNode;
                }
                let previous = startEl.previousSibling;
                let removedBreaks = 0;
                while (previous && removedBreaks < 2) {
                    if (previous.nodeType === Node.TEXT_NODE && previous.nodeValue.trim() === '') {
                        previous = previous.previousSibling;
                        continue;
                    }
                    if (previous.nodeName !== 'BR') {
                        break;
                    }
                    const older = previous.previousSibling;
                    previous.remove();
                    previous = older;
                    removedBreaks++;
                }
                const range = document.createRange();
                range.setStartBefore(startEl);
                range.setEnd(endNode, endNode.nodeValue.length);
                range.deleteContents();
            }

            function emailEditor() {
                return window.tinymce ? window.tinymce.get('email_body') : null;
            }

            function readEmailHtml() {
                const editor = emailEditor();
                if (editor) {
                    return editor.getContent();
                }
                const field = document.getElementById('email_body');
                return field ? field.value : '';
            }

            function writeEmailHtml(html) {
                const editor = emailEditor();
                if (editor) {
                    editor.setContent(html);
                    editor.save();
                    return;
                }
                const field = document.getElementById('email_body');
                if (field) {
                    field.value = html;
                }
            }

            const certificateLinkDays = document.getElementById('certificate_link_days');
            if (certificateLinkDays) {
                const applyCertificateLinkDays = function () {
                    const days = parseInt(certificateLinkDays.value, 10);
                    if (!days || days < 1) {
                        return;
                    }
                    const sentence = 'Link wygaśnie za ' + days + ' ' + (days === 1 ? 'dzień' : 'dni') + '. Proszę o pobranie zaświadczeń przed tym terminem.';
                    const until = new Date();
                    until.setDate(until.getDate() + days);
                    const pad = function (value) {
                        return String(value).padStart(2, '0');
                    };
                    const dated = 'Link jest ważny do ' + pad(until.getDate()) + '.' + pad(until.getMonth() + 1) + '.' + until.getFullYear() + ' r. Po tej dacie albo po unieważnieniu na karcie sprawy przestanie działać.';
                    const html = readEmailHtml();
                    let next = html.replace(/Link wygaśnie za \d+ (?:dzień|dni)\. Proszę o pobranie zaświadczeń przed tym terminem\./, sentence);
                    next = next.replace(/Link jest ważny do \d{2}\.\d{2}\.\d{4} r\. Po tej dacie albo po unieważnieniu na karcie sprawy przestanie działać\./, dated);
                    if (next !== html) {
                        writeEmailHtml(next);
                    }
                };
                certificateLinkDays.addEventListener('input', applyCertificateLinkDays);
            }

            function bindOrderFormNoticeToggle() {
                const checkbox = document.getElementById('include_order_form_link');
                const template = document.getElementById('order-form-notice-template');
                if (!checkbox || !template) {
                    return;
                }
                const warning = checkbox.parentElement ? checkbox.parentElement.querySelector('[data-bs-toggle="tooltip"]') : null;
                if (warning && window.bootstrap && window.bootstrap.Tooltip) {
                    window.bootstrap.Tooltip.getOrCreateInstance(warning);
                }
                const block = template.innerHTML.trim();
                checkbox.addEventListener('change', function () {
                    const editor = emailEditor();
                    if (editor) {
                        editor.focus();
                        editor.undoManager.transact(function () {
                            if (checkbox.checked) {
                                insertNoticeInEditor(editor, block);
                            } else {
                                removeNoticeInEditor(editor);
                            }
                        });
                        editor.save();
                        return;
                    }
                    const current = readEmailHtml();
                    writeEmailHtml(checkbox.checked ? insertOrderFormNotice(current, block) : removeOrderFormNotice(current));
                });
            }

            const schoolEmailColumn = document.getElementById('school-email-column');
            const instructorBriefPanel = document.getElementById('instructor-brief-panel');
            const instructorBriefSubject = document.getElementById('instructor_brief_subject');
            const instructorBriefBody = document.getElementById('instructor_brief_body');
            let briefEdited = !!((instructorBriefSubject && instructorBriefSubject.value.trim()) || (instructorBriefBody && instructorBriefBody.value.trim()));
            let applyingBrief = false;
            let briefEditorReady = Promise.resolve();
            let briefEditorStarting = false;

            function briefTemplate() {
                const shared = !!(shareContacts && shareContacts.checked);
                return document.getElementById(shared ? 'instructor-brief-shared' : 'instructor-brief-plain');
            }

            function writeInstructorBrief(subject, html) {
                applyingBrief = true;
                if (instructorBriefSubject) {
                    instructorBriefSubject.value = subject;
                }
                if (instructorBriefBody) {
                    instructorBriefBody.value = html;
                }
                const editor = window.tinymce ? window.tinymce.get('instructor_brief_body') : null;
                if (editor) {
                    editor.setContent(html);
                }
                briefEdited = false;
                setTimeout(function () {
                    applyingBrief = false;
                }, 400);
            }

            function fillInstructorBriefIfUntouched() {
                if (briefEdited) {
                    return;
                }
                const template = briefTemplate();
                if (!template) {
                    return;
                }
                writeInstructorBrief(template.getAttribute('data-subject') || '', template.innerHTML.trim());
            }

            function ensureBriefEditor() {
                if (!window.tinymce || !instructorBriefBody || briefEditorStarting || (window.tinymce.get && window.tinymce.get('instructor_brief_body'))) {
                    return briefEditorReady;
                }
                briefEditorStarting = true;
                const initResult = window.tinymce.init(Object.assign({
                    selector: '#instructor_brief_body',
                    height: 320,
                    setup: function (editor) {
                        editor.on('input', function () {
                            if (!applyingBrief) {
                                briefEdited = true;
                            }
                        });
                    },
                }, tinyOptions));
                briefEditorReady = initResult && typeof initResult.then === 'function'
                    ? initResult
                    : Promise.resolve();
                return briefEditorReady;
            }

            function syncInstructorBriefPanel() {
                const visible = !!(notifyInstructor && notifyInstructor.checked && !notifyInstructor.disabled && instructorBriefPanel);
                if (instructorBriefPanel) {
                    instructorBriefPanel.classList.toggle('d-none', !visible);
                }
                if (schoolEmailColumn) {
                    schoolEmailColumn.classList.toggle('col-lg-6', visible);
                    schoolEmailColumn.classList.toggle('col-12', !visible);
                }
                if (!visible) {
                    return;
                }
                const wasEmpty = !briefEdited;
                fillInstructorBriefIfUntouched();
                ensureBriefEditor().then(function () {
                    if (wasEmpty) {
                        fillInstructorBriefIfUntouched();
                    }
                });
            }

            function syncEmailSendMode() {
                const isTest = !!(sendModeTest && sendModeTest.checked);
                const isInstructor = !!(sendModeInstructor && sendModeInstructor.checked);
                if (testRecipientWrap) {
                    testRecipientWrap.classList.toggle('d-none', !isTest);
                }
                if (schoolRecipientsWrap) {
                    schoolRecipientsWrap.classList.toggle('d-none', isInstructor);
                }
                if (notifyInstructor) {
                    notifyInstructor.disabled = isInstructor || isTest;
                    if (isInstructor || isTest) {
                        notifyInstructor.checked = false;
                    }
                }
                if (emailSubmit) {
                    if (isTest) {
                        emailSubmit.textContent = 'Wyślij test';
                    } else if (isInstructor) {
                        emailSubmit.textContent = 'Wyślij do prowadzącego';
                    } else {
                        emailSubmit.textContent = 'Wyślij e-mail';
                    }
                }
                if (isInstructor && emailIntent && emailIntent.value === 'general') {
                    emailIntent.value = 'instructor_brief';
                }
                if (updateWaitingOnWrap) {
                    updateWaitingOnWrap.classList.toggle('d-none', isTest);
                }
                const willNotifyInstructor = !!(notifyInstructor && notifyInstructor.checked && !notifyInstructor.disabled);
                if (suggestedWaitingOn && updateWaitingOnLabel) {
                    if (isInstructor || willNotifyInstructor) {
                        suggestedWaitingOn.value = 'instructor';
                        updateWaitingOnLabel.textContent = 'Po wysyłce ustaw „czyj ruch” na Prowadzący';
                    } else {
                        suggestedWaitingOn.value = 'school';
                        updateWaitingOnLabel.textContent = 'Po wysyłce ustaw „czyj ruch” na Szkoła';
                    }
                }
                syncInstructorBriefPanel();
            }
            if (sendModeSchool) {
                sendModeSchool.addEventListener('change', syncEmailSendMode);
            }
            if (sendModeInstructor) {
                sendModeInstructor.addEventListener('change', syncEmailSendMode);
            }
            if (sendModeTest) {
                sendModeTest.addEventListener('change', syncEmailSendMode);
            }
            if (notifyInstructor) {
                notifyInstructor.addEventListener('change', syncEmailSendMode);
            }
            syncEmailSendMode();

            function syncShareHiddenFields() {
                const on = !!(shareContacts && shareContacts.checked);
                document.querySelectorAll('[data-share-sync]').forEach(function (input) {
                    input.value = on ? '1' : '0';
                });
            }
            const includeCaseMessage = document.getElementById('include_case_message');
            function syncIncludeCaseMessageHiddenFields() {
                const on = !!(includeCaseMessage && includeCaseMessage.checked);
                document.querySelectorAll('[data-include-case-message-sync]').forEach(function (input) {
                    input.value = on ? '1' : '0';
                });
            }
            if (instructorBriefSubject) {
                instructorBriefSubject.addEventListener('input', function () {
                    if (!applyingBrief) {
                        briefEdited = true;
                    }
                });
            }
            if (shareContacts) {
                shareContacts.addEventListener('change', function () {
                    syncShareHiddenFields();
                    if (notifyInstructor && notifyInstructor.checked && !notifyInstructor.disabled) {
                        fillInstructorBriefIfUntouched();
                    }
                });
                syncShareHiddenFields();
            }
            if (includeCaseMessage) {
                includeCaseMessage.addEventListener('change', syncIncludeCaseMessageHiddenFields);
                syncIncludeCaseMessageHiddenFields();
            }

            function readEventBody(button) {
                const bodyId = button.getAttribute('data-event-body-id');
                const holder = bodyId ? document.getElementById(bodyId) : null;
                if (!holder) {
                    return '';
                }
                try {
                    return JSON.parse(holder.textContent || '""');
                } catch (error) {
                    return holder.textContent || '';
                }
            }

            function destroyEditEditor() {
                if (!window.tinymce) {
                    return;
                }
                const editor = window.tinymce.get('closedTrainingCaseEventEditBody');
                if (editor) {
                    editor.remove();
                }
            }

            const editModal = document.getElementById('closedTrainingCaseEventEditModal');
            const editForm = document.getElementById('closedTrainingCaseEventEditForm');
            const editType = document.getElementById('closedTrainingCaseEventEditType');
            const editBody = document.getElementById('closedTrainingCaseEventEditBody');
            const editMetaWrap = document.getElementById('closedTrainingCaseEventEditMetaWrap');
            const editMeta = document.getElementById('closedTrainingCaseEventEditMeta');
            const editNoteWrap = document.getElementById('closedTrainingCaseEventEditNoteContextWrap');
            const editNoteChannel = document.getElementById('closedTrainingCaseEventEditNoteChannel');
            const editNoteChannelOtherWrap = document.getElementById('closedTrainingCaseEventEditNoteChannelOtherWrap');
            const editNoteChannelOther = document.getElementById('closedTrainingCaseEventEditNoteChannelOther');
            const editNoteParty = document.getElementById('closedTrainingCaseEventEditNoteParty');
            let editingEmail = false;

            function syncEditNoteChannelOtherVisibility() {
                if (!editNoteChannel || !editNoteChannelOtherWrap) {
                    return;
                }
                if (editNoteChannel.value === 'other') {
                    editNoteChannelOtherWrap.classList.remove('d-none');
                } else {
                    editNoteChannelOtherWrap.classList.add('d-none');
                }
            }

            if (editNoteChannel) {
                editNoteChannel.addEventListener('change', syncEditNoteChannelOtherVisibility);
            }

            if (editModal && editForm && editType && editBody && editMetaWrap && editMeta) {
                editModal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    if (!button) {
                        return;
                    }

                    destroyEditEditor();
                    editingEmail = button.getAttribute('data-event-is-email') === '1';
                    const editingNote = button.getAttribute('data-event-is-note') === '1';
                    editForm.action = button.getAttribute('data-event-update-url') || '#';
                    editType.textContent = button.getAttribute('data-event-label') || '—';

                    const rawBody = readEventBody(button);
                    if (editingEmail) {
                        const parts = rawBody.split(/\n\n/);
                        editMeta.value = parts[0] || '';
                        editBody.value = parts.slice(1).join('\n\n');
                        editMetaWrap.classList.remove('d-none');
                    } else {
                        editMeta.value = '';
                        editBody.value = rawBody;
                        editMetaWrap.classList.add('d-none');
                    }

                    if (editNoteWrap && editNoteChannel && editNoteChannelOther && editNoteParty) {
                        if (editingNote) {
                            editNoteWrap.classList.remove('d-none');
                            editNoteChannel.value = button.getAttribute('data-note-channel') || '';
                            editNoteChannelOther.value = button.getAttribute('data-note-channel-other') || '';
                            editNoteParty.value = button.getAttribute('data-note-party') || '';
                            syncEditNoteChannelOtherVisibility();
                        } else {
                            editNoteWrap.classList.add('d-none');
                            editNoteChannel.value = '';
                            editNoteChannelOther.value = '';
                            editNoteParty.value = '';
                            syncEditNoteChannelOtherVisibility();
                        }
                    }
                });

                editModal.addEventListener('shown.bs.modal', function () {
                    if (!editingEmail || !window.tinymce) {
                        return;
                    }
                    destroyEditEditor();
                    window.tinymce.init(Object.assign({
                        selector: '#closedTrainingCaseEventEditBody',
                        height: 280,
                    }, tinyOptions));
                });

                editModal.addEventListener('hidden.bs.modal', function () {
                    destroyEditEditor();
                    editingEmail = false;
                });

                editForm.addEventListener('submit', function () {
                    if (window.tinymce) {
                        window.tinymce.triggerSave();
                    }
                    if (editingEmail) {
                        const meta = (editMeta.value || '').trim();
                        const html = (editBody.value || '').trim();
                        editBody.value = html === '' ? meta : meta + '\n\n' + html;
                    }
                });
            }

            const deleteModal = document.getElementById('closedTrainingCaseEventDeleteModal');
            const deleteForm = document.getElementById('closedTrainingCaseEventDeleteForm');
            const deleteSummary = document.getElementById('closedTrainingCaseEventDeleteSummary');
            if (deleteModal && deleteForm && deleteSummary) {
                deleteModal.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    if (!button) {
                        return;
                    }
                    deleteForm.action = button.getAttribute('data-event-delete-url') || '#';
                    deleteSummary.textContent = button.getAttribute('data-event-label') || '—';
                });
            }

            const noteChannel = document.getElementById('note_channel');
            const noteChannelOtherWrap = document.getElementById('note-channel-other-wrap');
            function syncNoteChannelOtherVisibility() {
                if (!noteChannel || !noteChannelOtherWrap) {
                    return;
                }
                if (noteChannel.value === 'other') {
                    noteChannelOtherWrap.classList.remove('d-none');
                } else {
                    noteChannelOtherWrap.classList.add('d-none');
                }
            }
            if (noteChannel) {
                noteChannel.addEventListener('change', syncNoteChannelOtherVisibility);
                syncNoteChannelOtherVisibility();
            }

            const handlingForm = document.getElementById('closed-training-handling-form');
            const handlingPinBtn = document.getElementById('closed-training-handling-pin');
            const handlingPinStorageKey = 'closed_training_case_handling_pinned';
            if (handlingForm && handlingPinBtn) {
                const handlingPinIcon = handlingPinBtn.querySelector('i.bi');
                const handlingPinLabel = handlingPinBtn.querySelector('[data-handling-pin-label]');
                const stickyStyle = 'top: 1rem; z-index: 1020; max-height: calc(100vh - 2rem); overflow-y: auto;';
                const pinnedStyle = 'max-height: none; overflow-y: visible;';

                const applyHandlingPin = function (pinned) {
                    handlingForm.classList.toggle('position-sticky', !pinned);
                    handlingForm.style.cssText = pinned ? pinnedStyle : stickyStyle;
                    handlingForm.setAttribute('data-handling-sticky', pinned ? '0' : '1');
                    handlingPinBtn.setAttribute('aria-pressed', pinned ? 'true' : 'false');
                    handlingPinBtn.setAttribute(
                        'aria-label',
                        pinned ? 'Odepnij formularz obsługi' : 'Przypnij formularz obsługi'
                    );
                    handlingPinBtn.title = pinned
                        ? 'Odepnij — znów pływa przy przewijaniu'
                        : 'Przypnij — zostaje na swoim miejscu';
                    if (handlingPinIcon) {
                        handlingPinIcon.className = pinned ? 'bi bi-pin-angle-fill' : 'bi bi-pin-angle';
                    }
                    if (handlingPinLabel) {
                        handlingPinLabel.textContent = pinned ? 'Odepnij' : 'Przypnij';
                    }
                };

                let handlingPinned = false;
                try {
                    handlingPinned = window.localStorage.getItem(handlingPinStorageKey) === '1';
                } catch (e) {
                    handlingPinned = false;
                }
                applyHandlingPin(handlingPinned);

                handlingPinBtn.addEventListener('click', function () {
                    handlingPinned = !handlingPinned;
                    applyHandlingPin(handlingPinned);
                    try {
                        window.localStorage.setItem(handlingPinStorageKey, handlingPinned ? '1' : '0');
                    } catch (e) {}
                });
            }

        })();
    </script>
</x-app-layout>
