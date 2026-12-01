<x-app-layout>
    <x-slot name="header">
        Ustawienia ankiet
    </x-slot>

    <div class="py-3">
        <p class="text-muted mb-4">
            Domyślne zachowanie ankiet po szkoleniu: kanał (natywna / Google), anonimowość oraz tryb otwierania (ręczny / automatyczny).
            Szablony pytań edytujesz w <a href="{{ route('surveys.templates.index') }}">Ankiety → Szablony</a>.
        </p>

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Zamknij"></button>
            </div>
        @endif

        <form method="POST" action="{{ route('settings.surveys.update') }}" class="card mb-4">
            @csrf
            <div class="card-header bg-light">
                <h5 class="mb-0">Domyślne ustawienia nowych ankiet</h5>
            </div>
            <div class="card-body">
                <div class="mb-4">
                    <label class="form-label fw-semibold">Domyślny kanał</label>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="default_channel" id="ch_native" value="native"
                            {{ old('default_channel', $settings->default_channel) === 'native' ? 'checked' : '' }}>
                        <label class="form-check-label" for="ch_native">Natywna ankieta na pnedu.pl</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="default_channel" id="ch_external" value="external"
                            {{ old('default_channel', $settings->default_channel) === 'external' ? 'checked' : '' }}>
                        <label class="form-check-label" for="ch_external">Zewnętrzna (Google Forms / Microsoft Forms…)</label>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Tryb otwierania okna czasowego</label>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="open_mode" id="open_manual" value="manual"
                            {{ old('open_mode', $settings->open_mode) === 'manual' ? 'checked' : '' }}>
                        <label class="form-check-label" for="open_manual">
                            <strong>Ręczny</strong> — daty otwarcia/zamknięcia ustawiasz przy każdej ankiecie (lub zostawiasz puste = zawsze dostępna gdy aktywna)
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="open_mode" id="open_auto" value="auto"
                            {{ old('open_mode', $settings->open_mode) === 'auto' ? 'checked' : '' }}>
                        <label class="form-check-label" for="open_auto">
                            <strong>Automatyczny</strong> — jeśli nie podasz dat, system ustawi otwarcie po końcu szkolenia (+ offset) i opcjonalne zamknięcie
                        </label>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-4">
                        <label for="auto_open_offset_hours" class="form-label">Offset otwarcia (godziny względem końca szkolenia)</label>
                        <input type="number" min="-24" max="720" class="form-control" id="auto_open_offset_hours" name="auto_open_offset_hours"
                               value="{{ old('auto_open_offset_hours', $settings->auto_open_offset_hours) }}">
                        <div class="form-text">
                            Ujemny = przed planowanym końcem (np. <code>-2</code> = 2&nbsp;h wcześniej).
                            Dodatni = po końcu.
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label for="auto_close_after_days" class="form-label">Zamknięcie po (dni od otwarcia)</label>
                        <input type="number" min="1" max="365" class="form-control" id="auto_close_after_days" name="auto_close_after_days"
                               value="{{ old('auto_close_after_days', $settings->auto_close_after_days) }}" placeholder="np. 14">
                        <div class="form-text">Puste = bez automatycznego zamknięcia</div>
                    </div>
                    <div class="col-md-4">
                        <label for="default_template_id" class="form-label">Domyślny szablon</label>
                        <select class="form-select" id="default_template_id" name="default_template_id">
                            <option value="">— brak —</option>
                            @foreach($templates as $tpl)
                                <option value="{{ $tpl->id }}" @selected(old('default_template_id', $settings->default_template_id) == $tpl->id)>
                                    {{ $tpl->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="default_is_anonymous" id="default_is_anonymous" value="1"
                        {{ old('default_is_anonymous', $settings->default_is_anonymous) ? 'checked' : '' }}>
                    <label class="form-check-label" for="default_is_anonymous">
                        Domyślnie ankieta anonimowa (można zmienić per ankieta na karcie szkolenia)
                    </label>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="allow_multiple_responses" id="allow_multiple_responses" value="1"
                        {{ old('allow_multiple_responses', $settings->allow_multiple_responses) ? 'checked' : '' }}>
                    <label class="form-check-label" for="allow_multiple_responses">
                        Domyślnie zezwalaj na wielokrotne wypełnienie (przy tworzeniu nowej ankiety)
                    </label>
                    <div class="form-text">
                        Dotyczy tylko nowych ankiet — na karcie szkolenia można zmienić per ankieta.
                        Gdy wyłączone przy ankiecie: nieanonimowa = max 1× na e-mail/konto;
                        anonimowa = miękki limit (cookie w przeglądarce).
                    </div>
                </div>
            </div>

            <div class="card-header bg-light border-top">
                <h5 class="mb-0">Wyświetlanie rekomendacji na pnedu.pl</h5>
            </div>
            <div class="card-body">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="show_testimonial_date_on_homepage" id="show_testimonial_date_on_homepage" value="1"
                        {{ old('show_testimonial_date_on_homepage', $settings->show_testimonial_date_on_homepage) ? 'checked' : '' }}>
                    <label class="form-check-label" for="show_testimonial_date_on_homepage">
                        Pokazuj datę rekomendacji na stronie głównej pnedu.pl
                    </label>
                    <div class="form-text">
                        Data wystawienia (dzień.miesiąc.rok, czas warszawski) pod imieniem autora na kartach opinii.
                        Domyślnie wyłączone.
                    </div>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="show_testimonial_course_topic_on_homepage" id="show_testimonial_course_topic_on_homepage" value="1"
                        {{ old('show_testimonial_course_topic_on_homepage', $settings->show_testimonial_course_topic_on_homepage) ? 'checked' : '' }}>
                    <label class="form-check-label" for="show_testimonial_course_topic_on_homepage">
                        Temat szkolenia
                    </label>
                    <div class="form-text">
                        Tytuł szkolenia, którego dotyczy opinia. Pokazywany na karcie w „Opinie uczestników”.
                        Domyślnie wyłączone. Opinia bez przypisanego szkolenia nie dostaje tej linii.
                    </div>
                </div>

                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="show_testimonial_instructor_on_homepage" id="show_testimonial_instructor_on_homepage" value="1"
                        {{ old('show_testimonial_instructor_on_homepage', $settings->show_testimonial_instructor_on_homepage) ? 'checked' : '' }}>
                    <label class="form-check-label" for="show_testimonial_instructor_on_homepage">
                        Prowadzący
                    </label>
                    <div class="form-text">
                        Imię i nazwisko prowadzącego szkolenie (z tytułem, jeśli jest na karcie instruktora).
                        Przy kobiecie podpis brzmi „Prowadząca”. Domyślnie wyłączone.
                    </div>
                </div>
            </div>

            <div class="card-header bg-light border-top">
                <h5 class="mb-0">Awatary w formularzu rekomendacji</h5>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">
                    Katalog: <strong>{{ $avatarCatalogCount ?? 0 }}</strong> awatarów (DiceBear).
                    Zaznacz, które mają być dostępne na pnedu.pl przy rekomendacji.
                    Wyłączenie nie usuwa już zapisanych rekomendacji. Zawsze: <strong>Tylko inicjały</strong> oraz <strong>własne zdjęcie</strong>.
                    Przycisk „Zestaw profesjonalny” zaznacza domyślne 16.
                </p>
                @error('enabled_avatar_presets')
                    <div class="alert alert-danger py-2">{{ $message }}</div>
                @enderror
                @error('enabled_avatar_presets.*')
                    <div class="alert alert-danger py-2">{{ $message }}</div>
                @enderror

                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button type="button" class="btn btn-outline-primary btn-sm" id="avatarPresetProfessional">
                        Zestaw profesjonalny
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="avatarPresetAll">
                        Zaznacz wszystkie
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="avatarPresetNone">
                        Odznacz wszystkie
                    </button>
                </div>

                @php
                    $enabledSet = array_fill_keys($enabledAvatarPresets ?? [], true);
                    $professionalSet = array_fill_keys($professionalAvatarKeys ?? [], true);
                @endphp

                @foreach($avatarPresetsByGroup ?? [] as $groupName => $presets)
                    <div class="mb-3">
                        <div class="fw-semibold mb-2">{{ $groupName }}</div>
                        <div class="row g-2">
                            @foreach($presets as $preset)
                                @php
                                    $key = $preset['key'];
                                    $checked = isset($enabledSet[$key]);
                                    $isProfessional = isset($professionalSet[$key]);
                                @endphp
                                <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                                    <label class="border rounded p-2 d-flex flex-column align-items-center h-100 text-center"
                                           style="cursor:pointer;{{ $checked ? 'border-color:var(--bs-primary)!important;background:#f0f7ff;' : '' }}">
                                        <input class="form-check-input align-self-start mb-1 js-avatar-preset-cb"
                                               type="checkbox"
                                               name="enabled_avatar_presets[]"
                                               value="{{ $key }}"
                                               data-professional="{{ $isProfessional ? '1' : '0' }}"
                                               {{ $checked ? 'checked' : '' }}>
                                        <img src="{{ $preset['url'] }}" alt="{{ $preset['label'] }}"
                                             width="64" height="64" class="rounded-circle mb-1"
                                             style="object-fit:cover;background:#eef2f6;">
                                        <span class="small">{{ $preset['label'] }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="card-footer d-flex justify-content-between align-items-center">
                <a href="{{ route('surveys.templates.index') }}" class="btn btn-outline-secondary btn-sm">Edytuj szablony pytań</a>
                <button type="submit" class="btn btn-primary">Zapisz ustawienia</button>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
    (function () {
        const boxes = () => Array.from(document.querySelectorAll('.js-avatar-preset-cb'));
        const setAll = (on) => boxes().forEach((cb) => { cb.checked = !!on; });
        const setProfessional = () => boxes().forEach((cb) => {
            cb.checked = cb.getAttribute('data-professional') === '1';
        });

        document.getElementById('avatarPresetAll')?.addEventListener('click', () => setAll(true));
        document.getElementById('avatarPresetNone')?.addEventListener('click', () => setAll(false));
        document.getElementById('avatarPresetProfessional')?.addEventListener('click', setProfessional);
    })();
    </script>
    @endpush
</x-app-layout>
