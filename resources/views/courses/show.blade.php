<x-app-layout>
    <x-slot name="header">
        <h2 class="fw-semibold fs-4 text-dark">
            {{ __('Szczegóły szkolenia') }}
        </h2>
    </x-slot>

    <div class="py-3">
        <div class="container-fluid px-4">
            @if(session('success'))
                <div class="alert alert-success">
                    {!! session('success') !!}
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Nawigacja -->
            <div class="mb-4 d-flex justify-content-end align-items-center gap-2">
                <!-- Przycisk Powrót do listy -->
                <a href="{{ route('courses.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Powrót do listy
                </a>

                <!-- Przycisk Poprzednie -->
                @if($previousCourse)
                    <a href="{{ route('courses.show', $previousCourse->id) }}" class="btn btn-outline-primary">
                        <i class="fas fa-chevron-left"></i> Poprzednie
                    </a>
                @else
                    <button class="btn btn-outline-secondary" disabled>
                        <i class="fas fa-chevron-left"></i> Poprzednie
                    </button>
                @endif

                <!-- Przycisk Następne -->
                @if($nextCourse)
                    <a href="{{ route('courses.show', $nextCourse->id) }}" class="btn btn-outline-primary">
                        Następne <i class="fas fa-chevron-right"></i>
                    </a>
                @else
                    <button class="btn btn-outline-secondary" disabled>
                        Następne <i class="fas fa-chevron-right"></i>
                    </button>
                @endif
            </div>

            <div class="row">
                <div class="col-md-8">
                    <!-- Główne informacje o kursie -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h4 class="mb-1 fw-semibold">
                                <i class="fas fa-graduation-cap"></i> {!! $course->title !!}
                            </h4>
                            <div class="small d-flex flex-wrap column-gap-3 row-gap-1 align-items-center text-white text-opacity-90">
                                <span>
                                    <i class="far fa-calendar-alt me-1"></i>
                                    <span class="fw-semibold text-white">Data rozpoczęcia:</span>
                                    @if($course->start_date)
                                        {{ $course->start_date->format('d.m.Y H:i') }}
                                    @else
                                        brak w systemie
                                    @endif
                                </span>
                                <span class="d-none d-sm-inline text-white text-opacity-50" aria-hidden="true">|</span>
                                <span>
                                    <i class="fas fa-user-tie me-1"></i>
                                    <span class="fw-semibold text-white">Instruktor:</span>
                                    @if($course->instructor)
                                        {{ $course->instructor->getFullTitleNameAttribute() }}
                                    @else
                                        brak przypisanego instruktora
                                    @endif
                                </span>
                            </div>
                        </div>
                        <div class="card-body">
                            @if($course->description)
                                <h5>Zakres szkolenia / Zagadnienia</h5>
                                <p class="text-muted">{{ $course->description }}</p>
                            @endif

                            @if($course->offer_summary)
                                <h5>Podsumowanie oferty</h5>
                                <p class="text-info">{{ $course->offer_summary }}</p>
                            @endif

                            @if($course->offer_description_html)
                                <h5>Pełny opis oferty</h5>
                                <div class="border rounded p-3 bg-light">
                                    {!! $course->offer_description_html !!}
                                </div>
                            @endif

                            @if($course->notatki)
                                <h5>Notatki techniczne</h5>
                                <div class="border rounded p-3 bg-secondary bg-opacity-10">
                                    <p class="mb-0">{{ $course->notatki }}</p>
                                </div>
                            @endif

                            <div class="row">
                                <div class="col-md-6">
                                    <h5>Podstawowe informacje</h5>
                                    <table class="table table-sm">
                                        <tr>
                                            <td><strong>ID:</strong></td>
                                            <td>{{ $course->id }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Data rozpoczęcia:</strong></td>
                                            <td>
                                                @if($course->start_date)
                                                    {{ date('d.m.Y H:i', strtotime($course->start_date)) }}
                                                    @if($course->end_date)
                                                        @php
                                                            $startDateTime = \Carbon\Carbon::parse($course->start_date);
                                                            $endDateTime = \Carbon\Carbon::parse($course->end_date);
                                                            $durationMinutes = $startDateTime->diffInMinutes($endDateTime);
                                                        @endphp
                                                        <br><small class="text-muted">Czas trwania: {{ $durationMinutes }} minut</small>
                                                    @endif
                                                @else
                                                    Brak daty
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Data zakończenia:</strong></td>
                                            <td>{{ $course->end_date ? date('d.m.Y H:i', strtotime($course->end_date)) : 'Brak daty' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Rodzaj:</strong></td>
                                            <td>
                                                <span class="badge {{ $course->is_paid ? 'bg-warning' : 'bg-success' }}">
                                                    {{ $course->is_paid ? 'Płatne' : 'Bezpłatne' }}
                                                </span>
                                                <span class="badge bg-info ms-1">{{ ucfirst($course->type) }}</span>
                                                <span class="badge {{ $course->category === 'open' ? 'bg-success' : 'bg-danger' }} ms-1">
                                                    {{ $course->category === 'open' ? 'Otwarte' : 'Zamknięte' }}
                                                </span>
                                                <span class="badge {{ $course->is_active ? 'bg-success' : 'bg-danger' }} ms-1">
                                                    {{ $course->is_active ? 'Aktywne' : 'Nieaktywne' }}
                                                </span>
                                            </td>
                                        </tr>
                                    </table>
                                </div>

                                <div class="col-md-6">
                                    <h5>Instruktor</h5>
                                    @if($course->instructor)
                                        <div class="d-flex align-items-center">
                                            @if($course->instructor->photo)
                                                <img src="{{ asset('storage/' . $course->instructor->photo) }}" 
                                                     alt="Zdjęcie instruktora" 
                                                     class="rounded-circle me-3" 
                                                     width="60" height="60">
                                            @else
                                                <div class="bg-secondary rounded-circle d-flex align-items-center justify-content-center me-3" 
                                                     style="width: 60px; height: 60px;">
                                                    <i class="fas fa-user text-white"></i>
                                                </div>
                                            @endif
                                            <div>
                                                <h6 class="mb-0">{{ $course->instructor->getFullTitleNameAttribute() }}</h6>
                                                @if($course->instructor->email)
                                                    <small class="text-muted">{{ $course->instructor->email }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    @else
                                        <p class="text-muted">Brak przypisanego instruktora</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Lokalizacja lub szczegóły online -->
                    @if($course->type === 'offline' && $course->location)
                        <div class="card mb-4">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-map-marker-alt"></i> Lokalizacja
                                </h5>
                            </div>
                            <div class="card-body">
                                <h6>{{ $course->location->location_name ?? 'Brak nazwy lokalizacji' }}</h6>
                                <p class="mb-1">{{ $course->location->address ?? 'Brak adresu' }}</p>
                                <p class="mb-0">{{ $course->location->postal_code ?? '' }} {{ $course->location->post_office ?? '' }}</p>
                                @if($course->location->country)
                                    <p class="mb-0">{{ $course->location->country }}</p>
                                @endif
                            </div>
                        </div>
                    @elseif($course->type === 'online' && $course->onlineDetails)
                        <div class="card mb-4">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0">
                                    <i class="fas fa-video"></i> Szczegóły spotkania online
                                </h5>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <tr>
                                        <td><strong>Platforma:</strong></td>
                                        <td>{{ $course->onlineDetails->platform ?? 'Nieznana' }}</td>
                                    </tr>
                                    @if($course->onlineDetails->meeting_link)
                                        <tr>
                                            <td><strong>Link do spotkania:</strong></td>
                                            <td>
                                                <a href="{{ $course->onlineDetails->meeting_link }}" 
                                                   target="_blank" 
                                                   class="btn btn-sm btn-primary">
                                                    <i class="fas fa-external-link-alt"></i> Dołącz do spotkania
                                                </a>
                                            </td>
                                        </tr>
                                    @endif
                                    @if(trim((string) ($course->onlineDetails->clickmeeting_event_id ?? '')) !== '')
                                        <tr>
                                            <td><strong>Link prezentera:</strong></td>
                                            <td>
                                                @if(trim((string) ($course->onlineDetails->presenter_meeting_link ?? '')) !== '')
                                                    <input type="text"
                                                           class="form-control form-control-sm"
                                                           id="show-presenter-meeting-link"
                                                           value="{{ $course->onlineDetails->presenter_meeting_link }}"
                                                           readonly>
                                                @else
                                                    <span class="text-muted">Brak. Otwórz edycję szkolenia, żeby pobrać go z ClickMeeting.</span>
                                                @endif
                                                <div class="form-text mb-0">Tylko dla prowadzącego. Nie wysyłaj go uczestnikom ani szkole.</div>
                                            </td>
                                        </tr>
                                    @endif
                                    @if($course->onlineDetails->meeting_password)
                                        <tr>
                                            <td><strong>Hasło:</strong></td>
                                            <td><code>{{ $course->onlineDetails->meeting_password }}</code></td>
                                        </tr>
                                    @endif
                                </table>
                                @include('courses.partials.guest-live-link', [
                                    'guestLive' => $guestLive ?? null,
                                    'inputId' => 'show-guest-live-url',
                                    'wrapperClass' => 'mb-0 mt-2',
                                ])
                            </div>
                        </div>
                    @endif

                    <!-- Warianty cenowe -->
                    <div class="card mb-4">
                        <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-tags"></i> Warianty cenowe
                            </h5>
                            <a href="{{ route('courses.price-variants.create', $course->id) }}" class="btn btn-sm btn-primary">
                                <i class="fas fa-plus"></i> Dodaj wariant
                            </a>
                        </div>
                        <div class="card-body">
                            @if($course->priceVariants->count() > 0)
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Nazwa</th>
                                                <th>Cena</th>
                                                <th>Promocja</th>
                                                <th>Typ dostępu</th>
                                                <th>Status</th>
                                                <th>Akcje</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($course->priceVariants as $variant)
                                                @php
                                                    $variantOrderCount = (int) ($priceVariantOrderCounts[$variant->id] ?? 0);
                                                @endphp
                                                <tr class="{{ !$variant->is_active ? 'table-secondary' : '' }}">
                                                    <td>
                                                        <strong>{{ $variant->name }}</strong>
                                                        @if($variant->description)
                                                            <br><small class="text-muted">{{ Str::limit($variant->description, 50) }}</small>
                                                        @endif
                                                        @if($variantOrderCount > 0)
                                                            <br><small class="text-muted"><i class="fas fa-link"></i> W zamówieniach: {{ $variantOrderCount }}</small>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <strong>{{ number_format($variant->getCurrentPrice(), 2, ',', ' ') }} PLN</strong>
                                                        @if($variant->flat_order_price)
                                                            <br><small class="text-muted">stała cena za całe szkolenie</small>
                                                        @endif
                                                        @if($variant->isPromotionActive())
                                                            <br><small class="text-success">
                                                                <del>{{ number_format($variant->price, 2, ',', ' ') }} PLN</del>
                                                                <span class="badge bg-success">PROMOCJA</span>
                                                            </small>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($variant->is_promotion)
                                                            <span class="badge bg-info">{{ $variant->getPromotionTypeName() }}</span>
                                                            @if($variant->promotion_type === 'time_limited' && $variant->promotion_start && $variant->promotion_end)
                                                                <br><small class="text-muted">
                                                                    {{ $variant->promotion_start->format('d.m.Y H:i') }} - 
                                                                    {{ $variant->promotion_end->format('d.m.Y H:i') }}
                                                                </small>
                                                            @endif
                                                        @else
                                                            <span class="text-muted">Brak</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <small>{{ $variant->getAccessTypeName() }}</small>
                                                    </td>
                                                    <td>
                                                        @if($variant->is_active)
                                                            <span class="badge bg-success">Aktywny</span>
                                                        @else
                                                            <span class="badge bg-secondary">Nieaktywny</span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="{{ route('courses.price-variants.edit', [$course->id, $variant->id]) }}" 
                                                               class="btn btn-outline-warning" 
                                                               title="Edytuj">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            @if($variantOrderCount === 0)
                                                                <button type="button" 
                                                                        class="btn btn-outline-danger" 
                                                                        data-bs-toggle="modal" 
                                                                        data-bs-target="#deleteVariantModal{{ $variant->id }}"
                                                                        title="Usuń (brak powiązań z zamówieniami)">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            @elseif($variant->is_active)
                                                                <button type="button" 
                                                                        class="btn btn-outline-secondary" 
                                                                        data-bs-toggle="modal" 
                                                                        data-bs-target="#deactivateVariantModal{{ $variant->id }}"
                                                                        title="Ukryj przed nowymi zamówieniami">
                                                                    <i class="fas fa-eye-slash"></i>
                                                                </button>
                                                            @else
                                                                <button type="button" 
                                                                        class="btn btn-outline-success" 
                                                                        data-bs-toggle="modal" 
                                                                        data-bs-target="#activateVariantModal{{ $variant->id }}"
                                                                        title="Przywróć do wyboru na stronie">
                                                                    <i class="fas fa-eye"></i>
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <p class="text-muted mb-0">Brak wariantów cenowych. Kliknij "Dodaj wariant", aby utworzyć pierwszy.</p>
                            @endif

                            @if(isset($deletedVariants) && $deletedVariants->count() > 0)
                                <div class="mt-4 pt-3 border-top">
                                    <h6 class="text-muted mb-3">
                                        <i class="fas fa-trash"></i> Usunięte warianty (można przywrócić)
                                    </h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-secondary">
                                            <thead>
                                                <tr>
                                                    <th>Nazwa</th>
                                                    <th>Cena</th>
                                                    <th>Usunięto</th>
                                                    <th>Akcje</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($deletedVariants as $deletedVariant)
                                                    <tr>
                                                        <td>{{ $deletedVariant->name }}</td>
                                                        <td>{{ number_format($deletedVariant->price, 2, ',', ' ') }} PLN</td>
                                                        <td>
                                                            <small>{{ $deletedVariant->deleted_at->format('d.m.Y H:i') }}</small>
                                                        </td>
                                                        <td>
                                                            <button type="button" 
                                                                    class="btn btn-sm btn-outline-success" 
                                                                    onclick="restoreVariant({{ $course->id }}, {{ $deletedVariant->id }})"
                                                                    title="Przywróć z kosza">
                                                                <i class="fas fa-undo"></i> Przywróć
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    @if($course->category === 'closed')
                        @include('courses.partials.closed-course-billing', ['course' => $course, 'context' => 'show'])
                    @endif

                    <!-- Rejestracja zaświadczenia -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-user-plus me-1"></i> Rejestracja zaświadczenia</h5>
                            <a href="{{ route('courses.edit', [$course->id, 'filter_preserve' => 1]) }}#certificate-registration" class="btn btn-sm btn-outline-primary">Edytuj ustawienia</a>
                        </div>
                        <div class="card-body">
                            @if($course->certificate_registration_open)
                                <p class="mb-2">
                                    <span class="badge bg-success">Włączona</span>
                                    @if($course->certificate_registration_starts_at || $course->certificate_registration_ends_at)
                                        <span class="text-muted small ms-1">
                                            @if($course->certificate_registration_starts_at && $course->certificate_registration_ends_at)
                                                {{ $course->certificate_registration_starts_at->format('d.m.Y H:i') }} – {{ $course->certificate_registration_ends_at->format('d.m.Y H:i') }}
                                            @elseif($course->certificate_registration_starts_at)
                                                od {{ $course->certificate_registration_starts_at->format('d.m.Y H:i') }}
                                            @else
                                                do {{ $course->certificate_registration_ends_at->format('d.m.Y H:i') }}
                                            @endif
                                        </span>
                                    @endif
                                </p>
                                @if($course->certificate_registration_token)
                                    @php $regUrl = rtrim(config('services.pnedu_frontend_url', ''), '/') . '/certificate-registration/' . $course->certificate_registration_token; @endphp
                                    <div class="input-group">
                                        <input type="text" class="form-control form-control-sm font-monospace" id="show-cert-reg-url" value="{{ $regUrl }}" readonly>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('show-cert-reg-url').value); this.textContent='Skopiowano!'; setTimeout(() => this.textContent='Kopiuj link', 2000);">Kopiuj link</button>
                                    </div>
                                    <a href="{{ $regUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-link btn-sm mt-1 px-0">
                                        <i class="fas fa-external-link-alt me-1"></i>Otwórz formularz w nowej karcie
                                    </a>
                                @endif
                                @if($course->certificate_registration_survey_prompt)
                                    @php
                                        $registrationSurvey = $course->certificateRegistrationSurveyLink;
                                        $registrationSurveyVisible = $course->certificateRegistrationSurveyOffer() !== null;
                                    @endphp
                                    <p class="small mb-0 mt-2">
                                        Po rejestracji: prośba o ankietę
                                        @if($registrationSurvey)
                                            „{{ $registrationSurvey->title ?: 'Ankieta' }}”
                                        @endif
                                        — {{ $course->certificate_registration_survey_mode === 'redirect' ? 'automatyczne przejście' : 'przycisk na stronie podziękowania' }}.
                                        @if(! $registrationSurveyVisible)
                                            <span class="text-warning">Teraz uczestnik jej nie zobaczy (ankieta nieaktywna, poza terminem albo usunięta).</span>
                                        @endif
                                    </p>
                                @endif
                            @else
                                <p class="text-muted mb-0">Wyłączona. Włącz w <a href="{{ route('courses.edit', [$course->id]) }}#certificate-registration">edycji kursu</a>.</p>
                            @endif
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="fas fa-play-circle me-1"></i> Dopisanie do nagrania</h5>
                            <a href="{{ route('courses.edit', [$course->id, 'filter_preserve' => 1]) }}#recording-enrollment" class="btn btn-sm btn-outline-primary">Edytuj ustawienia</a>
                        </div>
                        <div class="card-body">
                            @if($course->recording_enrollment_open)
                                <p class="mb-2">
                                    @if($course->isRecordingEnrollmentActiveNow())
                                        <span class="badge bg-success">Włączone</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Włączone, formularz zamknięty</span>
                                    @endif
                                    @if($course->recording_enrollment_ends_at)
                                        <span class="text-muted small ms-1">do {{ $course->recording_enrollment_ends_at->format('d.m.Y H:i') }}</span>
                                    @endif
                                </p>
                                @if(! $course->isRecordingEnrollmentActiveNow())
                                    <p class="small text-warning mb-2">{{ $course->recordingEnrollmentInactiveMessage() }}</p>
                                @endif
                                @php $recordingUrl = $course->recordingEnrollmentPublicUrl(); @endphp
                                @if($recordingUrl)
                                    <div class="input-group">
                                        <input type="text" class="form-control form-control-sm font-monospace" id="show-recording-enrollment-url" value="{{ $recordingUrl }}" readonly>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('show-recording-enrollment-url').value); this.textContent='Skopiowano!'; setTimeout(() => this.textContent='Kopiuj link', 2000);">Kopiuj link</button>
                                    </div>
                                    <a href="{{ $recordingUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-link btn-sm mt-1 px-0">
                                        <i class="fas fa-external-link-alt me-1"></i>Otwórz formularz w nowej karcie
                                    </a>
                                @endif
                            @else
                                <p class="text-muted mb-0">Wyłączone. Włącz w <a href="{{ route('courses.edit', [$course->id, 'filter_preserve' => 1]) }}#recording-enrollment">edycji szkolenia</a>.</p>
                            @endif
                        </div>
                    </div>

                    @include('courses.partials.recording-share-links')
                </div>

                <div class="col-md-4">
                    @if($course->closedTrainingCase)
                        <div class="card mb-4 border-primary">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Sprawa szkolenia zamkniętego</h5>
                            </div>
                            <div class="card-body">
                                <p class="mb-1">
                                    <a href="{{ route('closed-training-cases.show', $course->closedTrainingCase) }}" class="fw-semibold font-monospace">
                                        [{{ $course->closedTrainingCase->referenceCode() }}]
                                    </a>
                                    <span class="fw-semibold">{{ $course->closedTrainingCase->trainingTopicLabel() }}</span>
                                </p>
                                <p class="small text-muted mb-2">
                                    {{ $course->closedTrainingCase->statusLabel() }}
                                    @if($course->closedTrainingCase->institution)
                                        · {{ $course->closedTrainingCase->institution }}
                                    @endif
                                </p>
                                @php
                                    $caseOfferId = $course->closedTrainingCase->training_offer_id !== null
                                        ? (int) $course->closedTrainingCase->training_offer_id
                                        : null;
                                    $courseOfferId = $course->training_offer_id !== null
                                        ? (int) $course->training_offer_id
                                        : null;
                                @endphp
                                @if($caseOfferId !== $courseOfferId)
                                    <div class="alert alert-warning py-2 small mb-2">
                                        Oferta na sprawie i na szkoleniu różni się. Pola nie są synchronizowane automatycznie.
                                    </div>
                                @endif
                                <a href="{{ route('closed-training-cases.show', $course->closedTrainingCase) }}" class="btn btn-sm btn-outline-primary">
                                    Otwórz sprawę
                                </a>
                            </div>
                        </div>
                    @endif

                    <!-- Statystyki -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5 class="mb-0">Statystyki</h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-4">
                                    <h4 class="text-primary">{{ $course->participants->count() }}</h4>
                                    <small class="text-muted">Uczestnicy</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="text-success">{{ $course->certificates->count() }}</h4>
                                    <small class="text-muted">Zaświadczenia</small>
                                </div>
                                <div class="col-4">
                                    <h4 class="text-warning">{{ $course->surveys->count() }}</h4>
                                    <small class="text-muted">Ankiety</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Obrazek kursu -->
                    @if($course->image)
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Obrazek kursu</h5>
                            </div>
                            <div class="card-body text-center">
                                <img src="{{ asset('storage/' . $course->image) }}" 
                                     alt="Obrazek kursu" 
                                     class="img-fluid rounded">
                            </div>
                        </div>
                    @endif

                    <!-- Ankiety -->
                    @if($course->surveys->count() > 0)
                        <div class="card mb-4">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">
                                    <i class="fas fa-clipboard-list"></i> Ankiety ({{ $course->surveys->count() }})
                                </h5>
                                <a href="{{ route('surveys.course', $course->id) }}" class="btn btn-sm btn-outline-primary">
                                    Zobacz wszystkie
                                </a>
                            </div>
                            <div class="card-body">
                                @foreach($course->surveys->take(3) as $survey)
                                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                                        <div>
                                            <h6 class="mb-1">
                                                <a href="{{ route('surveys.show', $survey->id) }}" class="text-decoration-none">
                                                    {{ Str::limit($survey->title, 40) }}
                                                </a>
                                            </h6>
                                            <small class="text-muted">
                                                {{ $survey->total_responses }} odpowiedzi | 
                                                {{ $survey->imported_at->format('d.m.Y') }}
                                                @if($survey->getAverageRating() > 0)
                                                    | Średnia: {{ $survey->getAverageRating() }}
                                                @endif
                                            </small>
                                        </div>
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('surveys.show', $survey->id) }}" class="btn btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('surveys.report', $survey->id) }}" class="btn btn-outline-success">
                                                <i class="fas fa-file-pdf"></i>
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                                @if($course->surveys->count() > 3)
                                    <div class="text-center mt-2">
                                        <small class="text-muted">... i {{ $course->surveys->count() - 3 }} więcej</small>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    <!-- Nagrania -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-video"></i> Nagrania ({{ $course->videos->count() }})
                            </h5>
                            <div>
                                @if($course->videos->isNotEmpty())
                                <button type="button" 
                                        class="btn btn-sm btn-primary" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#videoPlayerModal{{ $course->id }}">
                                    <i class="fas fa-play"></i> Odtwórz
                                </button>
                                @endif
                                <button type="button" 
                                        class="btn btn-sm btn-outline-secondary ms-1" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#videoModal{{ $course->id }}"
                                        title="Zarządzaj nagraniami">
                                    <i class="fas fa-cog"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="videosListPreview{{ $course->id }}">
                            @if($course->videos->count() > 0)
                                <ul class="list-group list-group-flush">
                                    @foreach($course->videos->take(3) as $video)
                                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                            <div>
                                                @if($video->platform === 'youtube')
                                                    <i class="fab fa-youtube text-danger me-2"></i>
                                                @else
                                                    <i class="fab fa-vimeo text-info me-2"></i>
                                                @endif
                                                {{ Str::limit($video->title ?: 'Nagranie ' . $loop->iteration, 40) }}
                                            </div>
                                            <span class="badge bg-light text-dark border">Nr {{ $video->order }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if($course->videos->count() > 3)
                                    <div class="text-center mt-2">
                                        <small class="text-muted">... i {{ $course->videos->count() - 3 }} więcej</small>
                                    </div>
                                @endif
                            @else
                                <p class="text-muted mb-0">Brak nagrań. Kliknij ikonkę ustawień, aby dodać.</p>
                            @endif
                            </div>
                        </div>
                    </div>

                    <!-- Materiały (linki do plików, np. Dysk Google) -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-folder-open {{ $course->fileLinks->count() > 0 ? 'text-primary' : 'text-secondary' }}"></i> Materiały ({{ $course->fileLinks->count() }})
                            </h5>
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#fileLinkModal{{ $course->id }}"
                                    title="Zarządzaj linkami do plików">
                                <i class="fas fa-cog"></i>
                            </button>
                        </div>
                        <div class="card-body">
                            <div id="fileLinksListPreview{{ $course->id }}">
                                @if($course->fileLinks->count() > 0)
                                    <ul class="list-group list-group-flush">
                                        @foreach($course->fileLinks->take(3) as $fl)
                                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                                <div>
                                                    <i class="fab fa-google-drive text-muted me-2"></i>
                                                    {{ Str::limit($fl->title ?: $fl->url, 42) }}
                                                </div>
                                                <span class="badge bg-light text-dark border">Nr {{ $fl->order }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    @if($course->fileLinks->count() > 3)
                                        <div class="text-center mt-2">
                                            <small class="text-muted">... i {{ $course->fileLinks->count() - 3 }} więcej</small>
                                        </div>
                                    @endif
                                @else
                                    <p class="text-muted mb-0">Brak linków. Kliknij ikonkę ustawień, aby dodać (np. link udostępniony z Dysku Google).</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Ankiety zewnętrzne (np. Google Forms) -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <i class="fas fa-clipboard-list {{ $course->surveyLinks->count() > 0 ? 'text-primary' : 'text-secondary' }}"></i> Ankiety ({{ $course->surveyLinks->count() }})
                            </h5>
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#surveyLinkModal{{ $course->id }}"
                                    title="Zarządzaj linkami do ankiet">
                                <i class="fas fa-cog"></i>
                            </button>
                        </div>
                        <div class="card-body">
                            <div id="surveyLinksListPreview{{ $course->id }}">
                                @if($course->surveyLinks->count() > 0)
                                    <ul class="list-group list-group-flush">
                                        @foreach($course->surveyLinks->take(3) as $sl)
                                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                                <div class="me-2">
                                                    <i class="{{ $sl->providerIconClass() }} me-2"></i>
                                                    {{ \Illuminate\Support\Str::limit($sl->title ?: $sl->url, 38) }}
                                                    @if(! $sl->isAvailableNow())
                                                        <span class="badge bg-warning text-dark ms-1" title="Ankieta nieaktywna lub poza oknem czasowym">
                                                            <i class="fas fa-clock"></i>
                                                        </span>
                                                    @endif
                                                </div>
                                                <span class="badge bg-light text-dark border">Nr {{ $sl->order }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                    @if($course->surveyLinks->count() > 3)
                                        <div class="text-center mt-2">
                                            <small class="text-muted">... i {{ $course->surveyLinks->count() - 3 }} więcej</small>
                                        </div>
                                    @endif
                                @else
                                    <p class="text-muted mb-0">Brak ankiet. Kliknij ikonkę ustawień, aby dodać link np. do Google Forms.</p>
                                @endif
                            </div>
                        </div>
                    </div>

                    @php
                        $defaultInstructorTrainingTestEmail = 'waldemar.grabowski@hostnet.pl';
                        $instructorEmailTrimmed = trim($course->instructor->email ?? '');
                    @endphp
                    <!-- Przesłanie linków prowadzącemu -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <button type="button"
                                    class="btn btn-outline-primary w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#instructorTrainingLinksModal">
                                <i class="fas fa-paper-plane me-1"></i> Prześlij linki prowadzącemu
                            </button>
                        </div>
                    </div>

                    <!-- Akcje -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Akcje</h5>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <div class="border rounded p-2 mb-1 text-start">
                                    <div class="small fw-semibold mb-1">Kalendarz zespołu (Google API)</div>

                                    @if(! $googleCalendarEnabled)
                                        <span class="badge bg-secondary mb-2">Wyłączone</span>
                                        <p class="small text-muted mb-0">
                                            Automatyczna synchronizacja jest wyłączona. Ustaw
                                            <code>GOOGLE_CALENDAR_ENABLED=true</code> w pliku <code>.env</code>
                                            oraz skonfiguruj kalendarz Google (Calendar ID i plik credentials).
                                        </p>
                                    @elseif(! $googleCalendarConfigured)
                                        <span class="badge bg-warning text-dark mb-2">Brak konfiguracji</span>
                                        <p class="small text-muted mb-0">
                                            Sync jest włączony w <code>.env</code>, ale brakuje
                                            <code>GOOGLE_CALENDAR_ID</code> lub
                                            <code>GOOGLE_CALENDAR_CREDENTIALS</code> (plik JSON musi być dostępny dla aplikacji).
                                        </p>
                                    @else
                                        <span class="badge {{ $course->googleCalendarSyncBadgeClass() }} mb-2">
                                            {{ $course->googleCalendarSyncStatusLabel() }}
                                        </span>
                                        @if($course->google_calendar_sync_status === \App\Models\Course::GOOGLE_CALENDAR_SYNC_ERROR && $course->google_calendar_sync_error)
                                            <div class="small text-danger mb-2">{{ $course->google_calendar_sync_error }}</div>
                                        @endif
                                        @if($course->google_calendar_html_link)
                                            <div class="mb-2">
                                                <a href="{{ $course->google_calendar_html_link }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="small">
                                                    Otwórz wydarzenie w Google Calendar
                                                </a>
                                            </div>
                                        @endif
                                        @if($course->google_calendar_synced_at)
                                            <div class="small text-muted mb-2">
                                                Ostatnia sync: {{ $course->google_calendar_synced_at->format('d.m.Y H:i') }}
                                            </div>
                                        @endif
                                        <form method="post" action="{{ route('courses.sync-google-calendar', $course->id) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-primary w-100">
                                                <i class="fas fa-sync-alt"></i> Synchronizuj ponownie
                                            </button>
                                        </form>
                                    @endif
                                </div>
                                @if($googleCalendarUrl = $course->googleCalendarUrl())
                                    <a href="{{ $googleCalendarUrl }}"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="btn btn-outline-secondary">
                                        <i class="fas fa-calendar-plus"></i> Dodaj do Google Calendar
                                    </a>
                                @endif
                                <a href="{{ route('courses.edit', $course->id) }}" class="btn btn-warning">
                                    <i class="fas fa-edit"></i> Edytuj szkolenie
                                </a>
                                @if($course->onlineDetails)
                                    <a href="{{ route('courses.live', $course->id) }}" class="btn btn-success">
                                        <i class="fas fa-broadcast-tower"></i> Panel live
                                    </a>
                                @endif
                                <a href="{{ route('participants.index', $course->id) }}" class="btn btn-info text-white">
                                    <i class="fas fa-users"></i> Uczestnicy ({{ $course->participants->count() }})
                                </a>
                                <a href="{{ route('surveys.import', $course->id) }}" class="btn btn-success">
                                    <i class="fas fa-file-import"></i> Importuj ankietę
                                </a>
                                <button type="button" class="btn btn-danger" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#deleteModal">
                                    <i class="fas fa-trash"></i> Usuń szkolenie
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal: treść wiadomości do prowadzącego --}}
    <div class="modal fade" id="instructorTrainingLinksModal" tabindex="-1" aria-labelledby="instructorTrainingLinksModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="instructorTrainingLinksModalLabel">
                        <i class="fas fa-paper-plane me-2"></i>Prześlij linki prowadzącemu
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Zamknij"></button>
                </div>
                <div class="modal-body">
                    <form id="formInstructorTrainingLinks" method="post" action="{{ route('courses.email-instructor-training-links', $course->id) }}">
                        @csrf
                        <label class="form-label fw-bold" for="instructorTrainingLinksBody">Treść wiadomości (możesz edytować przed wysłaniem)</label>
                        <textarea class="form-control font-monospace mb-3 @error('body') is-invalid @enderror"
                                  id="instructorTrainingLinksBody"
                                  name="body"
                                  rows="15"
                                  spellcheck="false">{{ old('body', $instructorLinksEmailBody ?? '') }}</textarea>
                        @error('body')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        <hr>
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold" for="instructorTrainingLinksInstructorEmail">E-mail prowadzącego</label>
                                <input type="email"
                                       class="form-control @error('instructor_email') is-invalid @enderror"
                                       id="instructorTrainingLinksInstructorEmail"
                                       name="instructor_email"
                                       value="{{ old('instructor_email', $instructorEmailTrimmed) }}"
                                       autocomplete="email"
                                       placeholder="adres@przykład.pl">
                                @error('instructor_email')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-bold" for="instructorTrainingLinksTestEmail">E-mail testowy</label>
                                <input type="email"
                                       class="form-control @error('test_email') is-invalid @enderror"
                                       id="instructorTrainingLinksTestEmail"
                                       name="test_email"
                                       value="{{ old('test_email', $defaultInstructorTrainingTestEmail) }}"
                                       autocomplete="email"
                                       placeholder="adres@przykład.pl">
                                @error('test_email')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" name="send_target" value="instructor" class="btn btn-primary">
                                <i class="fas fa-envelope me-1"></i>Prześlij e-mail do prowadzącego
                            </button>
                            <button type="submit" name="send_target" value="test" class="btn btn-outline-primary">
                                <i class="fas fa-flask me-1"></i>Prześlij e-mail testowy
                            </button>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zamknij</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal potwierdzenia usunięcia --}}
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteModalLabel">
                        <i class="bi bi-exclamation-triangle"></i> Potwierdzenie usunięcia
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Czy na pewno chcesz usunąć szkolenie <strong>#{{ $course->id }}</strong>?</p>
                    <div class="bg-light p-3 rounded">
                        <h6 class="mb-2">Szczegóły szkolenia:</h6>
                        <ul class="mb-0">
                            <li><strong>Tytuł:</strong> {!! $course->title !!}</li>
                            <li><strong>Instruktor:</strong> {{ $course->instructor ? $course->instructor->getFullTitleNameAttribute() : 'Brak instruktora' }}</li>
                            <li><strong>Data:</strong> {{ $course->start_date ? $course->start_date->format('d.m.Y H:i') : 'Brak daty' }}</li>
                            <li><strong>Uczestnicy:</strong> {{ $course->participants->count() }}</li>
                            <li><strong>Zaświadczenia:</strong> {{ $course->certificates->count() }}</li>
                        </ul>
                    </div>
                    <p class="text-muted mt-3">
                        <i class="bi bi-info-circle"></i>
                        Szkolenie zostanie przeniesione do kosza (soft delete) i będzie można je przywrócić.
                    </p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle"></i> Anuluj
                    </button>
                    <form action="{{ route('courses.destroy', $course->id) }}" 
                          method="POST" 
                          class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash"></i> Usuń szkolenie
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Modale usuwania wariantów cenowych (tylko gdy brak zamówień z tym wariantem) --}}
    @foreach($course->priceVariants as $variant)
        @php $variantOrderCountModal = (int) ($priceVariantOrderCounts[$variant->id] ?? 0); @endphp
        @if($variantOrderCountModal === 0)
        <div class="modal fade" id="deleteVariantModal{{ $variant->id }}" tabindex="-1" aria-labelledby="deleteVariantModalLabel{{ $variant->id }}" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="deleteVariantModalLabel{{ $variant->id }}">
                            <i class="bi bi-exclamation-triangle"></i> Potwierdzenie usunięcia
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Czy na pewno chcesz usunąć wariant cenowy <strong>"{{ $variant->name }}"</strong>?</p>
                        <div class="bg-light p-3 rounded">
                            <h6 class="mb-2">Szczegóły wariantu:</h6>
                            <ul class="mb-0">
                                <li><strong>Nazwa:</strong> {{ $variant->name }}</li>
                                <li><strong>Cena:</strong> {{ number_format($variant->price, 2, ',', ' ') }} PLN</li>
                                <li><strong>Status:</strong> {{ $variant->is_active ? 'Aktywny' : 'Nieaktywny' }}</li>
                            </ul>
                        </div>
                        <p class="text-muted mt-3">
                            <i class="bi bi-info-circle"></i>
                            Wariant cenowy zostanie przeniesiony do kosza (soft delete) i będzie można go przywrócić, o ile kurs istnieje w bazie danych.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle"></i> Anuluj
                        </button>
                        <form action="{{ route('courses.price-variants.destroy', [$course->id, $variant->id]) }}" 
                              method="POST" 
                              class="d-inline"
                              id="deleteVariantForm{{ $variant->id }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-trash"></i> Usuń wariant
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endif
    @endforeach

    {{-- Dezaktywacja / aktywacja gdy wariant występuje w zamówieniach --}}
    @foreach($course->priceVariants as $variant)
        @php $variantOrderCountModal = (int) ($priceVariantOrderCounts[$variant->id] ?? 0); @endphp
        @if($variantOrderCountModal > 0 && $variant->is_active)
        <div class="modal fade" id="deactivateVariantModal{{ $variant->id }}" tabindex="-1" aria-labelledby="deactivateVariantModalLabel{{ $variant->id }}" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-secondary text-white">
                        <h5 class="modal-title" id="deactivateVariantModalLabel{{ $variant->id }}">
                            <i class="bi bi-eye-slash"></i> Dezaktywacja wariantu
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Wariant <strong>"{{ $variant->name }}"</strong> jest powiązany z <strong>{{ $variantOrderCountModal }}</strong> {{ $variantOrderCountModal === 1 ? 'zamówieniem' : 'zamówieniami' }} — nie można go usunąć.</p>
                        <p class="mb-0">Możesz go <strong>dezaktywować</strong>: zniknie z wyboru na stronie publicznej (nowe zamówienia), a dane w istniejących zamówieniach pozostaną bez zmian.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anuluj</button>
                        <form action="{{ route('courses.price-variants.deactivate', [$course->id, $variant->id]) }}" method="POST" class="d-inline" id="deactivateVariantForm{{ $variant->id }}">
                            @csrf
                            <button type="submit" class="btn btn-secondary">
                                <i class="bi bi-eye-slash"></i> Dezaktywuj
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endif
        @if($variantOrderCountModal > 0 && ! $variant->is_active)
        <div class="modal fade" id="activateVariantModal{{ $variant->id }}" tabindex="-1" aria-labelledby="activateVariantModalLabel{{ $variant->id }}" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-success text-white">
                        <h5 class="modal-title" id="activateVariantModalLabel{{ $variant->id }}">
                            <i class="bi bi-eye"></i> Aktywacja wariantu
                        </h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Czy ponownie aktywować wariant <strong>"{{ $variant->name }}"</strong>? Będzie znów dostępny do wyboru przy składaniu zamówień na stronie.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anuluj</button>
                        <form action="{{ route('courses.price-variants.activate', [$course->id, $variant->id]) }}" method="POST" class="d-inline" id="activateVariantForm{{ $variant->id }}">
                            @csrf
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-eye"></i> Aktywuj
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        @endif
    @endforeach

    {{-- Modal zarządzania nagraniami --}}
    <div class="modal fade" id="videoModal{{ $course->id }}" tabindex="-1" aria-labelledby="videoModalLabel{{ $course->id }}" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="videoModalLabel{{ $course->id }}">
                        <i class="bi bi-camera-video me-2"></i>
                        Nagrania - {{ $course->title }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <!-- Lista istniejących nagrań -->
                    <div id="videosList{{ $course->id }}">
                        <div class="text-center py-3">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Ładowanie...</span>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <!-- Formularz dodawania nowego nagrania -->
                    <h6 class="mb-3">Dodaj nowe nagranie</h6>
                    <form id="videoForm{{ $course->id }}" class="needs-validation" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="video_url{{ $course->id }}" class="form-label">URL nagrania <span class="text-danger">*</span></label>
                            <input type="url" class="form-control" id="video_url{{ $course->id }}" name="video_url" required 
                                   placeholder="https://www.youtube.com/watch?v=... lub https://vimeo.com/...">
                            <div class="invalid-feedback">Proszę podać prawidłowy URL.</div>
                        </div>

                        <div class="mb-3">
                            <label for="platform{{ $course->id }}" class="form-label">Platforma <span class="text-danger">*</span></label>
                            <select class="form-select" id="platform{{ $course->id }}" name="platform" required>
                                <option value="">Wybierz platformę</option>
                                <option value="youtube">YouTube</option>
                                <option value="vimeo" selected>Vimeo</option>
                            </select>
                            <div class="invalid-feedback">Proszę wybrać platformę.</div>
                        </div>

                        <div class="mb-3">
                            <label for="title{{ $course->id }}" class="form-label">Tytuł (opcjonalnie)</label>
                            <input type="text" class="form-control" id="title{{ $course->id }}" name="title" 
                                   placeholder="Np. Nagranie z dnia 1">
                        </div>

                        <div class="mb-3">
                            <label for="order{{ $course->id }}" class="form-label">Kolejność</label>
                            <input type="number" class="form-control" id="order{{ $course->id }}" name="order" value="1" min="1">
                            <small class="form-text text-muted">Niższa liczba = wyższa kolejność</small>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i>
                                Dodaj nagranie
                            </button>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zamknij</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal zarządzania linkami do materiałów --}}
    <div class="modal fade" id="fileLinkModal{{ $course->id }}" tabindex="-1" aria-labelledby="fileLinkModalLabel{{ $course->id }}" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="fileLinkModalLabel{{ $course->id }}">
                        <i class="bi bi-link-45deg me-2"></i>
                        Materiały do pobrania (pliki) — {{ $course->title }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">Wklej adres udostępniony z Dysku Google lub inny publiczny link HTTPS do folderu lub pliku.</p>
                    <div id="fileLinksList{{ $course->id }}">
                        <div class="text-center py-3">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Ładowanie...</span>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <h6 class="mb-3">Dodaj nowy link</h6>
                    <form id="fileLinkForm{{ $course->id }}" class="needs-validation" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="file_link_url{{ $course->id }}" class="form-label">URL <span class="text-danger">*</span></label>
                            <input type="url" class="form-control" id="file_link_url{{ $course->id }}" name="url" required
                                   placeholder="https://drive.google.com/drive/folders/...">
                            <div class="invalid-feedback">Podaj prawidłowy adres URL (https).</div>
                        </div>
                        <div class="mb-3">
                            <label for="file_link_title{{ $course->id }}" class="form-label">Opis / tytuł (opcjonalnie)</label>
                            <input type="text" class="form-control" id="file_link_title{{ $course->id }}" name="title"
                                   placeholder="Np. Slajdy z pierwszego dnia">
                        </div>
                        <div class="mb-3">
                            <label for="file_link_order{{ $course->id }}" class="form-label">Kolejność</label>
                            <input type="number" class="form-control" id="file_link_order{{ $course->id }}" name="order" value="1" min="0">
                            <small class="form-text text-muted">Niższa liczba = wyżej na liście</small>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i>
                                Dodaj link
                            </button>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zamknij</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal zarządzania linkami do ankiet zewnętrznych --}}
    <div class="modal fade" id="surveyLinkModal{{ $course->id }}" tabindex="-1" aria-labelledby="surveyLinkModalLabel{{ $course->id }}" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="surveyLinkModalLabel{{ $course->id }}">
                        <i class="fas fa-clipboard-list me-2"></i>
                        Ankiety — {{ $course->title }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small">
                        Wybierz <strong>ankietę natywną</strong> (formularz na pnedu.pl) albo <strong>zewnętrzną</strong> (Google Forms itd.).
                        Uczestnik zawsze dostaje link bramki <code>pnedu.pl/ankieta/…</code>.
                        Domyślne ustawienia: <a href="{{ route('settings.surveys.edit') }}" target="_blank">Ustawienia → Ankiety</a>.
                    </p>
                    <div id="surveyLinksList{{ $course->id }}">
                        <div class="text-center py-3">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Ładowanie...</span>
                            </div>
                        </div>
                    </div>
                    <hr>
                    <h6 class="mb-3">Dodaj nową ankietę</h6>
                    <form id="surveyLinkForm{{ $course->id }}" class="needs-validation" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label class="form-label d-block">Kanał</label>
                            <div class="btn-group" role="group">
                                <input type="radio" class="btn-check" name="channel" id="survey_link_channel_native{{ $course->id }}" value="native" checked autocomplete="off"
                                       onchange="window.toggleSurveyLinkChannelFields{{ $course->id }}('native')">
                                <label class="btn btn-outline-primary" for="survey_link_channel_native{{ $course->id }}">Natywna (pnedu.pl)</label>
                                <input type="radio" class="btn-check" name="channel" id="survey_link_channel_external{{ $course->id }}" value="external" autocomplete="off"
                                       onchange="window.toggleSurveyLinkChannelFields{{ $course->id }}('external')">
                                <label class="btn btn-outline-secondary" for="survey_link_channel_external{{ $course->id }}">Zewnętrzna (Google…)</label>
                            </div>
                        </div>
                        <div class="mb-3" id="survey_link_url_wrap{{ $course->id }}" style="display:none;">
                            <label for="survey_link_url{{ $course->id }}" class="form-label">URL ankiety <span class="text-danger">*</span></label>
                            <input type="url" class="form-control" id="survey_link_url{{ $course->id }}" name="url"
                                   placeholder="https://docs.google.com/forms/d/e/.../viewform">
                            <div class="invalid-feedback">Podaj prawidłowy adres URL (https).</div>
                        </div>
                        <div class="mb-3" id="survey_link_template_wrap{{ $course->id }}">
                            <label for="survey_link_template{{ $course->id }}" class="form-label">Szablon pytań</label>
                            <select class="form-select" id="survey_link_template{{ $course->id }}" name="survey_template_id">
                                <option value="">— domyślny —</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="survey_link_title{{ $course->id }}" class="form-label">Tytuł / opis</label>
                            <input type="text" class="form-control" id="survey_link_title{{ $course->id }}" name="title"
                                   placeholder="ANKIETA: Tytuł szkolenia (RRRR-MM-DD)" maxlength="255">
                            <small class="form-text text-muted">Domyślnie uzupełniany wzorcem — możesz zmienić przed zapisem.</small>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="survey_link_opens_at{{ $course->id }}" class="form-label">Otwarcie (opcjonalnie)</label>
                                <input type="datetime-local" class="form-control" id="survey_link_opens_at{{ $course->id }}" name="opens_at">
                                <small class="form-text text-muted">Puste + tryb auto w ustawieniach = po końcu szkolenia</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="survey_link_closes_at{{ $course->id }}" class="form-label">Zamknięcie (opcjonalnie)</label>
                                <input type="datetime-local" class="form-control" id="survey_link_closes_at{{ $course->id }}" name="closes_at">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="survey_link_order{{ $course->id }}" class="form-label">Kolejność</label>
                                <input type="number" class="form-control" id="survey_link_order{{ $course->id }}" name="order" value="1" min="0">
                            </div>
                            <div class="col-md-4 mb-3 d-flex align-items-end">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="survey_link_is_active{{ $course->id }}" name="is_active" value="1" checked>
                                    <label class="form-check-label" for="survey_link_is_active{{ $course->id }}">Aktywna</label>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3 d-flex align-items-end">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="survey_link_is_anonymous{{ $course->id }}" name="is_anonymous" value="1" checked>
                                    <label class="form-check-label" for="survey_link_is_anonymous{{ $course->id }}">Anonimowa</label>
                                </div>
                            </div>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="survey_link_allow_multiple{{ $course->id }}" name="allow_multiple_responses" value="1">
                            <label class="form-check-label" for="survey_link_allow_multiple{{ $course->id }}">
                                Zezwalaj na wielokrotne wypełnienie tej ankiety
                            </label>
                            <div class="form-text">Domyślna wartość z ustawień Ankiety; możesz zmienić tylko dla tej ankiety.</div>
                        </div>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i>
                                Dodaj ankietę
                            </button>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zamknij</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal edycji ankiety zewnętrznej --}}
    <div class="modal fade" id="surveyLinkEditModal{{ $course->id }}" tabindex="-1" aria-labelledby="surveyLinkEditModalLabel{{ $course->id }}" aria-hidden="true"
         data-bs-backdrop="static" data-bs-keyboard="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="surveyLinkEditModalLabel{{ $course->id }}">
                        <i class="bi bi-pencil-square me-2"></i>
                        Edycja ankiety
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="surveyLinkEditForm{{ $course->id }}" class="needs-validation" novalidate>
                        @csrf
                        <input type="hidden" name="_method" value="PUT">
                        <input type="hidden" id="survey_link_edit_id{{ $course->id }}" value="">
                        <div class="mb-3">
                            <label class="form-label d-block">Kanał</label>
                            <div class="btn-group" role="group">
                                <input type="radio" class="btn-check" name="channel" id="survey_link_edit_channel_native{{ $course->id }}" value="native" autocomplete="off"
                                       onchange="window.toggleSurveyLinkEditChannelFields{{ $course->id }}('native')">
                                <label class="btn btn-outline-primary" for="survey_link_edit_channel_native{{ $course->id }}">Natywna</label>
                                <input type="radio" class="btn-check" name="channel" id="survey_link_edit_channel_external{{ $course->id }}" value="external" autocomplete="off"
                                       onchange="window.toggleSurveyLinkEditChannelFields{{ $course->id }}('external')">
                                <label class="btn btn-outline-secondary" for="survey_link_edit_channel_external{{ $course->id }}">Zewnętrzna</label>
                            </div>
                        </div>
                        <div class="mb-3" id="survey_link_edit_url_wrap{{ $course->id }}">
                            <label for="survey_link_edit_url{{ $course->id }}" class="form-label">URL ankiety <span class="text-danger">*</span></label>
                            <input type="url" class="form-control" id="survey_link_edit_url{{ $course->id }}" name="url" placeholder="https://...">
                            <div class="invalid-feedback">Podaj prawidłowy adres URL (https).</div>
                        </div>
                        <div class="mb-3" id="survey_link_edit_template_wrap{{ $course->id }}" style="display:none;">
                            <label for="survey_link_edit_template{{ $course->id }}" class="form-label">Szablon pytań</label>
                            <select class="form-select" id="survey_link_edit_template{{ $course->id }}" name="survey_template_id">
                                <option value="">— domyślny —</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="survey_link_edit_title{{ $course->id }}" class="form-label">Tytuł / opis</label>
                            <input type="text" class="form-control" id="survey_link_edit_title{{ $course->id }}" name="title"
                                   placeholder="ANKIETA: Tytuł szkolenia (RRRR-MM-DD)" maxlength="255">
                            <small class="form-text text-muted">Możesz zmienić tytuł — przy ankiecie natywnej zaktualizuje też Survey.</small>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="survey_link_edit_opens_at{{ $course->id }}" class="form-label">Otwarcie (opcjonalnie)</label>
                                <input type="datetime-local" class="form-control" id="survey_link_edit_opens_at{{ $course->id }}" name="opens_at">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="survey_link_edit_closes_at{{ $course->id }}" class="form-label">Zamknięcie (opcjonalnie)</label>
                                <input type="datetime-local" class="form-control" id="survey_link_edit_closes_at{{ $course->id }}" name="closes_at">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="survey_link_edit_order{{ $course->id }}" class="form-label">Kolejność</label>
                                <input type="number" class="form-control" id="survey_link_edit_order{{ $course->id }}" name="order" min="0" value="1">
                            </div>
                            <div class="col-md-4 mb-3 d-flex align-items-end">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="survey_link_edit_is_active{{ $course->id }}" name="is_active" value="1" checked>
                                    <label class="form-check-label" for="survey_link_edit_is_active{{ $course->id }}">Aktywna</label>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3 d-flex align-items-end">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="survey_link_edit_is_anonymous{{ $course->id }}" name="is_anonymous" value="1" checked>
                                    <label class="form-check-label" for="survey_link_edit_is_anonymous{{ $course->id }}">Anonimowa</label>
                                </div>
                            </div>
                        </div>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="survey_link_edit_allow_multiple{{ $course->id }}" name="allow_multiple_responses" value="1">
                            <label class="form-check-label" for="survey_link_edit_allow_multiple{{ $course->id }}">
                                Zezwalaj na wielokrotne wypełnienie tej ankiety
                            </label>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check-lg me-1"></i>
                                Zapisz zmiany
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Anuluj</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal odtwarzania nagrań --}}
    @if(isset($course->videos) && $course->videos->isNotEmpty())
    <div class="modal fade" id="videoPlayerModal{{ $course->id }}" tabindex="-1" aria-labelledby="videoPlayerModalLabel{{ $course->id }}" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="flex-grow-1">
                        <h5 class="modal-title mb-1" id="videoPlayerModalLabel{{ $course->id }}">
                            <i class="bi bi-display me-2"></i>
                            Nagrania - {{ strip_tags(html_entity_decode($course->title, ENT_QUOTES | ENT_HTML5, 'UTF-8')) }}
                        </h5>
                        <div class="text-muted small">
                            @if($course->start_date)
                                <i class="bi bi-calendar-event me-1"></i>
                                {{ $course->start_date->format('d.m.Y') }}
                                @if($course->start_date->format('H:i') !== '00:00')
                                    <i class="bi bi-clock me-1 ms-2"></i>
                                    {{ $course->start_date->format('H:i') }}
                                @endif
                            @endif
                            @if($course->instructor)
                                <span class="ms-2">
                                    <i class="bi bi-person me-1"></i>
                                    {{ $course->instructor->first_name }} {{ $course->instructor->last_name }}
                                </span>
                            @endif
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        @foreach($course->videos ?? [] as $video)
                        <div class="col-md-6 mb-4">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="mb-0">
                                        @if($video->platform === 'youtube')
                                            <i class="bi bi-youtube text-danger me-2"></i>
                                        @else
                                            <i class="bi bi-vimeo text-info me-2"></i>
                                        @endif
                                        {{ strip_tags(html_entity_decode($video->title ?: 'Nagranie ' . $loop->iteration, ENT_QUOTES | ENT_HTML5, 'UTF-8')) }}
                                    </h6>
                                </div>
                                <div class="card-body p-0">
                                    <div class="ratio ratio-16x9">
                                        <iframe 
                                            data-src="{{ $video->getEmbedUrl() }}" 
                                            src="" 
                                            frameborder="0" 
                                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" 
                                            allowfullscreen
                                            referrerpolicy="strict-origin-when-cross-origin"
                                            loading="lazy">
                                        </iframe>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zamknij</button>
                </div>
            </div>
        </div>
    </div>
    @endif

    <script>
        // Obsługa usuwania wariantów przez AJAX
        document.addEventListener('DOMContentLoaded', function() {
            document.addEventListener('hidden.bs.modal', function () {
                requestAnimationFrame(function () {
                    if (document.querySelector('.modal.show')) {
                        return;
                    }
                    document.querySelectorAll('.modal-backdrop').forEach(function (el) { el.remove(); });
                    document.body.classList.remove('modal-open');
                    document.body.style.removeProperty('overflow');
                    document.body.style.removeProperty('padding-right');
                });
            });

            @foreach($course->priceVariants as $variant)
                const form{{ $variant->id }} = document.getElementById('deleteVariantForm{{ $variant->id }}');
                if (form{{ $variant->id }}) {
                    form{{ $variant->id }}.addEventListener('submit', function(e) {
                        e.preventDefault();

                        const formEl = form{{ $variant->id }};
                        const csrfMeta = document.querySelector('meta[name="csrf-token"]');

                        fetch(formEl.action, {
                            method: 'POST',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest',
                                'Accept': 'application/json',
                                ...(csrfMeta ? { 'X-CSRF-TOKEN': csrfMeta.getAttribute('content') } : {}),
                            },
                            body: new FormData(formEl),
                        })
                        .then(async function(response) {
                            const data = await response.json().catch(function() { return {}; });
                            if (response.ok && data.success) {
                                const modal = bootstrap.Modal.getInstance(document.getElementById('deleteVariantModal{{ $variant->id }}'));
                                if (modal) {
                                    modal.hide();
                                }
                                window.location.reload();
                                return;
                            }
                            const msg = data.error
                                || data.message
                                || (data.errors && typeof data.errors === 'object'
                                    ? Object.values(data.errors).flat().join(' ')
                                    : null)
                                || 'Nie udało się usunąć wariantu cenowego.';
                            alert('Błąd: ' + msg);
                        })
                        .catch(function(error) {
                            console.error('Error:', error);
                            alert('Wystąpił błąd podczas usuwania wariantu cenowego.');
                        });
                    });
                }
            @endforeach

            @foreach($course->priceVariants as $variant)
                (function() {
                    const dForm = document.getElementById('deactivateVariantForm{{ $variant->id }}');
                    if (dForm) {
                        dForm.addEventListener('submit', function(e) {
                            e.preventDefault();
                            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                            fetch(dForm.action, {
                                method: 'POST',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                    ...(csrfMeta ? { 'X-CSRF-TOKEN': csrfMeta.getAttribute('content') } : {}),
                                },
                                body: new FormData(dForm),
                            })
                            .then(async function(response) {
                                const data = await response.json().catch(function() { return {}; });
                                if (response.ok && data.success) {
                                    const modal = bootstrap.Modal.getInstance(document.getElementById('deactivateVariantModal{{ $variant->id }}'));
                                    if (modal) {
                                        modal.hide();
                                    }
                                    window.location.reload();
                                    return;
                                }
                                const msg = data.error || data.message || 'Nie udało się dezaktywować wariantu.';
                                alert('Błąd: ' + msg);
                            })
                            .catch(function(error) {
                                console.error('Error:', error);
                                alert('Wystąpił błąd podczas dezaktywacji wariantu.');
                            });
                        });
                    }
                    const aForm = document.getElementById('activateVariantForm{{ $variant->id }}');
                    if (aForm) {
                        aForm.addEventListener('submit', function(e) {
                            e.preventDefault();
                            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                            fetch(aForm.action, {
                                method: 'POST',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest',
                                    'Accept': 'application/json',
                                    ...(csrfMeta ? { 'X-CSRF-TOKEN': csrfMeta.getAttribute('content') } : {}),
                                },
                                body: new FormData(aForm),
                            })
                            .then(async function(response) {
                                const data = await response.json().catch(function() { return {}; });
                                if (response.ok && data.success) {
                                    const modal = bootstrap.Modal.getInstance(document.getElementById('activateVariantModal{{ $variant->id }}'));
                                    if (modal) {
                                        modal.hide();
                                    }
                                    window.location.reload();
                                    return;
                                }
                                const msg = data.error || data.message || 'Nie udało się aktywować wariantu.';
                                alert('Błąd: ' + msg);
                            })
                            .catch(function(error) {
                                console.error('Error:', error);
                                alert('Wystąpił błąd podczas aktywacji wariantu.');
                            });
                        });
                    }
                })();
            @endforeach

            // ---------- Obsługa wideo ----------
            const modal{{ $course->id }} = document.getElementById('videoModal{{ $course->id }}');
            if (modal{{ $course->id }}) {
                modal{{ $course->id }}.addEventListener('show.bs.modal', function() {
                    loadVideos{{ $course->id }}();
                });
            }

            // Obsługa modala z odtwarzaniem wideo - zatrzymywanie przy zamykaniu
            @if(isset($course->videos) && $course->videos->isNotEmpty())
            setupVideoPlayerModal{{ $course->id }}();
            @endif

            const fileLinkModalEl{{ $course->id }} = document.getElementById('fileLinkModal{{ $course->id }}');
            if (fileLinkModalEl{{ $course->id }}) {
                fileLinkModalEl{{ $course->id }}.addEventListener('show.bs.modal', function() {
                    loadFileLinks{{ $course->id }}();
                });
            }

            const surveyLinkModalEl{{ $course->id }} = document.getElementById('surveyLinkModal{{ $course->id }}');
            if (surveyLinkModalEl{{ $course->id }}) {
                surveyLinkModalEl{{ $course->id }}.addEventListener('show.bs.modal', function() {
                    loadSurveyLinks{{ $course->id }}();
                });
            }
        });

        // Funkcja ładowania nagrań
        function loadVideos{{ $course->id }}() {
            fetch('{{ route('courses.videos.index', $course->id) }}')
                .then(response => response.json())
                .then(data => {
                    const videosList = document.getElementById('videosList{{ $course->id }}');
                    const orderInput = document.getElementById('order{{ $course->id }}');

                    if (data.success && data.videos.length > 0) {
                        let html = '<div class="list-group mb-3">';
                        
                        // Ustaw sugerowaną kolejność (liczba nagrań + 1)
                        if (orderInput) {
                            orderInput.value = data.videos.length + 1;
                        }

                        data.videos.forEach(video => {
                            const platformIcon = video.platform === 'youtube' ? 'bi-youtube text-danger' : 'bi-vimeo text-info';
                            html += `
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div class="flex-grow-1">
                                        <i class="bi ${platformIcon} me-2"></i>
                                        <strong>${video.title || 'Brak tytułu'}</strong>
                                        <br>
                                        <small class="text-muted">${video.video_url}</small>
                                        <span class="badge bg-light text-dark border ms-2">Nr ${video.order}</span>
                                    </div>
                                    <div>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteVideo{{ $course->id }}(${video.id})">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            `;
                        });
                        html += '</div>';
                        videosList.innerHTML = html;
                    } else {
                        videosList.innerHTML = '<p class="text-muted text-center">Brak nagrań. Dodaj pierwsze nagranie używając formularza poniżej.</p>';
                        
                        // Ustaw sugerowaną kolejność na 1, jeśli brak nagrań
                        if (orderInput) {
                            orderInput.value = 1;
                        }
                    }
                })
                .catch(error => {
                    console.error('Błąd:', error);
                    document.getElementById('videosList{{ $course->id }}').innerHTML = '<div class="alert alert-danger">Nie udało się załadować nagrań.</div>';
                });
        }

        // Obsługa formularza dodawania nagrania
        const form{{ $course->id }} = document.getElementById('videoForm{{ $course->id }}');
        if (form{{ $course->id }}) {
            form{{ $course->id }}.addEventListener('submit', function(e) {
                e.preventDefault();
                
                if (!form{{ $course->id }}.checkValidity()) {
                    form{{ $course->id }}.classList.add('was-validated');
                    return;
                }

                const formData = new FormData(form{{ $course->id }});
                
                fetch('{{ route('courses.videos.store', $course->id) }}', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        form{{ $course->id }}.reset();
                        form{{ $course->id }}.classList.remove('was-validated');
                        loadVideos{{ $course->id }}();
                        
                        // Przeładuj stronę aby zaktualizować listę w widoku (prościej niż manipulować DOM w tym przypadku)
                        // window.location.reload(); 
                        // Zamiast przeładowywać, możemy po prostu wyświetlić komunikat, bo lista w modalu się odświeża.
                        // Ale jeśli chcemy zaktualizować listę w widoku głównym, to refresh jest najpewniejszy.
                        // Jednak użytkownik może chcieć dodać więcej nagrań.
                        
                        // Pokaż komunikat sukcesu
                        const alert = document.createElement('div');
                        alert.className = 'alert alert-success alert-dismissible fade show';
                        alert.innerHTML = `
                            ${data.message}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        `;
                        form{{ $course->id }}.parentElement.insertBefore(alert, form{{ $course->id }});
                        setTimeout(() => {
                             alert.remove();
                             window.location.reload(); // Odśwież stronę po 1.5s aby pokazać zmiany w widoku
                        }, 1500);
                    } else {
                        alert('Błąd: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Błąd:', error);
                    alert('Wystąpił błąd podczas dodawania nagrania.');
                });
            });
        }

        // Funkcja usuwania nagrania
        window.deleteVideo{{ $course->id }} = function(videoId) {
            if (!confirm('Czy na pewno chcesz usunąć to nagranie?')) {
                return;
            }

            fetch('{{ route('courses.videos.destroy', [$course->id, ':videoId']) }}'.replace(':videoId', videoId), {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadVideos{{ $course->id }}();
                    // Odśwież stronę po krótkim czasie
                    setTimeout(() => window.location.reload(), 1000);
                } else {
                    alert('Błąd: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Błąd:', error);
                alert('Wystąpił błąd podczas usuwania nagrania.');
            });
        };

        function loadFileLinks{{ $course->id }}() {
            fetch('{{ route('courses.file-links.index', $course->id) }}')
                .then(response => response.json())
                .then(data => {
                    const listEl = document.getElementById('fileLinksList{{ $course->id }}');
                    const orderInput = document.getElementById('file_link_order{{ $course->id }}');
                    if (!listEl) return;

                    if (data.success && data.file_links && data.file_links.length > 0) {
                        if (orderInput) {
                            orderInput.value = data.file_links.length + 1;
                        }
                        let html = '<div class="list-group mb-3">';
                        data.file_links.forEach(link => {
                            const escAttr = (s) => String(s).replace(/&/g, '&amp;').replace(/"/g, '&quot;');
                            const escHtml = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
                            const title = escHtml(link.title || '');
                            const urlRaw = link.url || '';
                            const urlHref = escAttr(urlRaw);
                            const urlText = escHtml(urlRaw);
                            html += `
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div class="flex-grow-1 me-2">
                                        <strong>${title || 'Bez tytułu'}</strong>
                                        <br><small class="text-break"><a href="${urlHref}" target="_blank" rel="noopener noreferrer" class="text-muted">${urlText}</a></small>
                                        <span class="badge bg-light text-dark border ms-2">Nr ${link.order}</span>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteFileLink{{ $course->id }}(${link.id})">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>`;
                        });
                        html += '</div>';
                        listEl.innerHTML = html;
                    } else {
                        listEl.innerHTML = '<p class="text-muted text-center">Brak linków. Dodaj pierwszy poniżej.</p>';
                        if (orderInput) {
                            orderInput.value = 1;
                        }
                    }
                })
                .catch(() => {
                    const listEl = document.getElementById('fileLinksList{{ $course->id }}');
                    if (listEl) {
                        listEl.innerHTML = '<div class="alert alert-danger">Nie udało się załadować listy linków.</div>';
                    }
                });
        }

        const fileLinkForm{{ $course->id }} = document.getElementById('fileLinkForm{{ $course->id }}');
        if (fileLinkForm{{ $course->id }}) {
            fileLinkForm{{ $course->id }}.addEventListener('submit', function(e) {
                e.preventDefault();
                if (!fileLinkForm{{ $course->id }}.checkValidity()) {
                    fileLinkForm{{ $course->id }}.classList.add('was-validated');
                    return;
                }
                const fd = new FormData(fileLinkForm{{ $course->id }});
                fetch('{{ route('courses.file-links.store', $course->id) }}', {
                    method: 'POST',
                    body: fd,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        fileLinkForm{{ $course->id }}.reset();
                        fileLinkForm{{ $course->id }}.classList.remove('was-validated');
                        loadFileLinks{{ $course->id }}();
                        const alert = document.createElement('div');
                        alert.className = 'alert alert-success alert-dismissible fade show';
                        alert.innerHTML = data.message + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                        fileLinkForm{{ $course->id }}.parentElement.insertBefore(alert, fileLinkForm{{ $course->id }});
                        setTimeout(() => {
                            alert.remove();
                            window.location.reload();
                        }, 1200);
                    } else {
                        alert('Błąd: ' + (data.message || 'Walidacja'));
                    }
                })
                .catch(() => alert('Wystąpił błąd podczas dodawania linku.'));
            });
        }

        window.deleteFileLink{{ $course->id }} = function(linkId) {
            if (!confirm('Czy na pewno chcesz usunąć ten link?')) {
                return;
            }
            fetch('{{ route('courses.file-links.destroy', [$course->id, ':fileLinkId']) }}'.replace(':fileLinkId', linkId), {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadFileLinks{{ $course->id }}();
                    setTimeout(() => window.location.reload(), 800);
                } else {
                    alert('Błąd: ' + data.message);
                }
            })
            .catch(() => alert('Wystąpił błąd podczas usuwania linku.'));
        };

        // ---------- Obsługa linków / ankiet (native + external) ----------
        window.toggleSurveyLinkChannelFields{{ $course->id }} = function(channel) {
            const urlWrap = document.getElementById('survey_link_url_wrap{{ $course->id }}');
            const urlInput = document.getElementById('survey_link_url{{ $course->id }}');
            const tplWrap = document.getElementById('survey_link_template_wrap{{ $course->id }}');
            const isNative = channel === 'native';
            if (urlWrap) urlWrap.style.display = isNative ? 'none' : '';
            if (tplWrap) tplWrap.style.display = isNative ? '' : 'none';
            if (urlInput) {
                urlInput.required = !isNative;
                if (isNative) urlInput.value = '';
            }
        };

        window.toggleSurveyLinkEditChannelFields{{ $course->id }} = function(channel) {
            const urlWrap = document.getElementById('survey_link_edit_url_wrap{{ $course->id }}');
            const urlInput = document.getElementById('survey_link_edit_url{{ $course->id }}');
            const tplWrap = document.getElementById('survey_link_edit_template_wrap{{ $course->id }}');
            const isNative = channel === 'native';
            if (urlWrap) urlWrap.style.display = isNative ? 'none' : '';
            if (tplWrap) tplWrap.style.display = isNative ? '' : 'none';
            if (urlInput) {
                urlInput.required = !isNative;
            }
        };

        function fillSurveyTemplateSelects{{ $course->id }}(templates, defaults) {
            ['survey_link_template{{ $course->id }}', 'survey_link_edit_template{{ $course->id }}'].forEach(function(id) {
                const sel = document.getElementById(id);
                if (!sel) return;
                const current = sel.value;
                sel.innerHTML = '<option value="">— domyślny —</option>';
                (templates || []).forEach(function(t) {
                    const opt = document.createElement('option');
                    opt.value = String(t.id);
                    opt.textContent = t.name + (t.is_default ? ' (domyślny)' : '');
                    sel.appendChild(opt);
                });
                if (current) sel.value = current;
                else if (defaults && defaults.default_template_id) sel.value = String(defaults.default_template_id);
            });
        }

        function loadSurveyLinks{{ $course->id }}() {
            fetch('{{ route('courses.survey-links.index', $course->id) }}')
                .then(response => response.json())
                .then(data => {
                    const listEl = document.getElementById('surveyLinksList{{ $course->id }}');
                    const orderInput = document.getElementById('survey_link_order{{ $course->id }}');
                    if (!listEl) return;

                    window.courseSurveyLinksCache{{ $course->id }} = [];
                    if (data.success && data.survey_links) {
                        window.courseSurveyLinksCache{{ $course->id }} = data.survey_links;
                    }
                    if (data.templates) {
                        fillSurveyTemplateSelects{{ $course->id }}(data.templates, data.defaults || {});
                    }
                    if (data.defaults) {
                        window.surveyLinkDefaults{{ $course->id }} = data.defaults;
                        const anon = document.getElementById('survey_link_is_anonymous{{ $course->id }}');
                        if (anon && typeof data.defaults.is_anonymous === 'boolean') {
                            anon.checked = !!data.defaults.is_anonymous;
                        }
                        const multi = document.getElementById('survey_link_allow_multiple{{ $course->id }}');
                        if (multi && typeof data.defaults.allow_multiple_responses === 'boolean') {
                            multi.checked = !!data.defaults.allow_multiple_responses;
                        }
                        const ch = data.defaults.channel === 'external' ? 'external' : 'native';
                        const radio = document.getElementById(ch === 'native' ? 'survey_link_channel_native{{ $course->id }}' : 'survey_link_channel_external{{ $course->id }}');
                        if (radio) {
                            radio.checked = true;
                            window.toggleSurveyLinkChannelFields{{ $course->id }}(ch);
                        }
                        const titleInput = document.getElementById('survey_link_title{{ $course->id }}');
                        if (titleInput && data.defaults.suggested_title) {
                            titleInput.value = data.defaults.suggested_title;
                        }
                    } else {
                        window.toggleSurveyLinkChannelFields{{ $course->id }}('native');
                    }

                    if (data.success && data.survey_links && data.survey_links.length > 0) {
                        if (orderInput) {
                            orderInput.value = data.survey_links.length + 1;
                        }
                        const escAttr = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;');
                        const escHtml = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
                        const fmt = (iso) => {
                            if (!iso) return '';
                            const d = new Date(iso);
                            if (isNaN(d.getTime())) return '';
                            const pad = n => String(n).padStart(2, '0');
                            return `${pad(d.getDate())}.${pad(d.getMonth()+1)}.${d.getFullYear()} ${pad(d.getHours())}:${pad(d.getMinutes())}`;
                        };

                        let html = '<div class="list-group mb-3">';
                        data.survey_links.forEach(link => {
                            const title = escHtml(link.title || '');
                            const urlHref = escAttr(link.url || '');
                            const urlText = escHtml(link.url || '');
                            const providerLabel = escHtml(link.provider_label || '');
                            const providerIcon = escAttr(link.provider_icon || 'fas fa-clipboard-list text-secondary');
                            const gateHref = escAttr(link.participant_facing_url || '');
                            const gateText = escHtml(link.participant_facing_url || '');
                            const isNative = link.channel === 'native';

                            let badges = `<span class="badge bg-light text-dark border ms-2">Nr ${link.order}</span>`;
                            badges += isNative
                                ? '<span class="badge bg-primary ms-1">Natywna</span>'
                                : '<span class="badge bg-info text-dark ms-1">Zewnętrzna</span>';
                            badges += link.is_anonymous
                                ? '<span class="badge bg-light text-dark border ms-1">Anonimowa</span>'
                                : '<span class="badge bg-light text-dark border ms-1">Z tożsamością</span>';
                            badges += link.is_active
                                ? '<span class="badge bg-success ms-1">Aktywna</span>'
                                : '<span class="badge bg-secondary ms-1">Wyłączona</span>';
                            if (!link.is_available_now && link.is_active) {
                                badges += '<span class="badge bg-warning text-dark ms-1" title="Poza oknem czasowym"><i class="fas fa-clock"></i></span>';
                            }

                            let timing = '';
                            if (link.opens_at || link.closes_at) {
                                timing = '<br><small class="text-muted">';
                                if (link.opens_at) timing += `<i class="fas fa-play me-1"></i>${fmt(link.opens_at)}`;
                                if (link.opens_at && link.closes_at) timing += ' &nbsp;–&nbsp; ';
                                if (link.closes_at) timing += `<i class="fas fa-stop me-1"></i>${fmt(link.closes_at)}`;
                                timing += '</small>';
                            }

                            const urlLine = (!isNative && urlHref)
                                ? `<small class="text-break"><a href="${urlHref}" target="_blank" rel="noopener noreferrer" class="text-muted">${urlText}</a></small>`
                                : (isNative ? '<small class="text-muted">Formularz na pnedu.pl</small>' : '');

                            html += `
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div class="flex-grow-1 me-2">
                                        <div>
                                            <i class="${providerIcon} me-1"></i>
                                            <strong>${title || 'Bez tytułu'}</strong>
                                            <small class="text-muted ms-1">(${providerLabel})</small>
                                        </div>
                                        ${urlLine}
                                        ${gateHref ? `<br><small class="text-primary text-break"><i class="fas fa-user-check me-1"></i>Uczestnik (pnedu): <a href="${gateHref}" target="_blank" rel="noopener noreferrer">${gateText}</a></small>` : ''}
                                        ${timing}
                                        <div class="mt-1">${badges}</div>
                                    </div>
                                    <div class="d-flex flex-column gap-1 align-items-end flex-shrink-0">
                                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.openSurveyLinkEditModal{{ $course->id }}(${link.id})" title="Edytuj">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteSurveyLink{{ $course->id }}(${link.id})" title="Usuń">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </div>
                                </div>`;
                        });
                        html += '</div>';
                        listEl.innerHTML = html;
                    } else {
                        listEl.innerHTML = '<p class="text-muted text-center">Brak ankiet. Dodaj pierwszą poniżej.</p>';
                        if (orderInput) {
                            orderInput.value = 1;
                        }
                    }
                })
                .catch(() => {
                    const listEl = document.getElementById('surveyLinksList{{ $course->id }}');
                    if (listEl) {
                        listEl.innerHTML = '<div class="alert alert-danger">Nie udało się załadować listy ankiet.</div>';
                    }
                });
        }

        const surveyLinkForm{{ $course->id }} = document.getElementById('surveyLinkForm{{ $course->id }}');
        if (surveyLinkForm{{ $course->id }}) {
            surveyLinkForm{{ $course->id }}.addEventListener('submit', function(e) {
                e.preventDefault();
                if (!surveyLinkForm{{ $course->id }}.checkValidity()) {
                    surveyLinkForm{{ $course->id }}.classList.add('was-validated');
                    return;
                }
                const fd = new FormData(surveyLinkForm{{ $course->id }});
                if (!fd.has('is_active')) {
                    fd.append('is_active', '0');
                }
                if (!fd.has('is_anonymous')) {
                    fd.append('is_anonymous', '0');
                }
                if (!fd.has('allow_multiple_responses')) {
                    fd.append('allow_multiple_responses', '0');
                }
                fetch('{{ route('courses.survey-links.store', $course->id) }}', {
                    method: 'POST',
                    body: fd,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        surveyLinkForm{{ $course->id }}.reset();
                        const cb = document.getElementById('survey_link_is_active{{ $course->id }}');
                        if (cb) cb.checked = true;
                        surveyLinkForm{{ $course->id }}.classList.remove('was-validated');
                        loadSurveyLinks{{ $course->id }}();
                        const alert = document.createElement('div');
                        alert.className = 'alert alert-success alert-dismissible fade show';
                        alert.innerHTML = data.message + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                        surveyLinkForm{{ $course->id }}.parentElement.insertBefore(alert, surveyLinkForm{{ $course->id }});
                        setTimeout(() => {
                            alert.remove();
                            window.location.reload();
                        }, 1200);
                    } else {
                        let msg = data.message || 'Walidacja nie powiodła się.';
                        if (data.errors) {
                            msg += '\n' + Object.values(data.errors).flat().join('\n');
                        }
                        alert('Błąd: ' + msg);
                    }
                })
                .catch(() => alert('Wystąpił błąd podczas dodawania ankiety.'));
            });
        }

        window.openSurveyLinkEditModal{{ $course->id }} = function(linkId) {
            const list = window.courseSurveyLinksCache{{ $course->id }} || [];
            const link = list.find(function(l) {
                return Number(l.id) === Number(linkId);
            });
            if (!link) {
                alert('Nie znaleziono ankiety na liście. Odśwież okno i spróbuj ponownie.');
                return;
            }
            const idInput = document.getElementById('survey_link_edit_id{{ $course->id }}');
            const urlEl = document.getElementById('survey_link_edit_url{{ $course->id }}');
            const titleEl = document.getElementById('survey_link_edit_title{{ $course->id }}');
            const opensEl = document.getElementById('survey_link_edit_opens_at{{ $course->id }}');
            const closesEl = document.getElementById('survey_link_edit_closes_at{{ $course->id }}');
            const orderEl = document.getElementById('survey_link_edit_order{{ $course->id }}');
            const activeEl = document.getElementById('survey_link_edit_is_active{{ $course->id }}');
            const anonEl = document.getElementById('survey_link_edit_is_anonymous{{ $course->id }}');
            const multiEl = document.getElementById('survey_link_edit_allow_multiple{{ $course->id }}');
            if (!idInput || !urlEl || !titleEl || !opensEl || !closesEl || !orderEl || !activeEl) {
                return;
            }
            idInput.value = String(link.id);
            urlEl.value = link.url || '';
            const suggested = (window.surveyLinkDefaults{{ $course->id }} || {}).suggested_title || '';
            titleEl.value = link.title || suggested || '';
            opensEl.value = link.opens_at || '';
            closesEl.value = link.closes_at || '';
            orderEl.value = typeof link.order === 'number' ? link.order : parseInt(link.order || '0', 10);
            activeEl.checked = !!link.is_active;
            if (anonEl) anonEl.checked = !!link.is_anonymous;
            if (multiEl) multiEl.checked = !!link.allow_multiple_responses;
            const ch = link.channel === 'native' ? 'native' : 'external';
            const chRadio = document.getElementById(ch === 'native' ? 'survey_link_edit_channel_native{{ $course->id }}' : 'survey_link_edit_channel_external{{ $course->id }}');
            if (chRadio) chRadio.checked = true;
            window.toggleSurveyLinkEditChannelFields{{ $course->id }}(ch);
            const tplSel = document.getElementById('survey_link_edit_template{{ $course->id }}');
            if (tplSel && link.survey_template_id) tplSel.value = String(link.survey_template_id);

            const form = document.getElementById('surveyLinkEditForm{{ $course->id }}');
            if (form) {
                form.classList.remove('was-validated');
            }
            const modalEl = document.getElementById('surveyLinkEditModal{{ $course->id }}');
            if (!modalEl) {
                return;
            }
            // Lista zostaje otwarta pod spodem — unikamy hide/show, które zostawiało ciemny backdrop.
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        };

        const surveyLinkEditForm{{ $course->id }} = document.getElementById('surveyLinkEditForm{{ $course->id }}');
        if (surveyLinkEditForm{{ $course->id }}) {
            surveyLinkEditForm{{ $course->id }}.addEventListener('submit', function(e) {
                e.preventDefault();
                if (!surveyLinkEditForm{{ $course->id }}.checkValidity()) {
                    surveyLinkEditForm{{ $course->id }}.classList.add('was-validated');
                    return;
                }
                const pk = document.getElementById('survey_link_edit_id{{ $course->id }}').value.trim();
                if (!pk) {
                    alert('Brak identyfikatora ankiety.');
                    return;
                }
                const fd = new FormData(surveyLinkEditForm{{ $course->id }});
                if (!fd.has('is_active')) {
                    fd.append('is_active', '0');
                }
                if (!fd.has('is_anonymous')) {
                    fd.append('is_anonymous', '0');
                }
                if (!fd.has('allow_multiple_responses')) {
                    fd.append('allow_multiple_responses', '0');
                }
                fd.set('_method', 'PUT');
                const updateUrlBase = "{{ route('courses.survey-links.update', [$course->id, ':surveyLinkId']) }}".replace(':surveyLinkId', pk);
                fetch(updateUrlBase, {
                    method: 'POST',
                    body: fd,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const editModalEl = document.getElementById('surveyLinkEditModal{{ $course->id }}');
                        if (editModalEl) {
                            const inst = bootstrap.Modal.getInstance(editModalEl);
                            if (inst) {
                                inst.hide();
                            }
                        }
                        surveyLinkEditForm{{ $course->id }}.classList.remove('was-validated');
                        loadSurveyLinks{{ $course->id }}();
                        window.location.reload();
                    } else {
                        let msg = data.message || 'Walidacja nie powiodła się.';
                        if (data.errors) {
                            msg += '\n' + Object.values(data.errors).flat().join('\n');
                        }
                        alert('Błąd: ' + msg);
                    }
                })
                .catch(() => alert('Wystąpił błąd podczas zapisu zmian.'));
            });
        }

        window.deleteSurveyLink{{ $course->id }} = function(linkId) {
            if (!confirm('Czy na pewno chcesz usunąć ten link do ankiety?')) {
                return;
            }
            fetch('{{ route('courses.survey-links.destroy', [$course->id, ':surveyLinkId']) }}'.replace(':surveyLinkId', linkId), {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadSurveyLinks{{ $course->id }}();
                    setTimeout(() => window.location.reload(), 800);
                } else {
                    alert('Błąd: ' + data.message);
                }
            })
            .catch(() => alert('Wystąpił błąd podczas usuwania ankiety.'));
        };

        // Funkcja konfiguracji event listenerów dla modala odtwarzania
        function setupVideoPlayerModal{{ $course->id }}() {
            const videoPlayerModal{{ $course->id }} = document.getElementById('videoPlayerModal{{ $course->id }}');
            if (videoPlayerModal{{ $course->id }}) {
                // Przy otwieraniu modala - załaduj wideo
                videoPlayerModal{{ $course->id }}.addEventListener('show.bs.modal', function() {
                    const iframes = videoPlayerModal{{ $course->id }}.querySelectorAll('iframe[data-src]');
                    iframes.forEach(iframe => {
                        if (iframe.getAttribute('data-src') && !iframe.getAttribute('src')) {
                            iframe.setAttribute('src', iframe.getAttribute('data-src'));
                        }
                    });
                });

                // Przy zamykaniu modala - zatrzymaj wideo
                videoPlayerModal{{ $course->id }}.addEventListener('hide.bs.modal', function() {
                    const iframes = videoPlayerModal{{ $course->id }}.querySelectorAll('iframe[data-src]');
                    iframes.forEach(iframe => {
                        iframe.setAttribute('src', '');
                    });
                });
            }
        }

        // Funkcja przywracania wariantu z kosza
        function restoreVariant(courseId, variantId) {
            if (!confirm('Czy na pewno chcesz przywrócić ten wariant cenowy z kosza?')) {
                return;
            }

            fetch(`/courses/${courseId}/price-variants/${variantId}/restore`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Przeładuj stronę
                    window.location.reload();
                } else {
                    alert('Błąd: ' + (data.error || 'Nie udało się przywrócić wariantu cenowego.'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Wystąpił błąd podczas przywracania wariantu cenowego.');
            });
        }
    </script>
    @if($errors->has('body') || $errors->has('instructor_email') || $errors->has('test_email') || $errors->has('send_target'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var el = document.getElementById('instructorTrainingLinksModal');
                if (el && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance(el).show();
                }
            });
        </script>
    @endif
</x-app-layout>
