<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Inudi\DossierService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class InudiDossierTest extends TestCase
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
    public function test_requires_period_before_registering():void
    {
        $u=$this->account('sinperiodo',period:false);
        $this->enter($u)->get('/mi-expediente')->assertOk()->assertSee('Configure su periodo');
        $this->get('/mi-expediente/meritos/crear')->assertRedirect(route('inudi.period.edit'));
    }
    public function test_upload_persists_hash_and_calculates_six_points():void
    {
        $u=$this->account('wilson');$m=$this->createMerit($u);
        $d=DB::table('merit_documents')->where('merit_id',$m->id)->first();
        $this->assertSame(64,strlen($d->sha256));
        $this->assertTrue(app(DossierService::class)->disk()->exists($d->storage_path));
        $this->assertEquals(6,app(DossierService::class)->snapshot($u->id)['scores']['total']);
        $this->get('/mi-expediente')->assertOk()->assertSee('6,00 / 100');
        $this->get('/mi-expediente/documentos/'.$d->id)->assertOk()->assertDownload($d->original_name);
    }
    public function test_three_articles_respect_cap_and_archive_restores():void
    {
        $u=$this->account('wilson');$m=$this->createMerit($u,'1');$this->createMerit($u,'2');$this->createMerit($u,'3');
        $this->assertEquals(15,app(DossierService::class)->snapshot($u->id)['scores']['total']);
        $this->patch('/mi-expediente/meritos/'.$m->id.'/archivo',['archived'=>1])->assertRedirect();
        $this->assertEquals(12,app(DossierService::class)->snapshot($u->id)['scores']['total']);
        $this->patch('/mi-expediente/meritos/'.$m->id.'/archivo',['archived'=>0])->assertRedirect();
        $this->assertEquals(15,app(DossierService::class)->snapshot($u->id)['scores']['total']);
        $this->assertDatabaseCount('merit_documents',3);
    }
    public function test_pending_and_outside_period_do_not_score():void
    {
        $u=$this->account('docente');$this->createMerit($u,'1',['confirmed'=>0]);$this->createMerit($u,'2',['date'=>'2019-01-01']);
        $this->assertEquals(0,app(DossierService::class)->snapshot($u->id)['scores']['total']);
    }
    public function test_other_teacher_and_admin_cannot_edit_or_download():void
    {
        $a=$this->account('wilson');$m=$this->createMerit($a);$d=DB::table('merit_documents')->first();
        $b=$this->account('henry');$this->enter($b)->get('/mi-expediente')->assertOk()->assertDontSee('Artículo 1');
        $this->get('/mi-expediente/meritos/'.$m->id.'/editar')->assertNotFound();
        $this->get('/mi-expediente/documentos/'.$d->id)->assertNotFound();
        $this->patch('/mi-expediente/meritos/'.$m->id.'/archivo',['archived'=>1])->assertNotFound();
        $this->delete('/mi-expediente/documentos/'.$d->id)->assertNotFound();
        $admin=$this->account('admin','administrador',false);
        $this->enter($admin)->get('/mi-expediente/documentos/'.$d->id)->assertForbidden();
    }
    public function test_detach_preserves_original_and_removes_points():void
    {
        $u=$this->account('wilson');$this->createMerit($u);$d=DB::table('merit_documents')->first();
        $this->delete('/mi-expediente/documentos/'.$d->id)->assertRedirect();
        $this->assertTrue(app(DossierService::class)->disk()->exists($d->storage_path));
        $this->assertEquals(0,app(DossierService::class)->snapshot($u->id)['scores']['total']);
        $this->get('/mi-expediente/documentos/'.$d->id)->assertNotFound();
    }
    public function test_missing_physical_evidence_no_longer_counts():void
    {
        $u=$this->account('wilson');$this->createMerit($u);$d=DB::table('merit_documents')->first();
        app(DossierService::class)->disk()->delete($d->storage_path);
        $this->assertEquals(0,app(DossierService::class)->snapshot($u->id)['scores']['total']);
        $this->get('/mi-expediente/documentos/'.$d->id)->assertNotFound();
    }
    public function test_no_evidence_and_invalid_format_are_rejected():void
    {
        $u=$this->account('wilson');$this->enter($u)->from('/mi-expediente/meritos/crear')->post('/mi-expediente/meritos',$this->payload('1',['files'=>[]]))->assertSessionHasErrors('files');
        $this->post('/mi-expediente/meritos',$this->payload('2',['files'=>[UploadedFile::fake()->createWithContent('script.php','<?php echo 1;')]]))->assertSessionHasErrors('files.0');
        $this->assertDatabaseCount('merits',0);
    }
    public function test_duplicate_identifier_does_not_double_score():void
    {
        $u=$this->account('wilson');$this->createMerit($u,'1',['ref'=>'https://doi.org/10.1234/a']);$this->createMerit($u,'2',['ref'=>'DOI:10.1234/A']);
        $this->assertEquals(6,app(DossierService::class)->snapshot($u->id)['scores']['total']);
    }
    public function test_edit_recalculates_and_ignores_client_score_fields():void
    {
        $u=$this->account('wilson');$m=$this->createMerit($u,'1',['score'=>100]);
        $this->patch('/mi-expediente/meritos/'.$m->id,$this->payload('1',['files'=>[],'role'=>'co','score'=>100]))->assertRedirect(route('inudi.dossier'));
        $this->assertEquals(5,app(DossierService::class)->snapshot($u->id)['scores']['total']);
        $this->assertDatabaseCount('merit_documents',1);
    }
}
