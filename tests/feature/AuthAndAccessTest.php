<?php

namespace Tests\Feature;

use Tests\Support\SkyRinkTestCase;

final class AuthAndAccessTest extends SkyRinkTestCase
{
    public function testUnauthenticatedProtectedRouteRedirectsToLogin(): void
    {
        $res = $this->get('/manager/pengguna');
        $res->assertRedirectTo('/login');
    }

    public function testCustomerLoginSuccessAndPortalSeparation(): void
    {
        $res = $this->postCsrf('/login', [
            'username'   => 'andi.customer',
            'password'   => self::TEST_PASSWORD,
            'login_type' => 'customer',
        ]);
        $res->assertRedirectTo('/customer/jadwal');
        $res->assertSessionHas('current_user');

        // Internal staff blocked from customer portal
        $blocked = $this->postCsrf('/login', [
            'username'   => 'ayu.kasir',
            'password'   => self::TEST_PASSWORD,
            'login_type' => 'customer',
        ]);
        $blocked->assertRedirectTo('/login');
        $blocked->assertSessionHas('error');
    }

    public function testInvalidCredentialsAndInactiveAccountRejected(): void
    {
        $bad = $this->postCsrf('/login', [
            'username'   => 'andi.customer',
            'password'   => 'WrongPassword123',
            'login_type' => 'customer',
        ]);
        $bad->assertRedirectTo('/login');
        $bad->assertSessionHas('error');

        $inactive = $this->postCsrf('/login', [
            'username'   => 'eka.rink',
            'password'   => self::TEST_PASSWORD,
            'login_type' => 'internal',
        ]);
        $inactive->assertRedirectTo('/login/internal');
        $inactive->assertSessionHas('error');
    }

    public function testLogoutIsPostOnlyAndClearsSession(): void
    {
        $postLogout = $this->postCsrf('/logout', [], $this->userSession('sari.customer'));
        $postLogout->assertRedirectTo('/login');

        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->get('/logout');
    }

    public function testCustomerCannotAccessInternalRoutes(): void
    {
        $sess = $this->userSession('sari.customer');
        foreach (['/kasir/pembayaran', '/rink-operator/validasi', '/spv-operasional/rekap', '/manager/pengguna', '/owner/laporan'] as $route) {
            $res = $this->withSession($sess)->get($route);
            $res->assertRedirectTo('/customer/jadwal');
        }
    }

    public function testManagerCannotListViewEditResetOrDeactivateOwnerAccount(): void
    {
        $mgr = $this->userSession('rina.manager');

        $list = $this->withSession($mgr)->get('/manager/pengguna');
        $list->assertOK();
        $list->assertDontSee('citra.owner');
        $list->assertDontSee('Citra Maharani');

        $editView = $this->withSession($mgr)->get('/manager/pengguna/edit/USR-03');
        $editView->assertRedirectTo('/manager/pengguna');
        $editView->assertSessionHas('error');

        $editPost = $this->postCsrf('/manager/pengguna/edit/USR-03', [
            'name'     => 'Hacked Owner',
            'username' => 'citra.owner',
            'email'    => 'citra.owner@arena.id',
            'role'     => 'Kasir',
        ], $mgr);
        $editPost->assertRedirectTo('/manager/pengguna');

        $toggle = $this->postCsrf('/manager/pengguna/toggle-status/USR-03', [], $mgr);
        $toggle->assertRedirectTo('/manager/pengguna');

        $reset = $this->postCsrf('/manager/pengguna/reset-password/USR-03', [], $mgr);
        $reset->assertRedirectTo('/manager/pengguna');

        $owner = $this->db->table('users')->where('user_code', 'USR-03')->get()->getRowArray();
        $this->assertSame('Owner', $owner['role']);
        $this->assertSame('Aktif', $owner['status']);
        $this->assertSame('Citra Maharani', $owner['name']);
    }

    public function testManagerAddUserHasSingleCheckedRoleRadioAndNoSmInlineFlex(): void
    {
        $mgr = $this->userSession('rina.manager');
        $res = $this->withSession($mgr)->get('/manager/pengguna/tambah');
        $res->assertOK();

        $html = $res->getBody();
        // F-31: exactly ONE radio checked by default
        preg_match_all('/name="role"[^>]*checked/i', $html, $matches);
        $this->assertCount(1, $matches[0], 'Expected exactly one default checked role radio button.');

        // F-32: invalid standalone sm-inline-flex removed (d-sm-inline-flex is valid Bootstrap)
        $this->assertDoesNotMatchRegularExpression('/(?<!d-)sm-inline-flex/', $html);

        // F-35: no UI-xx / FR-xx leaked in user-facing HTML
        $listHtml = $this->withSession($mgr)->get('/manager/pengguna')->getBody();
        $this->assertDoesNotMatchRegularExpression('/\b(UI|FR)-\d{2}\b/', strip_tags($listHtml));
    }

    public function testBrandedIndonesian404AndNoInternalIdsOnAuthPages(): void
    {
        $err404Html = view('errors/html/error_404');
        $this->assertStringContainsString('Halaman Tidak Ditemukan', $err404Html);
        $this->assertStringContainsString('SKY RINK', $err404Html);

        $err500Html = view('errors/html/production');
        $this->assertStringContainsString('Terjadi Kesalahan pada Server', $err500Html);
        $this->assertStringContainsString('SKY RINK', $err500Html);

        $loginHtml = $this->get('/login')->getBody();
        $this->assertDoesNotMatchRegularExpression('/\b(UI|FR)-\d{2}\b/', strip_tags($loginHtml));

        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->get('/halaman-yang-tidak-ada-p3');
    }

    public function testLoginThrottlingBlocksExcessiveAttempts(): void
    {
        $last = null;
        for ($i = 0; $i < 11; $i++) {
            $last = $this->postCsrf('/login', [
                'username'   => 'throttle.test.user',
                'password'   => 'WrongPass!1',
                'login_type' => 'customer',
            ]);
        }
        $last->assertRedirectTo('/login');
        $this->assertStringContainsString('Terlalu banyak percobaan', (string) session('error'));
    }
}
