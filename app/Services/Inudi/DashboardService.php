<?php

namespace App\Services\Inudi;

use App\Models\User;

final class DashboardService
{
    public function __construct(private DossierService $dossiers) {}

    public function summarize(User $user): ?array
    {
        abort_unless($user->role==='docente',403);
        $snapshot=$this->dossiers->snapshot((int)$user->id);
        if(!$snapshot)return null;
        $period=$snapshot['period'];
        $score=$snapshot['scores'];
        $active=array_values(array_filter($snapshot['merits'],fn($x)=>$x['merit']->archived_at===null));
        $observed=[];$states=[];$byCriterion=[];$docs=0;$missing=0;
        foreach($active as $x){
            $status=$x['score']['status'];
            $states[$status]=($states[$status]??0)+1;
            $criterion=$x['rule']['c'];
            $byCriterion[$criterion]??=['active'=>0,'observed'=>0];
            $byCriterion[$criterion]['active']++;
            $docs+=count($x['documents']);
            foreach($x['documents'] as $d)if(!$d->available)$missing++;
            if(!in_array($status,['Computable','Tope criterio'],true)){
                $observed[]=$x;
                $byCriterion[$criterion]['observed']++;
            }
        }
        $criteria=[];$totalCapacity=0;
        foreach($score['totals'] as $c){
            $remaining=max(0,round($c['cap']-$c['score'],4));
            $totalCapacity+=$c['cap'];
            $criteria[]=$c+['remaining'=>$remaining,'percent'=>$c['cap']>0?min(100,max(0,$c['score']/$c['cap']*100)):0,
                'active'=>$byCriterion[$c['id']]['active']??0,'observed'=>$byCriterion[$c['id']]['observed']??0];
        }
        $gaps=array_values(array_filter($criteria,fn($c)=>$c['remaining']>0));
        usort($gaps,fn($a,$b)=>($b['remaining']<=>$a['remaining'])?:($a['id']<=>$b['id']));
        usort($observed,fn($a,$b)=>(($b['missing']?1:0)<=>($a['missing']?1:0))?:($b['merit']->id<=>$a['merit']->id));
        $recent=$active;
        usort($recent,fn($a,$b)=>strcmp((string)$b['merit']->updated_at,(string)$a['merit']->updated_at)?:($b['merit']->id<=>$a['merit']->id));
        $declared=json_decode($period->requirements??'{}',true);
        if(!is_array($declared))$declared=[];
        // These are the same seven declarations already stored by Mi evaluación.
        $labels=[
            'degree'=>'Título y grado exigidos',
            'service'=>'Permanencia mínima en la categoría',
            'ratified'=>'Resolución rectoral de ratificación',
            'registered'=>'Habilitación profesional cuando corresponda',
            'training'=>'Capacitación exigida',
            'software'=>'Manejo acreditado de software especializado',
            'research'=>'Trabajo de investigación exigido',
        ];
        $requirements=[];
        foreach($labels as $key=>$label)$requirements[]=['label'=>$label,'declared'=>($declared[$key]??false)===true];
        return [
            'regulation'=>$snapshot['catalog']['regulation']->name,'period'=>$period,'total'=>$score['total'],'threshold'=>$score['threshold'],
            'capacity'=>$totalCapacity,'gap'=>max(0,round($score['threshold']-$score['total'],4)),
            'thresholdMet'=>$score['total']>=$score['threshold'],
            'validPeriod'=>$score['period_valid'],'criteria'=>$criteria,'gaps'=>array_slice($gaps,0,5),
            'saturated'=>count(array_filter($criteria,fn($c)=>$c['remaining']<=0)),
            'active'=>count($active),'archived'=>count($snapshot['merits'])-count($active),
            'documents'=>$docs,'missing'=>$missing,'observedCount'=>count($observed),'states'=>$states,'observed'=>array_slice($observed,0,6),
            'recent'=>array_slice($recent,0,5),'requirements'=>$requirements,
            'declaredCount'=>count(array_filter($requirements,fn($r)=>$r['declared'])),
        ];
    }
}
