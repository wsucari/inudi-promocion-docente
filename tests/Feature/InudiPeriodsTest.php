<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Inudi\DossierService;
use App\Services\Inudi\PeriodService;
use App\Services\Inudi\ExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class InudiPeriodsTest extends TestCase
{
    use RefreshDatabase;
    private string $root;
    protected function setUp():void
    {
        parent::setUp();
        $this->root=storage_path('framework/testing/inudi-'.Str::uuid());
        config(['inudi_documents.root'=>$this->root]);
    }
    protected function tearDown():void
    {
        if(isset($this->root))File::deleteDirectory($this->root);
        parent::tearDown();
    }
    private function account(string $username,string $role='docente',bool $period=true):User
    {
        $u=new User();$u->name=$username;$u->username=$username;$u->email=$username.'@example.test';$u->password=Hash::make('PruebaSegura123');
        $u->role=$role;$u->active=true;$u->auth_version=1;$u->must_change_password=false;$u->save();
        if($period)DB::table('evaluation_periods')->insert([
            'user_id'=>$u->id,'regulation_id'=>DB::table('regulations')->first()->id,'category'=>'auxiliar','category_start'=>'2020-01-01','period_end'=>'2025-12-31','created_at'=>now(),'updated_at'=>now(),
        ]);
        return $u;
    }
    private function enter(User $u):static
    {
        return $this->actingAs($u)->withSession(['inudi_auth_version'=>1]);
    }
    private function payload(string $n='1',array $override=[]):array
    {
        return array_replace([
            'rule'=>'9.1b','title'=>'Artículo '.$n,'date'=>'2024-06-01','role'=>'author','bonus'=>'scopus','notes'=>'Indexación declarada','confirmed'=>1,'approved'=>1,'ref'=>'10.1234/'.$n,
            'files'=>[UploadedFile::fake()->createWithContent('articulo-'.$n.'.pdf',"%PDF-1.4\n% evidencia ".$n."\n%%EOF\n")],
        ],$override);
    }
    private function createMerit(User $u,string $n='1',array $override=[]):object
    {
        $this->enter($u)->post('/mi-expediente/meritos',$this->payload($n,$override))->assertRedirect(route('inudi.dossier'));
        return DB::table('merits')->latest('id')->first();
    }
    private function newPeriod(User $u,string $title='Segundo expediente'):object
    {
        $this->enter($u)->post('/expedientes',['title'=>$title,'category'=>'asociado','start'=>'2020-01-01','end'=>'2025-12-31'])->assertRedirect(route('inudi.period.edit'));
        return app(PeriodService::class)->current($u->id);
    }
    public function test_multiple_periods_preserve_previous_file_ids_and_isolate_totals():void
    {
        $u=$this->account('wilson');$m=$this->createMerit($u);
        $first=app(PeriodService::class)->current($u->id);
        $doc=DB::table('merit_documents')->first();
        $second=$this->newPeriod($u);
        $this->assertNotEquals($first->id,$second->id);
        $this->assertEquals(0,app(DossierService::class)->snapshot($u->id)['scores']['total']);
        $this->get('/mi-expediente/documentos/'.$doc->id)->assertNotFound();
        $this->post('/expedientes/'.$first->id.'/seleccionar')->assertRedirect(route('inudi.dossier'));
        $this->assertEquals(6,app(DossierService::class)->snapshot($u->id)['scores']['total']);
        $this->assertTrue(app(DossierService::class)->disk()->exists($doc->storage_path));
        $this->assertDatabaseHas('merits',['id'=>$m->id,'evaluation_period_id'=>$first->id]);
        $this->get('/mi-expediente/documentos/'.$doc->id)->assertOk();
    }
    public function test_crud_rename_archive_restore_and_selected_fallback():void
    {
        $u=$this->account('wilson');$first=app(PeriodService::class)->current($u->id);
        $second=$this->newPeriod($u);
        $this->patch('/expedientes/'.$second->id.'/nombre',['title'=>'Promoción 2027'])->assertRedirect();
        $this->assertDatabaseHas('evaluation_periods',['id'=>$second->id,'title'=>'Promoción 2027']);
        $this->patch('/expedientes/'.$second->id.'/archivo',['archived'=>1])->assertRedirect();
        $this->assertEquals($first->id,app(PeriodService::class)->current($u->id)->id);
        $this->post('/expedientes/'.$second->id.'/seleccionar')->assertStatus(409);
        $this->patch('/expedientes/'.$second->id.'/archivo',['archived'=>0])->assertRedirect();
        $this->post('/expedientes/'.$second->id.'/seleccionar')->assertRedirect();
        $this->get('/expedientes')->assertOk()->assertSee('Promoción 2027');
        $this->assertSame(1,DB::table('evaluation_periods')->where('user_id',$u->id)->where('selected',true)->count());
    }
    public function test_archiving_only_period_returns_to_setup_and_can_restore():void
    {
        $u=$this->account('wilson');$m=$this->createMerit($u);
        $p=app(PeriodService::class)->current($u->id);
        $this->patch('/expedientes/'.$p->id.'/archivo',['archived'=>1])->assertRedirect();
        $this->assertNull(app(PeriodService::class)->current($u->id));
        $this->get('/dashboard')->assertOk()->assertSee('Configure su evaluación');
        $this->assertDatabaseHas('merits',['id'=>$m->id]);
        $this->patch('/expedientes/'.$p->id.'/archivo',['archived'=>0])->assertRedirect();
        $this->assertEquals(6,app(DossierService::class)->snapshot($u->id)['scores']['total']);
    }
    public function test_other_teacher_cannot_select_rename_or_archive_and_admin_cannot_list():void
    {
        $a=$this->account('wilson');$p=$this->newPeriod($a,'Expediente reservado');
        $b=$this->account('henry');$this->enter($b)->get('/expedientes')->assertOk()->assertDontSee('Expediente reservado');
        $this->post('/expedientes/'.$p->id.'/seleccionar')->assertNotFound();
        $this->patch('/expedientes/'.$p->id.'/nombre',['title'=>'Otro'])->assertNotFound();
        $this->patch('/expedientes/'.$p->id.'/archivo',['archived'=>1])->assertNotFound();
        $admin=$this->account('admin','administrador',false);
        $this->enter($admin)->get('/expedientes')->assertForbidden();
    }
    public function test_stale_form_rejected_after_switch():void
    {
        $u=$this->account('wilson');$first=app(PeriodService::class)->current($u->id);
        $second=$this->newPeriod($u);
        $this->post('/mi-expediente/meritos',$this->payload('1',['period_id'=>$first->id]))->assertStatus(409);
        $this->post('/mi-evaluacion',['period_id'=>$first->id,'category'=>'auxiliar','start'=>'2020-01-01'])->assertStatus(409);
        $this->post('/mi-expediente/exportar/pdf',['period_id'=>$first->id])->assertStatus(409);
        $this->assertDatabaseCount('merits',0);
        $this->assertEquals($second->id,app(PeriodService::class)->current($u->id)->id);
    }
    public function test_only_selected_period_can_modify_old_merits_and_documents():void
    {
        $u=$this->account('wilson');$m=$this->createMerit($u);$d=DB::table('merit_documents')->first();
        $this->newPeriod($u);
        $this->get('/mi-expediente/meritos/'.$m->id.'/editar')->assertNotFound();
        $this->patch('/mi-expediente/meritos/'.$m->id.'/archivo',['archived'=>1])->assertNotFound();
        $this->delete('/mi-expediente/documentos/'.$d->id)->assertNotFound();
        $this->assertDatabaseHas('merits',['id'=>$m->id,'archived_at'=>null]);
        $this->assertDatabaseHas('merit_documents',['id'=>$d->id,'removed_at'=>null]);
    }
    public function test_export_context_and_dashboard_use_selected_period():void
    {
        $u=$this->account('wilson');$this->createMerit($u);$first=app(PeriodService::class)->current($u->id);
        $second=$this->newPeriod($u,'Segundo dossier');
        $data=app(ExportService::class)->data($u);
        $this->assertEquals($second->id,$data['period']->id);
        $this->assertCount(0,$data['documents']);
        $this->get('/dashboard')->assertOk()->assertSee('Segundo dossier')->assertDontSee('Artículo 1');
        $this->post('/expedientes/'.$first->id.'/seleccionar')->assertRedirect();
        $this->assertCount(1,app(ExportService::class)->data($u)['documents']);
    }
    public function test_empty_first_period_created_from_existing_evaluation_form():void
    {
        $u=$this->account('wilson',period:false);
        $this->enter($u)->get('/mi-evaluacion')->assertOk();
        $this->post('/mi-evaluacion',['period_id'=>'','category'=>'auxiliar','start'=>'2020-01-01'])->assertRedirect();
        $this->assertNotNull(app(PeriodService::class)->current($u->id));
        $this->assertSame(1,DB::table('evaluation_periods')->where('user_id',$u->id)->count());
    }
}
