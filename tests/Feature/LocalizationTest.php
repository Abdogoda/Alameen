<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_switch_locale_via_get_route(): void
    {
        $response = $this->get(route('locale.switch', 'ar'));

        $response->assertRedirect();
        $response->assertSessionHas('locale', 'ar');
        $response->assertCookie('locale', 'ar');
    }

    public function test_switching_locale_updates_authenticated_user_preference(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)
            ->post(route('locale.switch', 'ar'))
            ->assertRedirect();

        $this->assertEquals('ar', $user->fresh()->locale);
    }

    public function test_rejects_unsupported_locale(): void
    {
        $response = $this->get(route('locale.switch', 'invalid_locale'));

        $response->assertRedirect();
        $this->assertEquals('ar', app()->getLocale());
    }

    public function test_web_page_renders_with_arabic_dir_rtl_when_locale_is_ar(): void
    {
        $response = $this->withSession(['locale' => 'ar'])->get(route('login'));

        $response->assertOk();
        $response->assertSee('dir="rtl"', false);
        $response->assertSee('lang="ar"', false);
        $response->assertSee('تسجيل الدخول');
    }

    public function test_web_page_renders_with_english_dir_ltr_when_locale_is_en(): void
    {
        $response = $this->withSession(['locale' => 'en'])->get(route('login'));

        $response->assertOk();
        $response->assertSee('dir="ltr"', false);
        $response->assertSee('lang="en"', false);
        $response->assertSee('Log in');
    }

    public function test_arabic_translations_are_loaded_from_php_files(): void
    {
        // Arabic translations always come from lang/ar/*.php group files — no JSON needed.
        $this->assertFileDoesNotExist(base_path('lang/ar.json'));

        app()->setLocale('ar');

        $this->assertEquals('تسجيل الدخول', __('Log in'));
        $this->assertEquals('لوحة التحكم', __('Dashboard'));
        $this->assertEquals('بيانات الاعتماد هذه غير متطابقة مع سجلاتنا.', __('auth.failed'));
        $this->assertEquals('تمت العملية بنجاح.', __('messages.Operation successful.'));
    }

    public function test_english_json_translation_file_exists_and_is_valid(): void
    {
        // lang/en.json provides English translations for Arabic-keyed __() calls.
        $this->assertFileExists(base_path('lang/en.json'));

        $content = file_get_contents(base_path('lang/en.json'));
        $decoded = json_decode($content, true);

        $this->assertIsArray($decoded, 'lang/en.json must be valid JSON');
        $this->assertGreaterThan(100, count($decoded), 'lang/en.json should contain at least 100 translation keys');
    }

    public function test_verify_email_page_renders_all_strings_in_english_when_locale_is_en(): void
    {
        $user = User::factory()->unverified()->create([
            'status' => 'active',
            'locale' => 'en',
        ]);

        $response = $this->actingAs($user)
            ->withSession(['locale' => 'en'])
            ->get(route('verification.notice'));

        $response->assertOk();
        $response->assertSee('Email confirmation');
        $response->assertSee('Confirm Account');
        $response->assertSee("Didn't receive the code? Resend");
        $response->assertDontSee('تأكيد الحساب');
        $response->assertDontSee('لم يصلك الرمز؟ إعادة إرسال');
    }

    public function test_two_factor_security_modal_strings_translate_to_arabic_when_locale_is_ar(): void
    {
        app()->setLocale('ar');

        $this->assertEquals('تفعيل المصادقة الثنائية', __('Enable two-factor authentication'));
        $this->assertEquals(
            'لإتمام تفعيل المصادقة الثنائية، امسح رمز الاستجابة السريعة (QR) أو أدخل مفتاح الإعداد في تطبيق المصادقة الخاص بك.',
            __('To finish enabling two-factor authentication, scan the QR code or enter the setup key in your authenticator app.')
        );
        $this->assertEquals('متابعة', __('Continue'));
        $this->assertEquals('التحقق من رمز المصادقة', __('Verify authentication code'));
        $this->assertEquals('تم تفعيل المصادقة الثنائية', __('Two-factor authentication enabled'));
        $this->assertEquals('تم تحديث كلمة المرور بنجاح.', __('Password updated.'));
    }
}
