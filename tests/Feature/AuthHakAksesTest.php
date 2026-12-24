<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\DataDasar;
use Tests\TestCase;

class AuthHakAksesTest extends TestCase
{
    use DataDasar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanDataDasar();
    }

    private function login(string $username, string $password = 'rahasia123')
    {
        return $this->post('/login', compact('username', 'password'));
    }

    private function dataAkun(array $ubah = []): array
    {
        return $ubah + ['nama' => 'Baru', 'username' => 'baru', 'role' => 'kasir', 'status' => 'aktif',
            'id_toko' => $this->a->id_toko, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];
    }

    public function test_login_dan_logout(): void
    {
        $this->login('kasirA')->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->kasirA);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_password_salah_ditolak(): void
    {
        $this->login('kasirA', 'salah')->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_akun_nonaktif_ditolak(): void
    {
        $this->kasirA->forceFill(['status' => 'nonaktif'])->save();

        $this->login('kasirA')->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_toko_nonaktif_tidak_bisa_login_dan_sesi_diputus(): void
    {
        $this->a->update(['status' => 'nonaktif']);

        $this->login('adminA')->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->actingAs($this->kasirA->fresh())->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_akun_buatan_admin_dipaksa_kasir_di_tokonya(): void
    {
        $this->actingAs($this->adminA)->post(route('user.store'),
            $this->dataAkun(['role' => 'admin', 'id_toko' => $this->b->id_toko]))->assertSessionHasNoErrors();

        $user = User::where('username', 'baru')->firstOrFail();
        $this->assertSame('kasir', $user->role);
        $this->assertSame($this->a->id_toko, (int) $user->id_toko);
    }

    public function test_admin_tidak_dapat_mengubah_admin_atau_kasir_toko_lain(): void
    {
        $kasirB = $this->buatUser('kasirB', 'kasir', $this->b);

        foreach ([$this->adminB, $kasirB, $this->owner] as $target) {
            $this->actingAs($this->adminA)->get(route('user.edit', $target))->assertForbidden();
            $this->actingAs($this->adminA)->put(route('user.update', $target), $this->dataAkun())->assertForbidden();
        }
    }

    public function test_toko_bersaldo_tidak_bisa_dihapus(): void
    {
        $this->isiSaldo($this->a, 1000);

        $this->actingAs($this->owner)->delete(route('toko.destroy', $this->a))->assertSessionHasErrors('hapus');
        $this->assertDatabaseHas('toko', ['id_toko' => $this->a->id_toko]);
    }
}
