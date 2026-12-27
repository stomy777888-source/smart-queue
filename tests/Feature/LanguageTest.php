<?php

namespace Tests\Feature;

use App\Models\Clinic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('phones')]
    public function test_the_page_opens_in_the_phones_language(string $phone, string $html, string $clinic): void
    {
        Clinic::factory()->create();

        $this->withHeader('Accept-Language', $phone)
            ->get(route('home'))
            ->assertSee($html, false)
            ->assertSee($clinic);
    }

    public static function phones(): array
    {
        return [
            'Arabic' => ['ar-SA,ar;q=0.9,en;q=0.8', 'lang="ar" dir="rtl"', 'العيون'],
            'English' => ['en-US,en;q=0.9', 'lang="en" dir="ltr"', 'Eyes'],
            'Urdu' => ['ur-PK', 'lang="ur" dir="rtl"', 'آنکھوں کا کلینک'],
            'a language we do not have' => ['fr-FR,fr;q=0.9', 'lang="en" dir="ltr"', 'Eyes'],
        ];
    }

    public function test_the_patient_can_choose_another_language(): void
    {
        $this->from(route('poster'))
            ->get(route('language', 'ur'))
            ->assertRedirect(route('poster'))
            ->assertPlainCookie('language', 'ur');

        // The choice wins over the phone's language, on error pages too
        $this->withUnencryptedCookie('language', 'en')->get(route('home'))->assertSee('Choose a clinic');
        $this->withUnencryptedCookie('language', 'en')->get('/nothing-here')->assertNotFound()->assertSee('Page not found');
    }

    public function test_an_unknown_language_is_refused(): void
    {
        $this->get('/language/xx')->assertNotFound();
        $this->withUnencryptedCookie('language', 'xx')->get(route('home'))->assertOk()->assertSee('اختر العيادة');
    }

    public function test_the_employees_pages_are_in_arabic_and_english_only(): void
    {
        $this->withHeader('Accept-Language', 'ur')->get(route('login'))->assertSee('Staff sign in')->assertDontSee('اردو');
    }

    public function test_a_clinic_without_a_translation_shows_its_arabic_name(): void
    {
        Clinic::factory()->create(['name' => ['ar' => 'القلب']]);

        $this->withHeader('Accept-Language', 'en')->get(route('home'))->assertSee('القلب');
    }

    public function test_the_poster_has_every_language(): void
    {
        $this->get(route('poster'))
            ->assertSee('خذ رقمك من جوالك')
            ->assertSee('Take your number on your phone')
            ->assertSee('اپنے موبائل سے نمبر لیں');
    }

    public function test_no_language_is_missing_a_text(): void
    {
        $texts = fn (string $file) => array_keys(Arr::dot(str_ends_with($file, '.json') ? json_decode(file_get_contents($file), true) : require $file));

        foreach (array_keys(config('hospital.languages')) as $language) {
            $this->assertSame($texts(lang_path('ar/ui.php')), $texts(lang_path("$language/ui.php")));
            $this->assertSame($texts(lang_path('ar.json')), $texts(lang_path("$language.json")));
        }

        foreach (config('hospital.staff_languages') as $language) {
            $this->assertSame($texts(lang_path('ar/staff.php')), $texts(lang_path("$language/staff.php")));
            $this->assertSame($texts(lang_path('ar/demo.php')), $texts(lang_path("$language/demo.php")));
        }
    }
}
