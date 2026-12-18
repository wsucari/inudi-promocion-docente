<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InudiAuthTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $username, string $role = 'docente', bool $change = false, bool $active = true): User
    {
        $u = new User();
        $u->name = ucfirst($username);
        $u->username = $username;
        $u->email = $username.'@example.test';
        $u->password = Hash::make('PruebaSegura123');
        $u->role = $role;
        $u->active = $active;
        $u->must_change_password = $change;
        $u->auth_version = 1;
        $u->save();
        return $u;
    }

    private function asAccount(User $user): static
    {
        return $this->actingAs($user)->withSession(['inudi_auth_version' => (int) $user->auth_version]);
    }

    public function test_root_redirects_to_login_and_registration_is_not_public(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/login')->assertOk();
        $this->get('/register')->assertNotFound();
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_active_account_logs_in_and_logs_out(): void
    {
        $u = $this->account('henry');
        $this->post('/login', ['username'=>'HENRY','password'=>'PruebaSegura123'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($u);
        $this->get('/dashboard')->assertOk()->assertSee('Henry');
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_inactive_account_is_denied(): void
    {
        $this->account('disabled', active: false);
        $this->from('/login')->post('/login',['username'=>'disabled','password'=>'PruebaSegura123'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_password_change_is_required_before_dashboard(): void
    {
        $u = $this->account('wilson', change: true);
        $this->post('/login',['username'=>'wilson','password'=>'PruebaSegura123'])->assertRedirect(route('inudi.password.edit'));
        $this->get('/dashboard')->assertRedirect(route('inudi.password.edit'));
        $this->get('/admin/usuarios')->assertRedirect(route('inudi.password.edit'));
        $this->post('/mi-cuenta/contrasena',['current_password'=>'PruebaSegura123','password'=>'NuevaClave456','password_confirmation'=>'NuevaClave456'])->assertRedirect(route('dashboard'));
        $this->assertFalse((bool) $u->fresh()->must_change_password);
        $this->assertTrue(Hash::check('NuevaClave456', $u->fresh()->password));
        $this->get('/dashboard')->assertOk();
    }

    public function test_teacher_cannot_manage_any_user(): void
    {
        $a = $this->account('docente-a');
        $b = $this->account('docente-b');
        $this->asAccount($a)->get('/admin/usuarios')->assertForbidden();
        $this->get('/admin/usuarios/'.$b->id.'/editar')->assertForbidden();
        $this->patch('/admin/usuarios/'.$b->id.'/estado',['active'=>false])->assertForbidden();
        $this->assertTrue((bool) $b->fresh()->active);
    }

    public function test_admin_can_create_and_manage_teachers_but_not_modify_admins(): void
    {
        $admin = $this->account('admin','administrador');
        $this->asAccount($admin)->get('/admin/usuarios')->assertOk();
        $this->post('/admin/usuarios',['name'=>'Docente nuevo','username'=>'docente.nuevo','email'=>'','password'=>'Temporal1234','password_confirmation'=>'Temporal1234','role'=>'administrador'])->assertRedirect(route('inudi.users.index'));
        $teacher = User::where('username','docente.nuevo')->firstOrFail();
        $this->assertSame('docente',$teacher->role);
        $this->assertTrue((bool) $teacher->must_change_password);
        $this->assertTrue(Hash::check('Temporal1234',$teacher->password));
        $this->patch('/admin/usuarios/'.$teacher->id.'/estado',['active'=>false])->assertRedirect();
        $this->assertFalse((bool) $teacher->fresh()->active);
        $this->patch('/admin/usuarios/'.$admin->id.'/estado',['active'=>false])->assertForbidden();
        $this->assertTrue((bool) $admin->fresh()->active);
    }

    public function test_old_session_version_is_rejected(): void
    {
        $u = $this->account('docente');
        $this->asAccount($u);
        $u->auth_version = 2;
        $u->save();
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        $this->account('intentos');
        for ($i=0;$i<5;$i++) {
            $this->from('/login')->post('/login',['username'=>'intentos','password'=>'incorrecta'])->assertSessionHasErrors('username');
        }
        $this->from('/login')->post('/login',['username'=>'intentos','password'=>'PruebaSegura123'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_reset_password_invalidates_version_and_requires_change(): void
    {
        $admin = $this->account('administrador','administrador');
        $teacher = $this->account('docente');
        $this->asAccount($admin)->patch('/admin/usuarios/'.$teacher->id.'/contrasena',[
            'password'=>'Restablecida123','password_confirmation'=>'Restablecida123'
        ])->assertRedirect();
        $teacher->refresh();
        $this->assertSame(2,(int)$teacher->auth_version);
        $this->assertTrue((bool)$teacher->must_change_password);
        $this->assertTrue(Hash::check('Restablecida123',$teacher->password));
    }
}
