<?php

namespace Tests\Feature;

use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_all_error_views_render_with_login_concept_and_valid_branding(): void
    {
        $expectedHeadings = [
            '400' => 'Permintaan Tidak Valid',
            '401' => 'Autentikasi Diperlukan',
            '402' => 'Layanan Belum Diaktifkan',
            '403' => 'Wewenang Akses Terbatas',
            '404' => 'Halaman Tidak Ditemukan',
            '419' => 'Sesi Telah Berakhir',
            '429' => 'Terlalu Banyak Permintaan',
            '500' => 'Kendala Internal Server',
            '503' => 'Layanan Sedang Tidak Tersedia',
        ];

        foreach ($expectedHeadings as $code => $heading) {
            $html = view("errors.{$code}")->render();

            $this->assertStringContainsString('lg:w-8/12', $html);
            $this->assertStringContainsString('lg:w-4/12', $html);
            $this->assertStringContainsString('from-orange-600 via-amber-600 to-orange-900', $html);
            $this->assertStringContainsString('EKOSISTEM DIGITAL TERINTEGRASI', $html);
            $this->assertStringContainsString('Autentikasi Terpusat SSO', $html);
            $this->assertStringContainsString('quote-carousel', $html);
            $this->assertStringContainsString('carousel-indicators', $html);
            $this->assertStringContainsString('changeQuote(0)', $html);
            $this->assertStringContainsString('storage/logo/samping.png', $html);
            $this->assertStringContainsString('Hubungi Admin IT', $html);
            $this->assertStringContainsString("Status {$code}", $html);
            $this->assertStringContainsString($heading, $html);

            $this->assertStringNotContainsStringIgnoringCase('kepegawaian', $html);
            $this->assertStringNotContainsStringIgnoringCase('presensi', $html);
            $this->assertStringNotContainsString('Super Admin', $html);
        }
    }

    public function test_error_views_display_context_specific_actions_and_messages(): void
    {
        $html401 = view('errors.401')->render();
        $this->assertStringContainsString('Login with SSO', $html401);
        $this->assertStringContainsString(route('sso.login'), $html401);

        $html419 = view('errors.419')->render();
        $this->assertStringContainsString('Muat Ulang Halaman', $html419);

        $html503 = view('errors.503', [
            'exception' => new HttpException(503, 'Server SSO tidak dapat dihubungi.'),
        ])->render();
        $this->assertStringContainsString('Server SSO tidak dapat dihubungi.', $html503);
        $this->assertStringContainsString('Coba Muat Ulang', $html503);
    }

    public function test_500_error_view_hides_raw_exception_message_in_production(): void
    {
        $originalEnv = app()->environment();
        app()->detectEnvironment(fn (): string => 'production');

        try {
            $html = view('errors.500', [
                'exception' => new HttpException(500, 'Sensitive database query error'),
            ])->render();

            $this->assertStringNotContainsString('Sensitive database query error', $html);
            $this->assertStringContainsString('Terjadi kendala pada sistem internal', $html);
        } finally {
            app()->detectEnvironment(fn (): string => $originalEnv);
        }
    }

    public function test_default_primary_action_adapts_to_authentication_state(): void
    {
        $guestHtml = view('errors.404')->render();
        $this->assertStringContainsString('Ke Halaman Login', $guestHtml);
        $this->assertStringContainsString(route('login'), $guestHtml);

        $user = new User([
            'name' => 'Penguji Sarpras',
            'email' => 'penguji@primainsani.sch.id',
        ]);
        $this->actingAs($user);

        $authHtml = view('errors.404')->render();
        $this->assertStringContainsString('Kembali ke Beranda', $authHtml);
        $this->assertStringContainsString(route('home'), $authHtml);
    }

    public function test_missing_route_returns_404_response_with_custom_error_view(): void
    {
        $response = $this->get('/halaman-tidak-ditemukan-404');

        $response->assertNotFound();
        $response->assertSee('Halaman Tidak Ditemukan');
        $response->assertSee('EKOSISTEM DIGITAL TERINTEGRASI');
        $response->assertSee('Autentikasi Terpusat SSO');
    }
}
