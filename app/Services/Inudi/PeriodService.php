<?php

namespace App\Services\Inudi;

use Illuminate\Support\Facades\DB;

final class PeriodService
{
    public function current(int $uid): ?object
    {
        return DB::table('evaluation_periods')->where('user_id',$uid)->whereNull('archived_at')->orderByDesc('selected')->orderByDesc('id')->first();
    }
    public function own(int $uid,int $id):object
    {
        $p=DB::table('evaluation_periods')->where('user_id',$uid)->where('id',$id)->first();
        abort_unless($p,404);
        return $p;
    }
    public function list(int $uid):array
    {
        return DB::table('evaluation_periods as p')->where('p.user_id',$uid)
            ->select('p.*')->selectSub(DB::table('merits')->selectRaw('COUNT(*)')->whereColumn('evaluation_period_id','p.id'),'merit_count')
            ->orderByRaw('CASE WHEN p.archived_at IS NULL THEN 0 ELSE 1 END')->orderByDesc('p.selected')->orderByDesc('p.id')->get()->all();
    }
    private function choose(int $uid,int $id):void
    {
        DB::table('evaluation_periods')->where('user_id',$uid)->update(['selected'=>false]);
        DB::table('evaluation_periods')->where('user_id',$uid)->where('id',$id)->whereNull('archived_at')->update(['selected'=>true]);
    }
    public function create(int $uid,array $data):int
    {
        return DB::transaction(function()use($uid,$data){
            $id=DB::table('evaluation_periods')->insertGetId($data+['user_id'=>$uid,'created_at'=>now(),'updated_at'=>now()]);
            $this->choose($uid,$id);
            return $id;
        });
    }
    public function select(int $uid,int $id):void
    {
        DB::transaction(function()use($uid,$id){
            $p=$this->own($uid,$id);
            abort_if($p->archived_at!==null,409,'Restaure el expediente antes de seleccionarlo.');
            $this->choose($uid,$id);
        });
    }
    public function rename(int $uid,int $id,string $title):void
    {
        DB::transaction(function()use($uid,$id,$title){
            $p=$this->own($uid,$id);
            abort_if($p->archived_at!==null,409,'Restaure el expediente antes de editarlo.');
            DB::table('evaluation_periods')->where('id',$id)->where('user_id',$uid)->update(['title'=>$title,'updated_at'=>now()]);
        });
    }
    public function archive(int $uid,int $id,bool $archived):void
    {
        DB::transaction(function()use($uid,$id,$archived){
            $p=$this->own($uid,$id);
            $current=$this->current($uid);
            DB::table('evaluation_periods')->where('id',$id)->where('user_id',$uid)->update(['archived_at'=>$archived?now():null,'selected'=>false,'updated_at'=>now()]);
            if(!$archived && !$current){$this->choose($uid,$id);return;}
            if($archived && $current && (int)$current->id===$id){
                $next=$this->current($uid);
                if($next)$this->choose($uid,(int)$next->id);
            }elseif($current && $current->archived_at===null)$this->choose($uid,(int)$current->id);
        });
    }
}
