<?php

namespace Tests\Unit;

use App\Models\ClosedTrainingCase;
use App\Models\Course;
use App\Models\CoursePriceVariant;
use App\Models\Instructor;
use App\Models\TrainingOffer;
use App\Services\ClosedTrainingCaseCoordinationEmailBuilder;
use App\Services\ClosedTrainingCaseScheduledEmailBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClosedTrainingCaseScheduledEmailBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_form_notice_is_inserted_after_the_planned_sentence_and_removed_again(): void
    {
        $builder = app(ClosedTrainingCaseScheduledEmailBuilder::class);
        $html = '<p style="margin:0;">Dzień dobry,<br><br>'
            .'szkolenie dla Państwa placówki jest już zaplanowane.<br><br>'
            .'<strong>Poniżej przesyłam potwierdzenie ustaleń.</strong><br><br></p>';
        $nbspHtml = '<p style="margin:0;">szkolenie&nbsp;dla&nbsp;Państwa&nbsp;placówki&nbsp;jest&nbsp;już&nbsp;zaplanowane.<br><br>'
            .'<strong>Poniżej przesyłam potwierdzenie ustaleń.</strong></p>';
        $block = '<strong>W celu oficjalnego potwierdzenia terminu proszę wypełnić formularz zamówienia:</strong><br>'
            .'<a href="https://pnedu.pl/courses/587/order-form?price_variant_id=133">https://pnedu.pl/courses/587/order-form?price_variant_id=133</a><br>'
            .'Jako uczestnika proszę wpisać imię, nazwisko i adres e-mail dyrektora. Pozostali nauczyciele podczas szkolenia otrzymają do wypełnienia formularz listy obecności, na podstawie której wystawimy zaświadczenia.<br>'
            .'Faktura z 14-dniowym terminem płatności zostanie wystawiona w dniu szkolenia.';

        $withNotice = $builder->insertOrderFormNotice($html, $block);
        $withNbsp = $builder->insertOrderFormNotice($nbspHtml, $block);

        $this->assertStringContainsString(
            'Dzień dobry,<br><br>szkolenie dla Państwa placówki jest już zaplanowane.<br><br>'.$block.'<br><br><strong>Poniżej przesyłam potwierdzenie ustaleń.</strong><br><br>',
            $withNotice
        );
        $this->assertLessThan(
            strpos($withNotice, 'Poniżej przesyłam potwierdzenie ustaleń.'),
            strpos($withNotice, 'W celu oficjalnego potwierdzenia terminu')
        );
        $this->assertLessThan(
            strpos($withNbsp, 'Poniżej przesyłam potwierdzenie ustaleń.'),
            strpos($withNbsp, 'W celu oficjalnego potwierdzenia terminu')
        );
        $this->assertStringNotContainsString(
            $block.'</p>',
            substr($withNbsp, (int) strrpos($withNbsp, '</p>'))
        );
        $this->assertSame($withNotice, $builder->insertOrderFormNotice($withNotice, $block));
        $this->assertSame($html, $builder->removeOrderFormNotice($withNotice));
    }

    public function test_order_form_notice_uses_the_only_active_price_variant(): void
    {
        config(['services.pnedu_frontend_url' => 'https://pnedu.pl']);

        $course = Course::query()->create([
            'title' => 'Szkolenie rady',
            'description' => 'Opis',
            'start_date' => now()->addDay(),
            'end_date' => now()->addDay()->addHours(2),
            'is_paid' => true,
            'type' => 'online',
            'category' => 'closed',
            'is_active' => true,
            'certificate_format' => '{nr}/PNE',
        ]);
        CoursePriceVariant::query()->create([
            'course_id' => $course->id,
            'name' => 'Ukryty',
            'is_active' => false,
            'price' => 100,
            'promotion_type' => 'disabled',
            'access_type' => '1',
        ]);
        $active = CoursePriceVariant::query()->create([
            'course_id' => $course->id,
            'name' => 'Rada pedagogiczna',
            'is_active' => true,
            'price' => 2500,
            'promotion_type' => 'disabled',
            'access_type' => '1',
        ]);

        $builder = app(ClosedTrainingCaseScheduledEmailBuilder::class);
        $course->load('activePriceVariants');

        $this->assertTrue($builder->hasActivePriceVariant($course));
        $html = $builder->orderFormNoticeHtml($course);
        $this->assertStringContainsString(
            'https://pnedu.pl/courses/'.$course->id.'/order-form?price_variant_id='.$active->id,
            $html
        );
        $this->assertStringContainsString('<strong>W celu oficjalnego potwierdzenia terminu proszę wypełnić formularz zamówienia:</strong><br>', $html);
        $this->assertStringContainsString('formularz listy obecności', $html);
        $this->assertStringContainsString('</a><br>Jako uczestnika', $html);
        $this->assertStringContainsString('zaświadczenia.<br>Faktura z 14-dniowym terminem płatności', $html);
        $this->assertStringNotContainsString('(Jako uczestnika', $html);
        $this->assertStringNotContainsString('(Faktura', $html);
    }

    public function test_school_proposal_lists_the_offer_without_inventing_a_date(): void
    {
        config(['marketing.pnedu_public_url' => 'https://pnedu.pl']);

        $instructor = Instructor::query()->create([
            'title' => 'dr',
            'first_name' => 'Roman',
            'last_name' => 'Lorens',
            'email' => 'roman.offer.'.uniqid('', true).'@example.com',
            'phone' => '500 100 200',
            'bio' => 'Prawnik oświatowy.',
            'is_active' => true,
        ]);
        $offer = TrainingOffer::query()->create([
            'title' => 'Odpowiedzialność prawna nauczyciela',
            'slug' => 'odpowiedzialnosc-prawna-nauczyciela',
            'price_mode' => TrainingOffer::PRICE_MODE_FIXED,
            'price_amount' => 1800,
            'instructor_id' => $instructor->id,
            'is_active' => true,
            'show_on_pnedu' => true,
        ]);
        $case = ClosedTrainingCase::query()->create([
            'source' => ClosedTrainingCase::SOURCE_MANUAL,
            'status' => ClosedTrainingCase::STATUS_NEW,
            'topic' => 'Temat ze sprawy',
            'contact_name' => 'Dyrektor',
            'message' => 'Prosimy o ofertę.',
            'inquired_at' => now()->subDay(),
            'preferred_format' => ClosedTrainingCase::FORMAT_ONLINE,
            'client_price' => 2500,
            'training_offer_id' => $offer->id,
        ]);

        $draft = app(ClosedTrainingCaseCoordinationEmailBuilder::class)->buildSchoolProposal($case, false);

        $this->assertTrue($draft['ok']);
        $this->assertStringContainsString('Propozycja szkolenia – Odpowiedzialność prawna nauczyciela', $draft['subject']);
        $this->assertStringContainsString('Szkolenie:', $draft['html']);
        $this->assertStringContainsString('Odpowiedzialność prawna nauczyciela', $draft['html']);
        $this->assertStringContainsString('Forma:', $draft['html']);
        $this->assertStringContainsString('Online', $draft['html']);
        $this->assertStringContainsString('2 500,00 PLN brutto', $draft['html']);
        $this->assertStringNotContainsString('1 800,00', $draft['html']);
        $this->assertStringContainsString('Czas trwania:', $draft['html']);
        $this->assertStringContainsString('(uzupełnij przed wysyłką)', $draft['html']);
        $this->assertStringContainsString('dr Roman Lorens', $draft['html']);
        $this->assertStringContainsString('Prawnik oświatowy.', $draft['html']);
        $this->assertStringContainsString('Termin ustalimy wspólnie.', $draft['html']);
        $this->assertStringNotContainsString('Najbliższy możliwy termin', $draft['html']);
        $this->assertStringContainsString('https://pnedu.pl/szkolenia-rad-pedagogicznych/odpowiedzialnosc-prawna-nauczyciela', $draft['html']);
        $this->assertStringNotContainsString('500 100 200', $draft['html']);
        $this->assertStringNotContainsString('Prosimy o ofertę.', $draft['html']);

        $withMessage = app(ClosedTrainingCaseCoordinationEmailBuilder::class)
            ->buildSchoolProposal($case, false, true);

        $this->assertTrue($withMessage['ok']);
        $this->assertStringContainsString('Prosimy o ofertę.', $withMessage['html']);
    }
}
