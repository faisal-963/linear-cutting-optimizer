<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Cutting\CutItem;
use App\Services\Cutting\CuttingJob;
use App\Services\Cutting\CuttingOptimizer;
use App\Services\Cutting\CuttingSettings;
use App\Services\Cutting\Exceptions\CuttingException;
use App\Services\Cutting\StockOffcut;
use App\Services\Cutting\WindowCutListGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    private const ARABIC = ['Accept-Language' => 'ar'];

    private const TOO_LONG = ['items' => [['profile' => 'Frame', 'label' => 'Top', 'length' => 5990, 'quantity' => 1]]];

    public function test_validation_errors_are_arabic_and_name_the_line(): void
    {
        $this->postJson('/api/optimize', ['items' => [
            ['profile' => 'Frame', 'length' => 1000, 'quantity' => 1],
            ['profile' => 'Frame', 'length' => null, 'quantity' => 0],
        ]], self::ARABIC)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'الطول في السطر 2 مطلوب. (وخطأ آخر)')
            ->assertJsonPath('errors', [
                'items.1.length' => ['الطول في السطر 2 مطلوب.'],
                'items.1.quantity' => ['يجب ألا يقل العدد في السطر 2 عن 1.'],
            ]);
    }

    public function test_business_rule_errors_are_arabic(): void
    {
        $message = 'القطعة «Top» (Frame، 5990 مم) أطول من الطول الصالح للقص في العود، وهو 5980 مم.';

        $this->postJson('/api/optimize', self::TOO_LONG, self::ARABIC)
            ->assertUnprocessable()
            ->assertExactJson(['message' => $message, 'errors' => ['items' => [$message]]]);
    }

    public function test_the_piece_limit_and_a_failed_login_are_refused_in_arabic(): void
    {
        config(['cutting.limits.max_pieces' => 10]);
        User::factory()->create(['email' => 'demo@example.com']);

        $this->postJson('/api/optimize', ['items' => [['profile' => 'Frame', 'length' => 100, 'quantity' => 11]]], self::ARABIC)
            ->assertJsonPath('errors.items.0', 'الحد الأقصى في الطلب الواحد هو 10 قطعة، والعدد المطلوب 11.');
        $this->postJson('/api/login', ['email' => 'demo@example.com', 'password' => 'wrong'], self::ARABIC)
            ->assertJsonPath('errors.email.0', 'البريد الإلكتروني أو كلمة المرور غير صحيحة.');
    }

    public function test_an_unknown_language_falls_back_to_english(): void
    {
        $this->postJson('/api/optimize', self::TOO_LONG, ['Accept-Language' => 'fr'])
            ->assertJsonPath('message', 'Piece "Top" (Frame, 5990 mm) is longer than the usable bar length of 5980 mm.');
        $this->getJson('/api/presets', ['Accept-Language' => 'fr'])
            ->assertJsonPath('data.0.items', config('cutting.presets.pvc.items'));
    }

    public function test_sample_jobs_and_window_pieces_use_the_same_profile_names_in_arabic(): void
    {
        $this->getJson('/api/presets', self::ARABIC)
            ->assertJsonPath('data.0.items.0.profile', 'إطار')
            ->assertJsonPath('data.0.items.0.label', 'W1 إطار أفقي')
            ->assertJsonPath('data.0.offcuts.0.profile', 'قائم وسطي');

        $this->postJson('/api/windows/cut-list', ['type' => 'fixed', 'width' => 1200, 'height' => 1000, 'reference' => 'W3'], self::ARABIC)
            ->assertJsonPath('data.0', ['profile' => 'إطار', 'label' => 'W3 إطار أفقي', 'length' => 1200, 'quantity' => 2]);
    }

    /** The rules are translated per request, so one language must not leak into the next request. */
    public function test_window_pieces_follow_the_language_of_each_request(): void
    {
        $window = ['type' => 'fixed', 'width' => 1200, 'height' => 1000];

        $this->postJson('/api/windows/cut-list', $window, self::ARABIC)->assertJsonPath('data.0.profile', 'إطار');
        $this->postJson('/api/windows/cut-list', $window, ['Accept-Language' => 'en'])->assertJsonPath('data.0.profile', 'Frame');
    }

    /** Every Arabic sample is still a valid job, with the same number of profiles as in English. */
    public function test_arabic_sample_jobs_can_be_optimised(): void
    {
        foreach ($this->getJson('/api/presets', self::ARABIC)->json('data') as $preset) {
            $plan = $this->postJson('/api/optimize', [...$preset['settings'], 'items' => $preset['items'], 'offcuts' => $preset['offcuts']])->assertOk();

            $profiles = array_unique(array_column(config("cutting.presets.{$preset['key']}.items"), 'profile'));
            $this->assertCount(count($profiles), $plan->json('data.profiles'));
        }
    }

    /** The frontend uses lang/ar.json in both directions, so each name needs exactly one partner. */
    public function test_every_configured_name_has_its_own_arabic_name(): void
    {
        $arabic = json_decode(file_get_contents(lang_path('ar.json')), true);
        $this->assertSame($arabic, array_unique($arabic));

        $rows = [
            ...Arr::flatten(array_column(config('cutting.presets'), 'items'), 1),
            ...Arr::flatten(array_column(config('cutting.presets'), 'offcuts'), 1),
            ...Arr::flatten(array_column(config('cutting.window_types'), 'pieces'), 1),
        ];
        $this->assertNotEmpty($rows);
        foreach ($rows as $row) {
            foreach (Arr::only($row, ['profile', 'label', 'name']) as $name) {
                $this->assertArrayHasKey(preg_replace('/^W\d+ /', '', $name), $arabic);
            }
        }
    }

    public function test_both_languages_have_the_same_messages(): void
    {
        $en = require lang_path('en/messages.php');
        $ar = require lang_path('ar/messages.php');

        $this->assertSame(array_keys($en), array_keys($ar));
        $placeholders = fn (string $text) => collect(str($text)->matchAll('/:[a-z]+/'))->sort()->values()->all();
        foreach ($en as $key => $text) {
            $this->assertSame($placeholders($text), $placeholders($ar[$key]), $key);
        }

        $this->assertSame(
            array_keys((require lang_path('en/validation.php'))['attributes']),
            array_keys((require lang_path('ar/validation.php'))['attributes']),
        );
    }

    public static function brokenRules(): array
    {
        return [
            [fn () => (new CuttingOptimizer)->optimize(new CuttingJob(new CuttingSettings, []))],
            [fn () => (new CuttingOptimizer)->optimize(new CuttingJob(new CuttingSettings, [new CutItem('Frame', 'Top', 9000)]))],
            [fn () => new CutItem('Frame', 'Top', 0)],
            [fn () => new StockOffcut('Frame', 0)],
            [fn () => new CuttingSettings(kerf: -1)],
            [fn () => new CuttingSettings(stockLength: 1000, endTrim: 500)],
            [fn () => (new WindowCutListGenerator([]))->generate('bay', 1000, 1000)],
            [fn () => app(WindowCutListGenerator::class)->generate('fixed', 100, 1000)],
        ];
    }

    /** The service has its own English text (it works without Laravel); it must not drift from the language file. */
    #[DataProvider('brokenRules')]
    public function test_the_service_and_the_language_file_say_the_same(callable $break): void
    {
        try {
            $break();
            $this->fail('Expected a CuttingException.');
        } catch (CuttingException $e) {
            $this->assertSame($e->getMessage(), __("messages.{$e->key}", $e->params, 'en'));
            $this->assertStringNotContainsString(':'.(array_key_first($e->params) ?? 'none'), $e->getMessage());
        }
    }
}
