<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Inudi\DossierService;
use App\Services\Inudi\MalwareScanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class InudiSecurityTest extends TestCase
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
    public function test_security_headers_on_login_and_dashboard():void
    {
        $this->get('/login')->assertOk()->assertHeader('X-Frame-Options','DENY')->assertHeader('X-Content-Type-Options','nosniff')->assertHeader('X-Robots-Tag','noindex, nofollow');
        $u=$this->account('wilson');
        $this->enter($u)->get('/dashboard')->assertOk()->assertHeader('Referrer-Policy','no-referrer')->assertHeader('Content-Security-Policy');
    }
    public function test_office_and_disguised_pdf_rejected():void
    {
        $u=$this->account('wilson');
        $this->enter($u)->from('/mi-expediente/meritos/crear')->post('/mi-expediente/meritos',$this->payload('1',['files'=>[UploadedFile::fake()->create('evidence.docx',10)]]))->assertSessionHasErrors();
        $this->post('/mi-expediente/meritos',$this->payload('2',['files'=>[UploadedFile::fake()->createWithContent('evidence.pdf','not a pdf')]]))->assertSessionHasErrors();
        $this->assertDatabaseCount('merits',0);
    }
    public function test_pdf_with_invalid_trailing_data_rejected():void
    {
        $u=$this->account('wilson');
        $this->enter($u)->from('/mi-expediente/meritos/crear')->post('/mi-expediente/meritos',$this->payload('1',['files'=>[UploadedFile::fake()->createWithContent('evidence.pdf',"%PDF-1.4\n%%EOF\nnot allowed")]]))->assertSessionHasErrors();
        $this->assertDatabaseCount('merits',0);
    }
    public function test_limit_is_20_mb_and_pdf_above_old_limit_is_saved():void
    {
        $u=$this->account('wilson');
        $this->assertSame(20480,config('inudi_documents.max_file_kb'));
        $f=UploadedFile::fake()->createWithContent('evidence.pdf',"%PDF-1.4\n%".str_repeat('a',9*1024*1024)."\n%%EOF\n");
        $m=$this->createMerit($u,'1',['files'=>[$f]]);
        $this->assertGreaterThan(8*1024*1024,DB::table('merit_documents')->where('merit_id',$m->id)->value('size_bytes'));
        $this->post('/mi-expediente/meritos',$this->payload('2',['files'=>[UploadedFile::fake()->create('oversize.pdf',20481,'application/pdf')]]))->assertSessionHasErrors('files.0');
    }
    public function test_image_is_accepted_and_quota_is_enforced():void
    {
        $u=$this->account('wilson');
        $m=$this->createMerit($u,'1',['files'=>[UploadedFile::fake()->image('evidence.png',30,30)]]);
        config(['inudi_documents.max_user_bytes'=>1]);
        $this->post('/mi-expediente/meritos',$this->payload('2'))->assertSessionHasErrors('files');
        $this->assertDatabaseCount('merits',1);
        $this->assertDatabaseHas('merit_documents',['merit_id'=>$m->id]);
    }
    public function test_antivirus_rejection_is_atomic():void
    {
        $u=$this->account('wilson');
        $this->mock(MalwareScanner::class,function($mock){$mock->shouldReceive('scan')->twice()->andReturn('clean','infected');});
        $files=[UploadedFile::fake()->createWithContent('a.pdf',"%PDF-1.4\n%a\n%%EOF\n"),UploadedFile::fake()->createWithContent('b.pdf',"%PDF-1.4\n%b\n%%EOF\n")];
        $this->enter($u)->post('/mi-expediente/meritos',$this->payload('1',['files'=>$files]))->assertSessionHasErrors('files');
        $this->assertDatabaseCount('merits',0);
        $this->assertDatabaseCount('merit_documents',0);
    }
    public function test_unavailable_antivirus_rejects_upload():void
    {
        $u=$this->account('wilson');
        $this->mock(MalwareScanner::class,function($mock){$mock->shouldReceive('scan')->once()->andReturn('unavailable');});
        $this->enter($u)->post('/mi-expediente/meritos',$this->payload())->assertSessionHasErrors('files');
        $this->assertDatabaseCount('merit_documents',0);
    }
    public function test_production_cannot_bypass_scanning():void
    {
        $old=app()->environment();
        try{
            app()->instance('env','production');
            config(['inudi_documents.scan_local'=>false,'inudi_documents.clamav_socket'=>'']);
            $scanner=app(MalwareScanner::class);
            $this->assertTrue($scanner->required());
            $this->assertSame('unavailable',$scanner->scan(__FILE__));
        }finally{app()->instance('env',$old);}
    }
    public function test_download_is_attachment_and_detects_changed_bytes():void
    {
        $u=$this->account('wilson');$this->createMerit($u);$d=DB::table('merit_documents')->first();
        $this->get('/mi-expediente/documentos/'.$d->id)->assertOk()->assertHeader('Content-Type','application/octet-stream')->assertDownload($d->original_name);
        app(DossierService::class)->disk()->put($d->storage_path,str_repeat('x',$d->size_bytes));
        $this->get('/mi-expediente/documentos/'.$d->id)->assertStatus(409);
    }
}
