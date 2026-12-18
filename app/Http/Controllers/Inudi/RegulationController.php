<?php

namespace App\Http\Controllers\Inudi;

use App\Http\Controllers\Controller;
use App\Services\Inudi\RegulationCatalog;
use App\Services\Inudi\ScoreEngine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class RegulationController extends Controller
{
    public function __construct(private RegulationCatalog $catalog,private ScoreEngine $engine) {}

    public function index(Request $request)
    {
        $period=$this->period($request);
        return view('inudi.regulation', ['catalog'=>$this->catalog->load($period?->regulation_id)]);
    }

    private function period(Request $request): ?object
    {
        return app(\App\Services\Inudi\PeriodService::class)->current((int)$request->user()->id);
    }

    private function teacher(Request $request): void
    {
        abort_unless($request->user()->role==='docente',403);
    }

    private function requirements(): array
    {
        return [
            'degree'=>'Título y grado exigidos (maestría afín o doctorado presencial afín, según promoción)',
            'service'=>'Permanencia mínima (3 años como auxiliar o 5 como asociado)',
            'ratified'=>'Resolución rectoral de ratificación en la categoría',
            'registered'=>'Habilitación profesional cuando corresponda',
            'training'=>'Capacitación exigida en docencia universitaria e investigación, según categoría',
            'software'=>'Manejo acreditado de software especializado',
            'research'=>'Trabajo de investigación realizado o publicado, según categoría',
        ];
    }

    public function editPeriod(Request $request)
    {
        $this->teacher($request);
        $period=$this->period($request);
        $req=$period ? json_decode($period->requirements ?? '{}',true) : [];
        return view('inudi.period',['period'=>$period,'requirements'=>$this->requirements(),'checked'=>$req,'regulation'=>$period?$this->catalog->load($period->regulation_id)['regulation']:$this->catalog->active()]);
    }

    public function savePeriod(Request $request)
    {
        $this->teacher($request);
        $v=$request->validate([
            'category'=>['required',Rule::in(['auxiliar','asociado'])],
            'start'=>['required','date_format:Y-m-d','before_or_equal:today'],
            'end'=>['nullable','date_format:Y-m-d','after_or_equal:start'],
            'faculty'=>['nullable','string','max:160'],
            'department'=>['nullable','string','max:160'],
            'requirements'=>['nullable','array'],
            'requirements.*'=>['nullable','boolean'],
        ]);
        $existing=$this->period($request);
        if($request->has('period_id'))abort_unless((is_scalar($request->input('period_id')) || $request->input('period_id')===null) && (string)$request->input('period_id')===(string)($existing?->id??''),409,'El expediente seleccionado ha cambiado. Actualice la página.');
        $req=[];
        foreach($this->requirements() as $key=>$label) $req[$key]=(bool)($v['requirements'][$key]??false);
        $record=[
            'user_id'=>$request->user()->id,'regulation_id'=>$existing?->regulation_id??$this->catalog->active()->id,
            'category'=>$v['category'],'category_start'=>$v['start'],'period_end'=>$v['end']??null,
            'faculty'=>$v['faculty']??null,'department'=>$v['department']??null,
            'requirements'=>json_encode($req,JSON_THROW_ON_ERROR),'updated_at'=>now()
        ];
        if($existing) DB::table('evaluation_periods')->where('id',$existing->id)->where('user_id',$request->user()->id)->update($record);
        else app(\App\Services\Inudi\PeriodService::class)->create((int)$request->user()->id,$record);
        return back()->with('status','Periodo de autoevaluación guardado.');
    }

    public function simulator(Request $request)
    {
        $period=$this->period($request);
        return view('inudi.simulator',['catalog'=>$this->catalog->load($period?->regulation_id),'period'=>$period,'result'=>null]);
    }

    public function calculate(Request $request)
    {
        $period=$this->period($request);
        $catalog=$this->catalog->load($period?->regulation_id);
        $v=$request->validate([
            'rule'=>['required',Rule::in(array_keys($catalog['rules']))],
            'date'=>['required','date_format:Y-m-d'],
            'start'=>['nullable','date_format:Y-m-d','before_or_equal:date'],
            'qty'=>['nullable','numeric','min:0.01','max:120'],
            'role'=>['required',Rule::in(['author','co'])],
            'bonus'=>['required','string','max:40'],
            'c'=>['nullable','numeric','min:0','max:80'],
            'cmin'=>['nullable','numeric','min:0','max:80'],
            'd'=>['nullable','numeric','min:0','max:20'],
            'special'=>['nullable','boolean'],
            'language'=>['nullable','string','max:80'],
            'sim_category'=>['required',Rule::in(['auxiliar','asociado'])],
            'sim_start'=>['required','date_format:Y-m-d'],
            'sim_end'=>['nullable','date_format:Y-m-d','after_or_equal:sim_start'],
        ]);
        $rule=$catalog['rules'][$v['rule']];
        if(!in_array($v['bonus'],array_column($rule['bonus'],0),true)) throw ValidationException::withMessages(['bonus'=>'Bonificación incompatible con el subcriterio.']);
        $m=[
            'id'=>'simulation','rule'=>$v['rule'],'title'=>'Simulación','date'=>$v['date'],'start'=>$v['start']??$v['date'],
            'qty'=>$v['qty']??null,'role'=>$v['role'],'bonus'=>$v['bonus'],'c'=>$v['c']??null,'cmin'=>$v['cmin']??null,'d'=>$v['d']??null,
            'special'=>(bool)($v['special']??false),'language'=>$v['language']??'',
            'confirmed'=>true,'approved'=>true,'hashes'=>['simulation-only'],
        ];
        $result=$this->engine->calculate([$m],['category'=>$v['sim_category'],'start'=>$v['sim_start'],'end'=>$v['sim_end']??null],$catalog['regulation']->id);
        return view('inudi.simulator',['catalog'=>$catalog,'period'=>$period,'result'=>$result,'input'=>$v]);
    }
}
