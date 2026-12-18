<?php

namespace App\Http\Controllers\Inudi;

use App\Http\Controllers\Controller;
use App\Services\Inudi\ExportService;
use Illuminate\Http\Request;

final class ExportController extends Controller
{
    public function __construct(private ExportService $exports) {}
    public function index(Request $request)
    {
        $data=$this->exports->data($request->user());
        if(!$data)return redirect()->route('inudi.period.edit')->with('status','Configure primero su evaluación.');
        return response()->view('inudi.exports',compact('data'))->header('Cache-Control','private, no-store');
    }
    public function download(Request $request,string $type)
    {
        $data=$this->exports->data($request->user());
        if(!$data)return redirect()->route('inudi.period.edit')->with('status','Configure primero su evaluación.');
        if($request->has('period_id'))abort_unless(is_scalar($request->input('period_id')) && (string)$request->input('period_id')===(string)$data['period']->id,409,'El expediente seleccionado ha cambiado. Actualice la página.');
        $path=$this->exports->build($data,$type);
        $mime=match($type){'pdf'=>'application/pdf','xlsx'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','zip'=>'application/zip'};
        clearstatcache(true,$path);
        return response()->download($path,$this->exports->filename($data,$type),[
            'Content-Type'=>$mime,'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff',
        ])->deleteFileAfterSend(true);
    }
}
