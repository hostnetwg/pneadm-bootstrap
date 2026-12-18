<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseOnlineDetails;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ClickMeetingCourseCreateService
{
    /** ClickMeeting pokazuje nazwę pokoju uczestnikom; dłuższe tytuły i tak bywają ucinane. */
    public const NAME_MAX_LENGTH = 100;

    public function __construct(
        private readonly ClickMeetingService $clickMeeting,
        private readonly ClickMeetingCourseRoomUrlSyncService $roomUrlSync,
    ) {}

    /**
     * @return array{success: bool, error?: string, warning?: string, event_id?: string}
     */
    public function createForCourse(Course $course): array
    {
        $course->loadMissing(['onlineDetails', 'instructor']);

        if ($course->type !== 'online') {
            return [
                'success' => false,
                'error' => 'Wydarzenie ClickMeeting można utworzyć tylko dla szkolenia online.',
            ];
        }

        $existingEventId = trim((string) optional($course->onlineDetails)->clickmeeting_event_id);
        if ($existingEventId !== '') {
            return [
                'success' => false,
                'error' => 'To szkolenie ma już ID wydarzenia ClickMeeting.',
            ];
        }

        $title = trim((string) $course->title);
        if ($title === '') {
            return [
                'success' => false,
                'error' => 'Brak tytułu szkolenia.',
            ];
        }

        if (! $course->start_date || ! $course->end_date) {
            return [
                'success' => false,
                'error' => 'Uzupełnij datę rozpoczęcia i zakończenia, potem zapisz szkolenie.',
            ];
        }

        $start = Carbon::parse($course->start_date);
        $end = Carbon::parse($course->end_date);
        if ($end->lte($start)) {
            return [
                'success' => false,
                'error' => 'Data zakończenia musi być późniejsza niż rozpoczęcie.',
            ];
        }

        $instructor = $course->instructor;
        if ($instructor === null) {
            return [
                'success' => false,
                'error' => 'Wybierz prowadzącego i zapisz szkolenie przed utworzeniem wydarzenia.',
            ];
        }

        $email = trim((string) $instructor->email);
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'error' => 'Prowadzący nie ma poprawnego e-maila w kartotece.',
            ];
        }

        $startsAt = $start->format('Y-m-d H:i:s');
        $duration = $this->durationLabel($start, $end);
        $accessType = $course->category === 'closed'
            ? ClickMeetingService::ACCESS_TYPE_OPEN
            : ClickMeetingService::ACCESS_TYPE_TOKEN;

        $created = $this->clickMeeting->createConference(
            $this->conferenceName($course),
            $startsAt,
            $duration,
            $accessType,
        );
        if (! ($created['success'] ?? false)) {
            return [
                'success' => false,
                'error' => (string) ($created['error'] ?? 'Nie udało się utworzyć wydarzenia w ClickMeeting.'),
            ];
        }

        $eventId = (string) $created['event_id'];
        $course->refresh();
        $course->load('onlineDetails');
        $alreadyLinked = trim((string) optional($course->onlineDetails)->clickmeeting_event_id);
        if ($alreadyLinked !== '') {
            Log::warning('ClickMeetingCourseCreateService: room created but course already linked', [
                'course_id' => $course->id,
                'created_event_id' => $eventId,
                'existing_event_id' => $alreadyLinked,
            ]);

            return [
                'success' => false,
                'error' => 'Szkolenie dostało już inne ID ClickMeeting. Nowe wydarzenie '.$eventId.' zostało w ClickMeeting — sprawdź je ręcznie.',
            ];
        }

        $conference = is_array($created['conference'] ?? null) ? $created['conference'] : [];
        $roomUrl = $this->clickMeeting->extractRoomUrl($conference);
        $presenterLink = $this->clickMeeting->extractPresenterMeetingLink($conference);

        $details = CourseOnlineDetails::query()->firstOrNew(['course_id' => $course->id]);
        $details->platform = 'ClickMeeting';
        $details->clickmeeting_event_id = $eventId;
        if ($roomUrl !== null) {
            $details->meeting_link = $roomUrl;
        }
        if ($presenterLink !== null) {
            $details->presenter_meeting_link = $presenterLink;
        }
        if (! $details->exists) {
            $details->clickmeeting_join_enabled = true;
            $details->embed_on_pnedu = false;
        }
        $details->save();

        $course->unsetRelation('onlineDetails');
        $refresh = $this->roomUrlSync->refreshFromApi($course->fresh(['onlineDetails']), true);

        $warnings = [];
        if (! ($refresh['success'] ?? false)) {
            $warnings[] = 'Wydarzenie zapisano, ale nie udało się dociągnąć linków z ClickMeeting: '
                .($refresh['error'] ?? 'nieznany błąd API').'.';
        }

        $invite = $this->clickMeeting->invitePresenter(
            $eventId,
            trim((string) $instructor->first_name),
            trim((string) $instructor->last_name),
            $email,
        );
        if (! ($invite['success'] ?? false)) {
            $warnings[] = 'Wydarzenie utworzono, ale nie udało się wysłać zaproszenia do prowadzącego: '
                .($invite['error'] ?? 'nieznany błąd API').'.';
        }

        $thankYou = $this->clickMeeting->updateThankYouPageUrl(
            $eventId,
            $this->clickMeeting->buildPostTrainingThankYouUrl((int) $course->id),
        );
        if (! ($thankYou['success'] ?? false)) {
            $warnings[] = 'Nie udało się ustawić strony podziękowania w ClickMeeting: '
                .($thankYou['error'] ?? 'nieznany błąd API').'.';
        }

        $result = [
            'success' => true,
            'event_id' => $eventId,
        ];
        if ($warnings !== []) {
            $result['warning'] = implode(' ', $warnings);
        }

        return $result;
    }

    public function conferenceName(Course $course): string
    {
        $course->loadMissing('instructor');

        $topic = trim((string) $course->title);
        $prefix = $course->category === 'closed' ? 'RP: ' : '';
        $instructor = trim((string) ($course->instructor?->full_title_name ?? ''));
        $suffix = $instructor !== '' ? ' ['.$instructor.']' : '';

        $reserved = mb_strlen($prefix.$suffix);
        $topicBudget = self::NAME_MAX_LENGTH - $reserved;
        if ($topicBudget < 1) {
            return trim($prefix.$suffix);
        }

        if (mb_strlen($topic) > $topicBudget) {
            $topic = $this->shortenTopic($topic, $topicBudget);
        }

        return trim($prefix.$topic.$suffix);
    }

    private function shortenTopic(string $topic, int $maxLength): string
    {
        $cut = rtrim(mb_substr($topic, 0, $maxLength));
        $space = mb_strrpos($cut, ' ');
        if ($space !== false && $space >= (int) floor($maxLength * 0.5)) {
            $cut = mb_substr($cut, 0, $space);
        }

        return rtrim($cut, " \t,.;:-");
    }

    private function durationLabel(Carbon $start, Carbon $end): string
    {
        $minutes = max(1, (int) $start->diffInMinutes($end));
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return $hours.':'.str_pad((string) $rest, 2, '0', STR_PAD_LEFT);
    }
}
