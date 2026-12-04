@php
    $isCreate = $isCreate ?? false;
    $nameValue = old('name', $nameDefault ?? '');
    $descriptionValue = old('description', $descriptionDefault ?? '');
@endphp

<div class="mb-3">
    <label for="name" class="form-label fw-semibold">Nazwa kampanii <span class="text-danger">*</span></label>
    <div class="input-group">
        <input type="text"
               class="form-control @error('name') is-invalid @enderror"
               id="name"
               name="name"
               value="{{ $nameValue }}"
               maxlength="255"
               placeholder="np. E-mail AI dla nauczycieli (2026-09-15)"
               required>
        @if($isCreate)
            <button type="button"
                    class="btn btn-outline-primary"
                    id="btn-suggest-campaign-name"
                    title="Z typu źródła, tytułu i daty szkolenia">
                <i class="bi bi-magic"></i> Zaproponuj
            </button>
        @endif
    </div>
    @error('name')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
    @if($isCreate)
        <div id="campaign-name-suggest-note" class="small text-warning-emphasis mt-1" style="display: none;" role="status"></div>
    @endif
    <x-campaign-field-hint summary="Czytelna etykieta tylko w adm — nie trafia do UTM.">
        @if($isCreate)
            Przycisk <strong>Zaproponuj</strong> składa:
            krótka nazwa typu źródła (Facebook → <em>Facebook</em>, każdy e-mail → <em>E-mail</em>),
            tytuł powiązanego szkolenia i data rozpoczęcia w nawiasie.
            Przykład: <em>E-mail AI dla nauczycieli (2026-09-15)</em>.
            Najpierw wybierz szkolenie i typ źródła.
        @else
            Przykłady: <em>Facebook AI dla nauczycieli (2026-09-15)</em>,
            <em>E-mail Dyrektorzy, nadzór pedagogiczny (2026-10-02)</em>.
        @endif
        Przycisk <strong>Zaproponuj</strong> przy kodzie bierze slug z tej nazwy, gdy jest wypełniona.
    </x-campaign-field-hint>
</div>

<div class="mb-0">
    <label for="description" class="form-label fw-semibold">
        Opis <span class="text-muted fw-normal small">opcjonalnie</span>
    </label>
    <textarea class="form-control @error('description') is-invalid @enderror"
              id="description"
              name="description"
              rows="2"
              maxlength="5000"
              placeholder="Notatki: lista Sendy, segment, temat maila, reminder…">{{ $descriptionValue }}</textarea>
    @error('description')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
    <x-campaign-field-hint summary="Notatka wewnętrzna — poza linkiem, GA i zamówieniami.">
        Np. lista Sendy, wykluczenia segmentu, wariant banera, budżet reklamy, uwagi po poprzedniej edycji.
    </x-campaign-field-hint>
</div>

@if($isCreate)
    @push('scripts')
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const nameInput = document.getElementById('name');
        const suggestBtn = document.getElementById('btn-suggest-campaign-name');
        const sourceTypeSelect = document.getElementById('source_type_id');
        const suggestNote = document.getElementById('campaign-name-suggest-note');
        let lastCourseItem = null;

        if (!nameInput || !suggestBtn) {
            return;
        }

        function formatCourseDate(startDate) {
            const match = String(startDate || '').match(/(\d{4})-(\d{2})-(\d{2})/);
            if (!match) {
                return '';
            }

            return match[1] + '-' + match[2] + '-' + match[3];
        }

        function selectedSourceLabel() {
            if (!sourceTypeSelect || sourceTypeSelect.selectedIndex < 0) {
                return '';
            }

            const option = sourceTypeSelect.options[sourceTypeSelect.selectedIndex];
            if (!option || !option.value) {
                return '';
            }

            return (option.dataset.nameLabel || '').trim();
        }

        function buildSuggestedName() {
            const label = selectedSourceLabel();
            const title = lastCourseItem && lastCourseItem.title_text
                ? String(lastCourseItem.title_text).replace(/\s+/g, ' ').trim()
                : '';
            const date = formatCourseDate(lastCourseItem && lastCourseItem.start_date);
            const datePart = date ? ' (' + date + ')' : '';
            const head = [label, title].filter(Boolean).join(' ');
            let suggestion = (head + datePart).trim();

            if (suggestion.length > 255) {
                const budget = 255 - datePart.length;
                const shortenedHead = head.substring(0, Math.max(0, budget)).trim();
                suggestion = (shortenedHead + datePart).trim().substring(0, 255);
            }

            return suggestion;
        }

        document.addEventListener('pne:campaign-course-changed', function (event) {
            lastCourseItem = event.detail && event.detail.item ? event.detail.item : null;
        });

        function showSuggestNote(message) {
            if (!suggestNote) {
                return;
            }

            if (!message) {
                suggestNote.style.display = 'none';
                suggestNote.textContent = '';
                return;
            }

            suggestNote.textContent = message;
            suggestNote.style.display = 'block';
        }

        suggestBtn.addEventListener('click', function () {
            const label = selectedSourceLabel();
            const title = lastCourseItem && lastCourseItem.title_text
                ? String(lastCourseItem.title_text).trim()
                : '';
            const suggestion = buildSuggestedName();

            if (!suggestion) {
                showSuggestNote('Wybierz typ źródła i szkolenie — bez tego nie ma z czego złożyć nazwy.');
                return;
            }

            nameInput.value = suggestion;
            nameInput.dispatchEvent(new Event('input', { bubbles: true }));
            nameInput.focus();

            if (!label || !title) {
                showSuggestNote('Uzupełnij brakujący typ źródła albo szkolenie i kliknij Zaproponuj jeszcze raz.');
                return;
            }

            showSuggestNote('');
        });
    });
    </script>
    @endpush
@endif
