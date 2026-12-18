<?php

namespace App\Http\Controllers\Inudi;

use App\Http\Controllers\Controller;
use App\Services\Inudi\PeriodService;
use App\Services\Inudi\RegulationCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class PeriodController extends Controller
{
    public function __construct(private PeriodService $periods,private RegulationCatalog $catalog){}
    public function index(Request $request)
    {
        $uid=(int)$request->user()->id;
        return response()->view('inudi.period-list',['periods'=>$this->periods->list($uid),'current'=>$this->periods->current($uid)])->header('Cache-Control','private, no-store');
    }
    public function store(Request $request)
    {
        $v=$request->validate(['title'=>['required','string','max:160'],'category'=>['required',Rule::in(['auxiliar','asociado'])],
            'start'=>['required','date_format:Y-m-d','before_or_equal:today'],'end'=>['nullable','date_format:Y-m-d','after_or_equal:start']]);
        $this->periods->create((int)$request->user()->id,['title'=>$v['title'],'category'=>$v['category'],'category_start'=>$v['start'],'period_end'=>$v['end']??null,'regulation_id'=>$this->catalog->active()->id]);
        return redirect()->route('inudi.period.edit')->with('status','Expediente creado y seleccionado. Complete sus datos y requisitos.');
    }
    public function select(Request $request,int $period)
    {
        $this->periods->select((int)$request->user()->id,$period);
        return redirect()->route('inudi.dossier')->with('status','Expediente seleccionado.');
    }
    public function rename(Request $request,int $period)
    {
        $v=$request->validate(['title'=>['required','string','max:160']]);
        $this->periods->rename((int)$request->user()->id,$period,$v['title']);
        return back()->with('status','Nombre actualizado.');
    }
    public function archive(Request $request,int $period)
    {
        $request->validate(['archived'=>['required','boolean']]);
        $this->periods->archive((int)$request->user()->id,$period,$request->boolean('archived'));
        return back()->with('status',$request->boolean('archived')?'Expediente archivado. Registros y archivos conservados.':'Expediente restaurado.');
    }
}
