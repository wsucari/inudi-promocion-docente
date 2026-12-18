<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Inudi\RegulationCatalog;
use App\Services\Inudi\ScoreEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InudiRegulationTest extends TestCase
{
    use RefreshDatabase;
    private int $seq=0;
    private array $period=['category'=>'auxiliar','start'=>'2020-01-01','end'=>'2025-12-31'];

    private function merit(string $rule,array $more=[]): array
    {
        $id=(string)++$this->seq;
        return array_replace(['id'=>$id,'rule'=>$rule,'title'=>'Mérito '.$id,'date'=>'2024-06-01','start'=>'2024-05-01','qty'=>1,'role'=>'author','bonus'=>'none','hashes'=>[$id],'confirmed'=>true,'approved'=>true],$more);
    }

    private function score(array $rows,?array $period=null): array
    {
        return app(ScoreEngine::class)->calculate($rows,$period??$this->period);
    }

    private function account(string $name,string $role='docente'): User
    {
        $user=new User();
        $user->name=$name;$user->username=$name;$user->email=$name.'@example.test';$user->password=Hash::make('Prueba12345');
        $user->role=$role;$user->active=true;$user->must_change_password=false;$user->auth_version=1;$user->save();
        return $user;
    }

    public function test_catalog_counts_and_total(): void
    {
        $data=app(RegulationCatalog::class)->load();
        $this->assertCount(14,$data['criteria']);
        $this->assertCount(86,$data['rules']);
        $this->assertEquals(100,array_sum(array_column($data['criteria'],'cap')));
        $this->assertSame('RR-2989-2025-R-UNA-ANEXO2-v1',$data['regulation']->code);
    }

    public function test_three_scopus_articles_cap_at_fifteen(): void
    {
        $r=$this->score([$this->merit('9.1b',['bonus'=>'scopus']),$this->merit('9.1b',['bonus'=>'scopus']),$this->merit('9.1b',['bonus'=>'scopus'])]);
        $this->assertEquals(18,$r['totals'][8]['raw']);
        $this->assertEquals(15,$r['total']);
    }

    public function test_coauthor_and_bonus_and_software_cap(): void
    {
        $this->assertEquals(5,$this->score([$this->merit('9.1b',['role'=>'co','bonus'=>'scopus'])])['total']);
        $this->assertEquals(2,$this->score([$this->merit('9.2c'),$this->merit('9.2c'),$this->merit('9.2c')])['total']);
    }

    public function test_degree_and_language_exceptions_and_exclusive_groups(): void
    {
        $past=['start'=>'2010-01-01','date'=>'2010-01-01'];
        $r=$this->score([$this->merit('1a',$past),$this->merit('1e',$past),$this->merit('1f',$past),$this->merit('12a',$past+['language'=>'quechua']),$this->merit('12b',$past+['language'=>'quechua']),$this->merit('9.1b',$past)]);
        $this->assertEquals(22,$r['total']);
    }

    public function test_formulas_and_minimum_zero(): void
    {
        $r=$this->score([$this->merit('2a',['c'=>19,'cmin'=>14]),$this->merit('5a',['d'=>18])]);
        $this->assertEquals(10,$r['total']);
        $r=$this->score([$this->merit('2a',['c'=>10,'cmin'=>14]),$this->merit('5a',['d'=>8])]);
        $this->assertEquals(0,$r['total']);
    }

    public function test_parallel_courses_and_credit_cap(): void
    {
        $r=$this->score([$this->merit('3a',['qty'=>8,'start'=>'2024-01-01','date'=>'2024-02-01']),$this->merit('3a',['qty'=>5,'start'=>'2024-03-01','date'=>'2024-04-01']),$this->merit('3d',['start'=>'2024-01-20','date'=>'2024-02-20'])]);
        $this->assertEquals(2.5,$r['total']);
        $this->assertEquals(0,$this->score([$this->merit('3b',['start'=>'2024-01-01','date'=>'2024-01-20'])])['total']);
    }

    public function test_confirmation_duplicate_and_inconsistent_dates(): void
    {
        $a=$this->merit('9.1b',['ref'=>'https://doi.org/10.1234/a']);
        $b=$this->merit('9.1b',['ref'=>'DOI:10.1234/A']);
        $r=$this->score([$a,$b,$this->merit('9.1b',['confirmed'=>false]),$this->merit('9.1b',['bonus'=>'scopus','approved'=>false]),$this->merit('9.1b',['date'=>'2024-02-30'])]);
        $this->assertEquals(4,$r['total']);
        $this->assertSame('Duplicado',$r['results'][$b['id']]['status']);
    }

    public function test_values_capped_in_every_criterion(): void
    {
        $rows=[];
        foreach(app(RegulationCatalog::class)->load()['rules'] as $r) for($j=0;$j<12;$j++) $rows[]=$this->merit($r['code'],['qty'=>20,'c'=>40,'cmin'=>14,'d'=>20,'language'=>'idioma'.$j]);
        $score=$this->score($rows,['category'=>'asociado','start'=>'2020-01-01']);
        $this->assertLessThanOrEqual(100,$score['total']);
        $this->assertEquals(60,$score['threshold']);
        foreach($score['totals'] as $c) $this->assertLessThanOrEqual($c['cap'],$c['score']);
    }

    public function test_period_is_scoped_to_authenticated_teacher_and_catalog_is_readable(): void
    {
        $a=$this->account('wilson');$b=$this->account('henry');
        $this->actingAs($a)->withSession(['inudi_auth_version'=>1])->get('/reglamento')->assertOk()->assertSee('86 subcriterios');
        $this->post('/mi-evaluacion',['category'=>'auxiliar','start'=>'2020-01-01','faculty'=>'Educación','user_id'=>$b->id])->assertRedirect();
        $this->assertDatabaseHas('evaluation_periods',['user_id'=>$a->id,'category'=>'auxiliar']);
        $this->assertDatabaseMissing('evaluation_periods',['user_id'=>$b->id]);
    }

    public function test_simulation_does_not_write_evaluation_data(): void
    {
        $a=$this->account('docente');
        $this->actingAs($a)->withSession(['inudi_auth_version'=>1])->post('/simulador',['rule'=>'9.1b','sim_category'=>'auxiliar','sim_start'=>'2020-01-01','date'=>'2024-06-01','role'=>'author','bonus'=>'scopus'])->assertOk()->assertSee('6,00 puntos');
        $this->assertSame(0,DB::table('evaluation_periods')->count());
    }
}
