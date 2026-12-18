<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Inudi\DossierService;
use App\Services\Inudi\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class InudiDashboardTest extends TestCase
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
    public function test_teacher_without_period_gets_setup_screen():void
    {
        $u=$this->account('wilson',period:false);
        $this->enter($u)->get('/dashboard')->assertOk()->assertSee('Configure su evaluación')->assertDontSee('Puntaje computable');
    }
    public function test_dashboard_reuses_real_score_and_all_criteria():void
    {
        $u=$this->account('wilson');$this->createMerit($u);
        $d=app(DashboardService::class)->summarize($u);
        $this->assertEquals(6,$d['total']);
        $this->assertEquals(44,$d['gap']);
        $this->assertEquals(100,$d['capacity']);
        $this->assertCount(14,$d['criteria']);
        $this->assertSame(1,$d['documents']);
        $this->assertSame(1,$d['active']);
        $this->get('/dashboard')->assertOk()->assertSee('6,00')->assertSee('44,00')->assertSee('Avance por criterio');
    }
    public function test_observed_and_archived_are_separated():void
    {
        $u=$this->account('wilson');$m=$this->createMerit($u,'1');
        $this->createMerit($u,'2',['confirmed'=>0]);
        $this->patch('/mi-expediente/meritos/'.$m->id.'/archivo',['archived'=>1])->assertRedirect();
        $d=app(DashboardService::class)->summarize($u);
        $this->assertSame(1,$d['active']);
        $this->assertSame(1,$d['archived']);
        $this->assertSame(1,$d['documents']);
        $this->assertSame(1,$d['observedCount']);
        $this->assertEquals(0,$d['total']);
        $this->get('/dashboard')->assertOk()->assertSee('Artículo 2')->assertDontSee('Artículo 1');
    }
    public function test_missing_document_is_counted_and_reduces_total():void
    {
        $u=$this->account('wilson');$this->createMerit($u);
        $doc=DB::table('merit_documents')->first();
        app(DossierService::class)->disk()->delete($doc->storage_path);
        $d=app(DashboardService::class)->summarize($u);
        $this->assertSame(1,$d['missing']);
        $this->assertSame(1,$d['observedCount']);
        $this->assertEquals(0,$d['total']);
        $this->get('/dashboard')->assertOk()->assertSee('Archivo faltante');
    }
    public function test_requirements_are_separate_from_threshold_and_category_updates():void
    {
        $u=$this->account('wilson');
        DB::table('evaluation_periods')->where('user_id',$u->id)->update(['category'=>'asociado','requirements'=>json_encode(['degree'=>true,'service'=>true])]);
        $d=app(DashboardService::class)->summarize($u);
        $this->assertSame(2,$d['declaredCount']);
        $this->assertCount(7,$d['requirements']);
        $this->assertEquals(60,$d['threshold']);
        $this->assertEquals(60,$d['gap']);
        $this->assertFalse($d['thresholdMet']);
        $this->enter($u)->get('/dashboard')->assertOk()->assertSee('2 / 7')->assertSee('Asociado')->assertSee('Principal');
    }
    public function test_dashboard_does_not_leak_other_teacher_or_admin():void
    {
        $a=$this->account('wilson');$this->createMerit($a,'1',['title'=>'Expediente confidencial Wilson']);
        $b=$this->account('henry');
        $this->enter($b)->get('/dashboard?user_id='.$a->id)->assertOk()->assertDontSee('Expediente confidencial Wilson');
        $admin=$this->account('admin','administrador',false);
        $this->enter($admin)->get('/dashboard')->assertOk()->assertSee('Gestión de usuarios')->assertDontSee('Expediente confidencial Wilson')->assertDontSee('Puntaje computable');
    }
    public function test_cap_margin_matches_engine_and_dashboard_is_read_only():void
    {
        $u=$this->account('wilson');$this->createMerit($u,'1');$this->createMerit($u,'2');$this->createMerit($u,'3');
        $before=DB::table('merits')->orderBy('id')->get()->toJson();
        $d=app(DashboardService::class)->summarize($u);
        $c=collect($d['criteria'])->firstWhere('id',9);
        $this->assertEquals(15,$d['total']);
        $this->assertEquals(0,$c['remaining']);
        $this->assertEquals(100,$c['percent']);
        $this->assertGreaterThanOrEqual(1,$d['saturated']);
        $this->get('/dashboard')->assertOk();
        $this->assertSame($before,DB::table('merits')->orderBy('id')->get()->toJson());
    }
}
