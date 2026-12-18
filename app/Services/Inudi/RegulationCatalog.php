<?php

namespace App\Services\Inudi;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class RegulationCatalog
{
    public function active(): object
    {
        return DB::table('regulations')->where('active',true)->latest('id')->first()
            ?? throw new RuntimeException('No hay un reglamento activo. Ejecute las migraciones.');
    }

    public function load(?int $id = null): array
    {
        $reg = $id ? DB::table('regulations')->find($id) : $this->active();
        abort_unless($reg,404);
        $criteria = DB::table('regulation_criteria')->where('regulation_id',$reg->id)->orderBy('number')->get();
        $rules = DB::table('regulation_subcriteria as s')->join('regulation_criteria as c','c.id','=','s.regulation_criterion_id')
            ->where('c.regulation_id',$reg->id)->select('s.*','c.number as criterion')->orderBy('c.number')->orderBy('s.id')->get();
        $mapped = $rules->mapWithKeys(fn ($r) => [$r->code => [
            'id'=>(int)$r->id,'c'=>(int)$r->criterion,'code'=>$r->code,'label'=>$r->name,
            'unit'=>$r->unit,'rate'=>(float)$r->rate,'co'=>$r->coauthor_rate===null?null:(float)$r->coauthor_rate,
            'max'=>$r->max_quantity===null?null:(float)$r->max_quantity,'formula'=>$r->formula,
            'group'=>$r->exclusive_group,'parallel'=>(bool)$r->no_parallel,'bonus'=>json_decode($r->bonuses ?? '[["none","Sin bonificación",0]]',true,512,JSON_THROW_ON_ERROR),
            'proof'=>$r->proof,
        ]])->all();

        return ['regulation'=>$reg,'criteria'=>$criteria->map(fn ($c)=>['id'=>(int)$c->number,'label'=>$c->name,'cap'=>(float)$c->cap,'period_restricted'=>(bool)$c->period_restricted])->all(),'rules'=>$mapped];
    }
}
