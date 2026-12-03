<?php

namespace App\Services;

use App\Models\ClosedTrainingCase;
use App\Models\Course;
use App\Models\CourseSurveyLink;

/**
 * E-mail po szkoleniu stacjonarnym: potwierdzenie, ankieta (gdy jest) i lista do zaświadczeń.
 */
class ClosedTrainingCaseOnsiteFollowUpEmailBuilder
{
    public function canPrepare(ClosedTrainingCase $case): bool
    {
        return $this->onsiteCourse($case) instanceof Course;
    }

    /**
     * @return array{ok: true, subject: string, html: string}|array{ok: false, error: string}
     */
    public function build(ClosedTrainingCase $case): array
    {
        $course = $this->onsiteCourse($case);
        if (! $course instanceof Course) {
            return [
                'ok' => false,
                'error' => 'E-mail po szkoleniu stacjonarnym jest dla powiązanego szkolenia stacjonarnego.',
            ];
        }

        $title = $this->trainingTitle($case, $course);
        $when = $this->scheduleLabel($course);
        $instructor = $this->instructorName($case, $course);
        $survey = $this->surveyHtml($course);

        $details = 'potwierdzamy przeprowadzenie szkolenia stacjonarnego <strong>'.e($title).'</strong>.';
        if ($when !== '') {
            $details .= '<br>Data: '.e($when);
        }
        $details .= '<br>Prowadzący: '.e($instructor !== '' ? $instructor : '(uzupełnij przed wysyłką)');

        $html = '<p style="margin:0;">Dzień dobry,<br><br>'
            .$details.'<br><br>'
            .$survey
            .'<strong>W celu przygotowania zaświadczeń prosimy o przesłanie listy uczestników. Przy każdej osobie potrzebujemy: imię, nazwisko, data urodzenia i miejsce urodzenia.</strong><br><br></p>'
            .$this->signatureHtml();

        return [
            'ok' => true,
            'subject' => $case->withCaseReferenceInSubject('Szkolenie stacjonarne – potwierdzenie przeprowadzenia – '.$title),
            'html' => ClosedTrainingCase::sanitizeSchoolEmailHtml($html),
        ];
    }

    private function surveyHtml(Course $course): string
    {
        $course->loadMissing('surveyLinks');
        $lines = [];
        foreach ($course->surveyLinks->sortBy([['order', 'asc'], ['id', 'asc']]) as $link) {
            if (! $link instanceof CourseSurveyLink || ! $link->is_active) {
                continue;
            }
            $url = trim($link->participantFacingSurveyUrl());
            if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
                continue;
            }
            $safeUrl = e($url);
            $lines[] = '<strong>ANKIETA</strong> <a href="'.$safeUrl.'">'.$safeUrl.'</a>';
        }

        if ($lines === []) {
            return '';
        }

        $label = count($lines) === 1
            ? 'Prosimy o przekazanie nauczycielom ankiety: do wypełnienia'
            : 'Prosimy o przekazanie nauczycielom ankiet: do wypełnienia';

        return $label.'<br>'.implode('<br><br>', $lines).'<br><br>';
    }

    private function onsiteCourse(ClosedTrainingCase $case): ?Course
    {
        $case->loadMissing('course');
        $course = $case->course;
        if (! $course instanceof Course) {
            return null;
        }

        if (strtolower(trim((string) $course->type)) !== 'offline') {
            return null;
        }

        return $course;
    }

    private function trainingTitle(ClosedTrainingCase $case, Course $course): string
    {
        $title = trim(html_entity_decode(strip_tags((string) $course->title), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($title !== '') {
            return $title;
        }

        $topic = trim((string) $case->topic);

        return $topic !== '' ? $topic : 'Szkolenie';
    }

    private function scheduleLabel(Course $course): string
    {
        if (! $course->start_date) {
            return '';
        }

        $start = $course->start_date->timezone('Europe/Warsaw');

        return $start->format('d.m.Y').' r., godz. '.$start->format('H:i');
    }

    private function instructorName(ClosedTrainingCase $case, Course $course): string
    {
        $course->loadMissing('instructor');
        $case->loadMissing('instructor');
        $instructor = $course->instructor ?? $case->instructor;
        if ($instructor === null) {
            return '';
        }

        return trim((string) $instructor->first_name.' '.(string) $instructor->last_name);
    }

    private function signatureHtml(): string
    {
        return '<p>Pozdrawiam<br>'
            .'Waldemar Grabowski<br>'
            .'Akredytowany Niepubliczny Ośrodek Doskonalenia Nauczycieli<br>'
            .'„Platforma Nowoczesnej Edukacji”<br>'
            .'tel. 501&nbsp;654&nbsp;274<br>'
            .'e-mail: <a href="mailto:kontakt@pnedu.pl">kontakt@pnedu.pl</a></p>';
    }
}
