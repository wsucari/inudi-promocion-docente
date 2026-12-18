<?php

namespace App\Services\Inudi;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class DossierService
{
    public function __construct(private RegulationCatalog $catalog,private ScoreEngine $engine) {}

    public function disk()
    {
        return Storage::build(['driver'=>'local','root'=>config('inudi_documents.root'),'visibility'=>'private','throw'=>true]);
    }
    public function period(int $userId): ?object
    {
        return app(PeriodService::class)->current($userId);
    }
    public function ownMerit(int $userId,int $id): object
    {
        $period=$this->period($userId);abort_unless($period,404);
        $merit=DB::table('merits as m')->join('evaluation_periods as p','p.id','=','m.evaluation_period_id')
            ->join('regulation_subcriteria as s','s.id','=','m.regulation_subcriterion_id')
            ->where('m.id',$id)->where('p.user_id',$userId)->where('p.id',$period->id)
            ->select('m.*','p.user_id','p.regulation_id','s.code as rule')->first();
        abort_unless($merit,404);
        return $merit;
    }
    public function ownDocument(int $userId,int $id): object
    {
        $period=$this->period($userId);abort_unless($period,404);
        $doc=DB::table('merit_documents as d')->join('merits as m','m.id','=','d.merit_id')->join('evaluation_periods as p','p.id','=','m.evaluation_period_id')
            ->where('d.id',$id)->where('p.user_id',$userId)->where('p.id',$period->id)->whereNull('d.removed_at')->select('d.*','p.user_id','p.id as period_id','m.id as merit_id','m.archived_at')->first();
        abort_unless($doc,404);
        return $doc;
    }
    public function documents(int $meritId): array
    {
        return DB::table('merit_documents')->where('merit_id',$meritId)->whereNull('removed_at')->orderBy('id')->get()->all();
    }
    public function existingDocument(object $d,int $userId,int $periodId,int $meritId): bool
    {
        $prefix='users/'.$userId.'/periods/'.$periodId.'/merits/'.$meritId.'/';
        if(!str_starts_with($d->storage_path,$prefix))return false;
        $name=substr($d->storage_path,strlen($prefix));
        if(!preg_match('/^[0-9a-f-]{36}\.(?:pdf|png|jpe?g|docx|xlsx)$/D',$name))return false;
        return $this->disk()->exists($d->storage_path);
    }
    public function snapshot(int $userId): ?array
    {
        $p=$this->period($userId);
        if(!$p)return null;
        $catalog=$this->catalog->load((int)$p->regulation_id);
        $merits=DB::table('merits as m')->join('regulation_subcriteria as s','s.id','=','m.regulation_subcriterion_id')
            ->where('m.evaluation_period_id',$p->id)->select('m.*','s.code as rule')->orderBy('m.end_date')->orderBy('m.id')->get()->all();
        $documents=DB::table('merit_documents as d')->join('merits as m','m.id','=','d.merit_id')
            ->where('m.evaluation_period_id',$p->id)->whereNull('d.removed_at')->select('d.*')->orderBy('d.id')->get()->groupBy('merit_id');
        $rows=[];$details=[];
        foreach($merits as $m){
            $docs=$documents->get($m->id,collect())->all();$hashes=[];$missing=false;
            foreach($docs as $d){
                $d->available=$this->existingDocument($d,$userId,(int)$p->id,(int)$m->id);
                if($d->available)$hashes[]=$d->sha256;else $missing=true;
            }
            $rows[]=[
                'id'=>(string)$m->id,'rule'=>$m->rule,'title'=>$m->title,'date'=>$m->end_date,'start'=>$m->start_date,
                'created'=>$m->created_at,'qty'=>(float)$m->quantity,'role'=>$m->author_role,'bonus'=>$m->bonus_code,
                'ref'=>$m->identifier??'','language'=>$m->language??'','c'=>$m->load_average,'cmin'=>$m->load_min,
                'd'=>$m->performance_average,'special'=>(bool)$m->special_load,
                'confirmed'=>(bool)$m->confirmed && !$missing,'approved'=>(bool)$m->bonus_confirmed,
                'archived'=>$m->archived_at!==null,'hashes'=>$hashes,
            ];
            $details[$m->id]=['merit'=>$m,'documents'=>$docs,'missing'=>$missing,'rule'=>$catalog['rules'][$m->rule]??null];
        }
        $scores=$this->engine->calculate($rows,['category'=>$p->category,'start'=>$p->category_start,'end'=>$p->period_end],(int)$p->regulation_id);
        foreach($details as $id=>&$detail)$detail['score']=$scores['results'][(string)$id]??null;
        unset($detail);
        return ['period'=>$p,'catalog'=>$catalog,'merits'=>$details,'scores'=>$scores];
    }
    private function displayName(UploadedFile $file): string
    {
        $name=preg_replace('#[\\\\/\x00-\x1f\x7f]#u','_', $file->getClientOriginalName());
        return mb_substr(trim($name?:'documento'),0,230);
    }
    public function save(int $userId,object $period,array $record,array $files,?object $old=null): int
    {
        if((int)$period->user_id!==$userId || ($old && (int)$old->evaluation_period_id!==(int)$period->id))abort(404);
        app(DocumentSecurity::class)->checkBatch($userId,$files);
        $written=[];
        try{
            return DB::transaction(function()use($userId,$period,$record,$files,$old,&$written){
                $current=$this->period($userId);
                abort_unless($current && (int)$current->id===(int)$period->id,409,'El expediente seleccionado ha cambiado. Actualice la página.');
                $bytes=DB::table('merit_documents as d')->join('merits as m','m.id','=','d.merit_id')->join('evaluation_periods as p','p.id','=','m.evaluation_period_id')->where('p.user_id',$userId)->sum('d.size_bytes');
                if($bytes+array_sum(array_map(fn($f)=>$f->getSize(),$files))>config('inudi_documents.max_user_bytes') && $files)throw ValidationException::withMessages(['files'=>'Se alcanzó la cuota documental de 5 GB. Consulte al administrador.']);
                if($old){
                    $fresh=$this->ownMerit($userId,(int)$old->id);
                    abort_if($fresh->archived_at!==null,409,'Restaure el mérito antes de editar.');
                    $id=(int)$fresh->id;
                    DB::table('merits')->where('id',$id)->where('evaluation_period_id',$period->id)->update($record+['updated_at'=>now()]);
                }else $id=DB::table('merits')->insertGetId($record+['evaluation_period_id'=>$period->id,'created_at'=>now(),'updated_at'=>now()]);
                $existing=$this->documents($id);
                if(count($existing)+count($files)>config('inudi_documents.max_files_per_merit'))throw ValidationException::withMessages(['files'=>'Máximo 12 evidencias activas por mérito.']);
                $hashes=array_fill_keys(array_column($existing,'sha256'),true);
                $folder="users/{$userId}/periods/{$period->id}/merits/{$id}";
                foreach($files as $file){
                    if(!$file instanceof UploadedFile || !$file->isValid())throw ValidationException::withMessages(['files'=>'Archivo inválido.']);
                    $hash=hash_file('sha256',$file->getRealPath());
                    if(!$hash)throw new RuntimeException('No se pudo calcular la huella del archivo.');
                    if(isset($hashes[$hash]))throw ValidationException::withMessages(['files'=>'Archivo idéntico a otra evidencia del mismo mérito.']);
                    $hashes[$hash]=true;
                    $ext=strtolower($file->getClientOriginalExtension());
                    if(!in_array($ext,['pdf','png','jpg','jpeg'],true))throw ValidationException::withMessages(['files'=>'Extensión no admitida.']);
                    $filename=Str::uuid().'.'.$ext;
                    $path=$this->disk()->putFileAs($folder,$file,$filename);
                    if(!$path)throw new RuntimeException('No se pudo guardar el documento.');
                    $written[]=$path;
                    $docId=DB::table('merit_documents')->insertGetId([
                        'merit_id'=>$id,'original_name'=>$this->displayName($file),'storage_path'=>$path,'mime_type'=>$file->getMimeType()??'application/octet-stream',
                        'size_bytes'=>$file->getSize(),'sha256'=>$hash,'created_at'=>now(),'updated_at'=>now(),
                    ]);
                    $this->audit($userId,$id,'adjuntar',$docId);
                }
                if(!$existing && !$files)throw ValidationException::withMessages(['files'=>'Adjunte por lo menos un documento probatorio.']);
                $this->audit($userId,$id,$old?'editar':'registrar');
                return $id;
            });
        }catch(\Throwable $e){
            foreach($written as $path){try{$this->disk()->delete($path);}catch(\Throwable $ignored){report($ignored);}}
            throw $e;
        }
    }
    public function audit(int $userId,int $meritId,string $action,?int $docId=null):void
    {
        DB::table('merit_audit_logs')->insert(['user_id'=>$userId,'merit_id'=>$meritId,'action'=>$action,'merit_document_id'=>$docId,'created_at'=>now()]);
    }
    public function archive(int $userId,int $id,bool $archived):void
    {
        DB::transaction(function()use($userId,$id,$archived){
            $m=$this->ownMerit($userId,$id);
            DB::table('merits')->where('id',$m->id)->update(['archived_at'=>$archived?now():null,'updated_at'=>now()]);
            $this->audit($userId,$id,$archived?'archivar':'restaurar');
        });
    }
    public function detach(int $userId,int $id):void
    {
        DB::transaction(function()use($userId,$id){
            $d=$this->ownDocument($userId,$id);
            abort_if($d->archived_at!==null,409,'Restaure el mérito antes de modificar evidencias.');
            DB::table('merit_documents')->where('id',$d->id)->update(['removed_at'=>now(),'updated_at'=>now()]);
            DB::table('merits')->where('id',$d->merit_id)->update(['confirmed'=>false,'bonus_confirmed'=>false,'updated_at'=>now()]);
            $this->audit($userId,(int)$d->merit_id,'desvincular',$id);
        });
    }
}
