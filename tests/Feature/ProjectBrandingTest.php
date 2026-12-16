<?php

namespace Tests\Feature;

use App\Models\EnglishChild;
use App\Models\EnglishPayment;
use App\Models\EnglishUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProjectBrandingTest extends TestCase
{
    use RefreshDatabase;

    private function assertNeutralBranding(TestResponse $response): void
    {
        $response->assertOk()
            ->assertSee('images/english_small_logo.png')
            ->assertSee('images/english_icon.png')
            ->assertDontSeeText('УЧЕБЕН ПРОЕКТ')
            ->assertDontSeeText('Курсов проект')
            ->assertDontSeeText('Учебна разработка')
            ->assertDontSeeText('учебна разработка')
            ->assertDontSeeText('Учебната система')
            ->assertDontSee('class="demo-banner"', false);
    }

    public function test_neutral_branding_for_guests_and_all_roles_in_demo_mode(): void
    {
        config([
            'course.demo' => true,
            'services.stripe.mode' => 'demo',
            'services.ai.enabled' => false,
            'mail.default' => 'array',
        ]);

        $image = getimagesize(public_path('images/english_small_logo.png'));
        $this->assertSame([256, 256, IMAGETYPE_PNG], array_slice($image, 0, 3));

        foreach (['english.login', 'english.register', 'english.password.request', 'english.terms', 'english.privacy', 'english.cookies'] as $name) {
            $this->assertNeutralBranding($this->get(route($name)));
        }
        $this->get(route('english.terms'))->assertSeeText('Демонстрационните плащания не прехвърлят средства.');

        Notification::fake();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-26 12:00:00', 'Europe/Sofia')->utc());
        $this->seed();

        foreach (['admin', 'teacher', 'parent'] as $role) {
            $user = EnglishUser::where('email', $role.'@example.test')->firstOrFail();
            $this->actingAs($user, 'english');
            $this->assertNeutralBranding($this->get(route('english.home')));
            $this->assertNeutralBranding($this->get(route('english.settings.index')));
            $this->assertNeutralBranding($this->get(route('english.payments.index')));
        }

        $child = EnglishChild::where('name', 'Алекс')->firstOrFail();
        $checkout = $this->get(route('english.payments.checkout', $child->id));
        $this->assertNeutralBranding($checkout);
        $checkout->assertSeeText('ДЕМОНСТРАЦИОНЕН РЕЖИМ')
            ->assertSeeText('няма реално плащане');

        $payment = EnglishPayment::with(['child', 'allocations.fee', 'order'])->firstOrFail();
        $receipt = view('english.payments.receipt', compact('payment'))->render();
        $this->assertStringContainsString('images/english_small_logo.png', $receipt);
        $this->assertStringNotContainsString('УЧЕБЕН / ТЕСТОВ ДОКУМЕНТ', $receipt);
        $this->assertStringContainsString('ТЕСТОВ ДОКУМЕНТ', $receipt);
        $this->assertStringContainsString('Не е фискален бон.', $receipt);
        $this->get(route('english.payments.receipt', $payment->id))->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
