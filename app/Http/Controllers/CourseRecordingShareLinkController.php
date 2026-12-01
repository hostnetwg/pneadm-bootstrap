<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseRecordingShareLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CourseRecordingShareLinkController extends Controller
{
    public function store(Request $request, Course $course): RedirectResponse
    {
        if (! $course->videos()->exists()) {
            return redirect()
                ->route('courses.show', $course)
                ->with('error', 'Najpierw dodaj nagranie do szkolenia.');
        }

        $password = trim((string) $request->input('password', ''));
        $request->merge(['password' => $password]);

        $today = now('Europe/Warsaw')->toDateString();
        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:255'],
            'expires_on' => ['required', 'date', 'after_or_equal:'.$today],
            'password' => ['nullable', 'string', 'min:4', 'max:100'],
        ], [
            'school_name.required' => 'Podaj nazwę szkoły.',
            'expires_on.required' => 'Podaj datę ważności.',
            'expires_on.after_or_equal' => 'Data ważności nie może być wcześniejsza niż dzisiaj.',
            'password.min' => 'Hasło musi mieć co najmniej 4 znaki.',
        ]);

        CourseRecordingShareLink::query()->create([
            'course_id' => $course->id,
            'school_name' => trim($data['school_name']),
            'token' => $this->makeToken(),
            'password_hash' => $password !== '' ? Hash::make($password) : null,
            'expires_on' => $data['expires_on'],
            'play_count' => 0,
        ]);

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Link do nagrania dla szkoły został utworzony.');
    }

    public function update(Request $request, Course $course, CourseRecordingShareLink $link): RedirectResponse
    {
        $this->assertLinkBelongsToCourse($course, $link);

        if ($link->isRevoked()) {
            return redirect()
                ->route('courses.show', $course)
                ->with('error', 'Wyłączonego linku nie da się przedłużyć. Utwórz nowy.');
        }

        $today = now('Europe/Warsaw')->toDateString();
        $data = $request->validate([
            'expires_on' => ['required', 'date', 'after_or_equal:'.$today],
        ], [
            'expires_on.required' => 'Podaj datę ważności.',
            'expires_on.after_or_equal' => 'Data ważności nie może być wcześniejsza niż dzisiaj.',
        ]);

        $link->expires_on = $data['expires_on'];
        $link->save();

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Data ważności linku została zapisana.');
    }

    public function revoke(Course $course, CourseRecordingShareLink $link): RedirectResponse
    {
        $this->assertLinkBelongsToCourse($course, $link);

        if (! $link->isRevoked()) {
            $link->revoked_at = now();
            $link->save();
        }

        return redirect()
            ->route('courses.show', $course)
            ->with('success', 'Link do nagrania został wyłączony.');
    }

    private function assertLinkBelongsToCourse(Course $course, CourseRecordingShareLink $link): void
    {
        if ((int) $link->course_id !== (int) $course->id) {
            abort(404);
        }
    }

    private function makeToken(): string
    {
        do {
            $token = Str::random(48);
        } while (CourseRecordingShareLink::query()->where('token', $token)->exists());

        return $token;
    }
}
