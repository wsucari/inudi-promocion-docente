<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Inudi\DossierService;
use PhpOffice\PhpSpreadsheet\IOFactory;
use ZipArchive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class InudiExportTest extends TestCase
{
    use RefreshDatabase;
    private string $root;
    protected function setUp():void
    {
        parent::setUp();
        $this->root=storage_path('framework/testing/inudi-'.Str::uuid());
        config(['inudi_documents.root'=>$this->root.'/documents','inudi_exports.root'=>$this->root.'/exports']);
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
    public function test_export_page_requires_period_and_is_teacher_only():void
    {
        $this->get('/mi-expediente/exportar')->assertRedirect(route('login'));
        $u=$this->account('sinperiodo',period:false);
        $this->enter($u)->get('/mi-expediente/exportar')->assertRedirect(route('inudi.period.edit'));
        $admin=$this->account('admin','administrador',false);
        $this->enter($admin)->get('/mi-expediente/exportar')->assertForbidden();
        $this->post('/mi-expediente/exportar/zip')->assertForbidden();
    }
    public function test_export_page_compiles_and_totals_match():void
    {
        $u=$this->account('wilson');$this->createMerit($u);
        $this->get('/mi-expediente/exportar')->assertOk()->assertSee('6,00 / 100')->assertSee('Descargar ZIP');
    }
    public function test_pdf_download_has_valid_signature():void
    {
        $u=$this->account('wilson');$this->createMerit($u);
        $res=$this->post('/mi-expediente/exportar/pdf')->assertOk()->assertHeader('Content-Type','application/pdf');
        $p=$res->baseResponse->getFile()->getPathname();
        $this->assertStringStartsWith('%PDF-',file_get_contents($p));
        $this->assertStringContainsString('%%EOF',file_get_contents($p));
    }
    public function test_excel_download_preserves_numeric_scores_and_treats_text_as_text():void
    {
        $u=$this->account('wilson');$this->createMerit($u,'1',['title'=>'=1+1']);
        $res=$this->post('/mi-expediente/exportar/xlsx')->assertOk();
        $book=IOFactory::load($res->baseResponse->getFile()->getPathname());
        try{
            $this->assertSame(['Resumen','Méritos','Documentos'],$book->getSheetNames());
            $this->assertEquals(6,$book->getSheet(0)->getCell('B10')->getValue());
            $this->assertSame('=1+1',$book->getSheet(1)->getCell('E2')->getValue());
            $this->assertSame('s',$book->getSheet(1)->getCell('E2')->getDataType());
            $this->assertEquals(6,$book->getSheet(1)->getCell('P2')->getValue());
        }finally{$book->disconnectWorksheets();}
    }
    public function test_zip_contains_reports_originals_and_manifest_but_not_other_users_or_archived():void
    {
        $a=$this->account('wilson');$m=$this->createMerit($a,'1');
        $arch=$this->createMerit($a,'2');
        $this->patch('/mi-expediente/meritos/'.$arch->id.'/archivo',['archived'=>1])->assertRedirect();
        $this->createMerit($a,'3',['confirmed'=>0]);
        $b=$this->account('henry');$this->createMerit($b,'4');
        $res=$this->enter($a)->post('/mi-expediente/exportar/zip',['user_id'=>$b->id])->assertOk();
        $zip=new ZipArchive();
        $this->assertTrue($zip->open($res->baseResponse->getFile()->getPathname()));
        try{
            $this->assertStringStartsWith('%PDF-',$zip->getFromName('01_Reportes/Informe_autoevaluacion.pdf'));
            $this->assertNotFalse($zip->locateName('01_Reportes/Calificacion_detallada.xlsx'));
            $manifest=json_decode($zip->getFromName('03_Indice/manifest.json'),true,512,JSON_THROW_ON_ERROR);
            $this->assertSame('wilson',$manifest['docente']);
            $this->assertEquals(6,$manifest['total']);
            $this->assertSame(1,$manifest['archived_excluded']);
            $this->assertCount(2,$manifest['documents']);
            $this->assertSame(6,$zip->numFiles);
            foreach($manifest['documents'] as $d){
                $this->assertStringStartsWith('02_Documentos/09_',$d['entry']);
                $original=$zip->getFromName($d['entry']);
                $this->assertSame($d['sha256'],hash('sha256',$original));
                $this->assertNotSame('articulo-2.pdf',$d['original']);
                $this->assertNotSame('articulo-4.pdf',$d['original']);
                $this->assertArrayNotHasKey('storage_path',$d);
            }
        }finally{$zip->close();}
    }
    public function test_modified_or_missing_evidence_blocks_export():void
    {
        $u=$this->account('wilson');$this->createMerit($u);
        $d=DB::table('merit_documents')->first();$disk=app(DossierService::class)->disk();
        $disk->put($d->storage_path,str_repeat('x',$d->size_bytes));
        $this->from('/mi-expediente/exportar')->post('/mi-expediente/exportar/zip')->assertSessionHasErrors('export');
        $disk->delete($d->storage_path);
        $this->post('/mi-expediente/exportar/pdf')->assertSessionHasErrors('export');
    }
    public function test_empty_expediente_can_export_and_limit_is_enforced():void
    {
        $u=$this->account('wilson');
        $this->enter($u)->post('/mi-expediente/exportar/zip')->assertOk();
        $this->createMerit($u);
        config(['inudi_exports.max_zip_bytes'=>1]);
        $this->from('/mi-expediente/exportar')->post('/mi-expediente/exportar/zip')->assertSessionHasErrors('export');
    }
}
