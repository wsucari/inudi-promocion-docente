<?php

namespace App\Http\Controllers\Inudi;

use App\Http\Controllers\Controller;
use App\Services\Inudi\DossierService;
use App\Services\Inudi\RegulationCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class DossierController extends Controller
{
    public function __construct(private DossierService $dossiers,private RegulationCatalog $catalog){}
    public function index(Request $request)
    {
        $snapshot=$this->dossiers->snapshot((int)$request->user()->id);
        $q=$request->query('q','');$q=is_string($q)?mb_substr(trim($q),0,100):'';
        $criterion=$request->query('criterion',0);$criterion=is_scalar($criterion)?(int)$criterion:0;
        $status=$request->query('status','active');$status=is_string($status)?$status:'active';
        $filtered=array_filter($snapshot['merits']??[],function($x)use($q,$criterion,$status){
            $m=$x['merit'];$s=$x['score'];
            if($criterion && $x['rule']['c']!==$criterion)return false;
            if($q!=='' && !str_contains(mb_strtolower($m->title.' '.($m->identifier??'').' '.($m->institution??'')),mb_strtolower($q)))return false;
            return match($status){
                'archived'=>$m->archived_at!==null,
                'all'=>true,
                'observed'=>$m->archived_at===null&&!in_array($s['status'],['Computable','Tope criterio'],true),
                default=>$m->archived_at===null
            };
        });
        return view('inudi.dossier',compact('snapshot','filtered','q','criterion','status'));
    }
    public function create(Request $request)
    {
        $p=$this->dossiers->period((int)$request->user()->id);
        if(!$p)return redirect()->route('inudi.period.edit')->with('status','Configure primero su periodo de evaluación.');
        return view('inudi.merit-form',['catalog'=>$this->catalog->load((int)$p->regulation_id),'merit'=>null,'documents'=>[],'period'=>$p]);
    }
    public function store(Request $request)
    {
        $uid=(int)$request->user()->id;
        $p=$this->dossiers->period($uid);
        if(!$p)return redirect()->route('inudi.period.edit')->with('status','Configure primero su periodo.');
        if($request->has('period_id'))abort_unless(is_scalar($request->input('period_id')) && (string)$request->input('period_id')===(string)$p->id,409,'El expediente seleccionado ha cambiado. Actualice la página.');
        [$record,$files]=$this->validated($request,$p);
        $this->dossiers->save($uid,$p,$record,$files);
        return redirect()->route('inudi.dossier')->with('status','Mérito registrado y calificación recalculada.');
    }
    public function edit(Request $request,int $merit)
    {
        $m=$this->dossiers->ownMerit((int)$request->user()->id,$merit);
        abort_if($m->archived_at!==null,409,'Restaure el mérito antes de editar.');
        return view('inudi.merit-form',['catalog'=>$this->catalog->load((int)$m->regulation_id),'merit'=>$m,'documents'=>$this->dossiers->documents($merit),'period'=>$this->dossiers->period((int)$request->user()->id)]);
    }
    public function update(Request $request,int $merit)
    {
        $uid=(int)$request->user()->id;$m=$this->dossiers->ownMerit($uid,$merit);
        $p=$this->dossiers->period($uid);
        abort_unless($p && (int)$p->id===(int)$m->evaluation_period_id,404);
        if($request->has('period_id'))abort_unless(is_scalar($request->input('period_id')) && (string)$request->input('period_id')===(string)$p->id,409,'El expediente seleccionado ha cambiado. Actualice la página.');
        [$record,$files]=$this->validated($request,$p);
        $this->dossiers->save($uid,$p,$record,$files,$m);
        return redirect()->route('inudi.dossier')->with('status','Mérito actualizado y puntajes recalculados.');
    }
    public function archive(Request $request,int $merit)
    {
        $request->validate(['archived'=>['required','boolean']]);
        $this->dossiers->archive((int)$request->user()->id,$merit,$request->boolean('archived'));
        return back()->with('status',$request->boolean('archived')?'Mérito archivado. Los archivos se conservan.':'Mérito restaurado.');
    }
    public function detach(Request $request,int $document)
    {
        $this->dossiers->detach((int)$request->user()->id,$document);
        return back()->with('status','Evidencia desvinculada; original conservado. Vuelva a comprobar el mérito.');
    }
    public function download(Request $request,int $document)
    {
        $uid=(int)$request->user()->id;$d=$this->dossiers->ownDocument($uid,$document);
        abort_unless($this->dossiers->existingDocument($d,$uid,(int)$d->period_id,(int)$d->merit_id),404);
        app(\App\Services\Inudi\DocumentSecurity::class)->checkStored($uid,$this->dossiers->disk()->path($d->storage_path),$d->sha256,(int)$d->size_bytes);
        return $this->dossiers->disk()->download($d->storage_path,$d->original_name,['Content-Type'=>'application/octet-stream','X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store']);
    }
    private function validated(Request $request,object $period):array
    {
        $catalog=$this->catalog->load((int)$period->regulation_id);
        $v=$request->validate([
            'rule'=>['required',Rule::in(array_keys($catalog['rules']))],
            'title'=>['required','string','max:240'],
            'date'=>['required','date_format:Y-m-d','before_or_equal:today'],
            'start'=>['nullable','date_format:Y-m-d','before_or_equal:date'],
            'qty'=>['nullable','numeric','min:.01','max:120'],
            'role'=>['required',Rule::in(['author','co'])],
            'bonus'=>['required','string','max:40'],
            'ref'=>['nullable','string','max:200'],
            'institution'=>['nullable','string','max:200'],
            'language'=>['nullable','string','max:80'],
            'c'=>['nullable','numeric','min:0','max:80'],
            'cmin'=>['nullable','numeric','min:0','max:80'],
            'd'=>['nullable','numeric','min:0','max:20'],
            'notes'=>['nullable','string','max:2000'],
            'special'=>['nullable','boolean'],
            'confirmed'=>['nullable','boolean'],
            'approved'=>['nullable','boolean'],
            'files'=>['nullable','array','max:'.config('inudi_documents.max_files_per_batch')],
            'files.*'=>['required','file','max:'.config('inudi_documents.max_file_kb'),'mimes:pdf,jpg,jpeg,png','extensions:pdf,jpg,jpeg,png'],
        ],['files.*.mimes'=>'Formato de documento no admitido.','files.*.max'=>'Cada archivo admite como máximo 20 MB.','files.*.extensions'=>'Extensión de documento no admitida.']);
        $r=$catalog['rules'][$v['rule']];$qty=$r['unit']==='documento'?1:(float)($v['qty']??0);
        if($qty<=0 || (in_array($r['unit'],['créditos','semestres','semestres concluidos'],true)&&floor($qty)!=(float)$qty))throw ValidationException::withMessages(['qty'=>'Cantidad válida requerida. Créditos y semestres deben ser enteros.']);
        if($r['parallel']&&empty($v['start']))throw ValidationException::withMessages(['start'=>'Indique inicio y término de esta capacitación.']);
        if($r['group']==='language'&&empty($v['language']))throw ValidationException::withMessages(['language'=>'Identifique el idioma.']);
        if($r['formula']==='load'&&(!isset($v['c'],$v['cmin'])))throw ValidationException::withMessages(['c'=>'Ingrese ambos promedios de carga.']);
        if($r['formula']==='performance'&&!isset($v['d']))throw ValidationException::withMessages(['d'=>'Ingrese el promedio de desempeño.']);
        if($v['role']==='co'&&$r['co']===null)throw ValidationException::withMessages(['role'=>'Este subcriterio no contempla coautoría.']);
        if(!in_array($v['bonus'],array_column($r['bonus'],0),true))throw ValidationException::withMessages(['bonus'=>'Bonificación no aplicable.']);
        if($v['bonus']!=='none'&&empty($v['notes']))throw ValidationException::withMessages(['notes'=>'Describa el sustento de la bonificación.']);
        $files=$request->file('files',[]);
        if(array_sum(array_map(fn($f)=>$f->getSize(),$files))>config('inudi_documents.max_batch_bytes'))throw ValidationException::withMessages(['files'=>'Máximo 60 MB por envío.']);
        return [[
            'regulation_subcriterion_id'=>$r['id'],'title'=>$v['title'],'start_date'=>$v['start']??$v['date'],'end_date'=>$v['date'],
            'quantity'=>$qty,'author_role'=>$v['role'],'bonus_code'=>$v['bonus'],'identifier'=>$v['ref']??null,'institution'=>$v['institution']??null,
            'language'=>$r['group']==='language'?($v['language']??null):null,'load_average'=>$r['formula']==='load'?($v['c']??null):null,
            'load_min'=>$r['formula']==='load'?($v['cmin']??null):null,'performance_average'=>$r['formula']==='performance'?($v['d']??null):null,
            'special_load'=>$r['formula']==='load'&&(bool)($v['special']??false),'notes'=>$v['notes']??null,
            'confirmed'=>(bool)($v['confirmed']??false),'bonus_confirmed'=>(bool)($v['approved']??false),
        ],$files];
    }
}
