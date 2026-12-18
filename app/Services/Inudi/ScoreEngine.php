<?php

namespace App\Services\Inudi;

use DateTimeImmutable;
use InvalidArgumentException;

final class ScoreEngine
{
    public function __construct(private RegulationCatalog $catalog) {}

    private function norm(string $s): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u',' ',$s) ?? $s),'UTF-8');
    }

    private function date(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$value)) return null;
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
        return $d && $d->format('Y-m-d')===$value ? $value : null;
    }

    private function number(mixed $value,float $min,float $max): ?float
    {
        return is_numeric($value) && is_finite((float)$value) && (float)$value >= $min && (float)$value <= $max ? (float)$value : null;
    }

    private function monthAfter(string $date): string
    {
        $d=new DateTimeImmutable($date);
        $next=$d->modify('first day of next month');
        return $next->setDate((int)$next->format('Y'),(int)$next->format('m'),min((int)$d->format('d'),(int)$next->format('t')))->format('Y-m-d');
    }

    /** All evidence flags must originate in the authenticated document workflow.
     * The calculator itself is not a certification authority. */
    public function calculate(array $merits,array $period,?int $regulationId=null): array
    {
        $cat=$this->catalog->load($regulationId);
        $rules=$cat['rules'];
        $totals=[];
        foreach($cat['criteria'] as $criterion) $totals[$criterion['id']]=$criterion+['raw'=>0.0,'score'=>0.0];
        $today=now('America/Lima')->format('Y-m-d');
        $from=$this->date($period['start']??null);
        $until=empty($period['end']) ? $today : $this->date($period['end']);
        $validPeriod=$from && $until && $from<=$until;
        // Ordering is deterministic. Never trust a user-entered "computed score".
        usort($merits,fn($a,$b)=>[(string)($a['date']??''),(string)($a['created']??''),(string)($a['id']??'')]<=>[(string)($b['date']??''),(string)($b['created']??''),(string)($b['id']??'')]);
        $out=[];$used=[];$intervals=[];$groups=[];$seen=[];
        foreach($merits as $m) {
            $id=(string)($m['id']??'');
            if ($id==='' || isset($out[$id])) throw new InvalidArgumentException('Cada mérito requiere un identificador único.');
            $r=$rules[$m['rule']??'']??null;
            $s=['base'=>0.0,'bonus'=>0.0,'raw'=>0.0,'score'=>0.0,'status'=>'Pendiente','reason'=>''];
            $reject=function(string $state,string $reason) use(&$s,&$out,$id){$s['status']=$state;$s['reason']=$reason;$out[$id]=$s;};
            if (!$r) {$reject('No computa','Subcriterio no perteneciente al reglamento.');continue;}
            if (!empty($m['archived'])) {$reject('Archivado','No se computa.');continue;}
            $end=$this->date($m['date']??null);$start=$this->date($m['start']??$end);
            if (!$start || !$end || $start>$end || $end>$today) {$reject('Pendiente','Fechas inválidas o futuras.');continue;}
            if ($totals[$r['c']]['period_restricted'] && (!$validPeriod || $start<$from || $end>$until)) {$reject('Fuera de periodo','El mérito debe pertenecer a la categoría actual.');continue;}
            $hashes=array_values(array_filter($m['hashes']??[],fn($h)=>is_string($h)&&$h!==''));
            if (($m['confirmed']??false)!==true || !$hashes) {$reject('Pendiente','Falta evidencia o comprobación documental.');continue;}
            $bonusCode=(string)($m['bonus']??'none');$bonus=null;
            foreach($r['bonus'] as $b) if ($b[0]===$bonusCode) $bonus=(float)$b[2];
            if ($bonus===null || ($bonusCode!=='none' && ($m['approved']??false)!==true)) {$reject('Pendiente','Bonificación no acreditada o no aplicable.');continue;}
            if (in_array($r['code'],['3b','3c'],true)&&$end<$this->monthAfter($start)) {$reject('No computa','Curso inferior a un mes.');continue;}
            $ref=preg_replace('/^(?:https?:\/\/(?:dx\.)?doi\.org\/|doi:\s*)/i','',$this->norm((string)($m['ref']??'')));
            $keys=array_map(fn($hash)=>'file:'.$hash,$hashes);
            if($ref!=='') $keys[]='ref:'.$ref;
            if(!empty($m['title'])) $keys[]='title:'.$this->norm((string)$m['title']).'|'.$end;
            if(array_intersect_key($seen,array_fill_keys($keys,true))) {$reject('Duplicado','Coincide con otro mérito contabilizado.');continue;}
            if($r['parallel'] && array_filter($intervals,fn($i)=>$start<=$i[1]&&$end>=$i[0])) {$reject('No computa','Capacitación simultánea (criterio III a–f).');continue;}
            $qty=$r['unit']==='documento'?1.0:$this->number($m['qty']??null,.01,120);
            if($qty===null || (in_array($r['unit'],['créditos','semestres','semestres concluidos'],true)&&floor($qty)!==$qty)) {$reject('Pendiente','Cantidad no válida.');continue;}
            if(($m['role']??'author')==='co'&&$r['co']===null) {$reject('Pendiente','Coautoría no prevista para este subcriterio.');continue;}
            $allowed=$r['max']===null?$qty:min($qty,max(0,$r['max']-($used[$r['code']]??0)));
            if($allowed<=0) {$reject('Tope subcriterio','Límite de cantidad alcanzado.');continue;}
            $base=$allowed*(($m['role']??'author')==='co'?$r['co']:$r['rate']);
            if($r['formula']==='load'){
                $c=$this->number($m['c']??null,0,80);$min=$this->number($m['cmin']??null,0,80);
                if($c===null||$min===null){$reject('Pendiente','Faltan promedios de carga válidos.');continue;}
                if(!empty($m['special'])){$c=max(14,$c);$min=14;}
                $base=max(0,($c-$min)*1.2);
            }
            if($r['formula']==='performance'){
                $d=$this->number($m['d']??null,0,20);
                if($d===null){$reject('Pendiente','Promedio D inválido.');continue;}
                $base=max(0,($d-10)*.5);
            }
            $group=null;
            if($r['group']==='language'){
                $language=$this->norm((string)($m['language']??''));
                if($language===''){$reject('Pendiente','Identifique el idioma.');continue;}
                $group='language:'.$language;
            }elseif($r['group']) $group=$r['group'];
            $s['base']=round($base,4);$s['bonus']=round($bonus,4);$s['raw']=round($base+$bonus,4);
            if($group && isset($groups[$group])){
                $old=$groups[$group];
                if($out[$old]['raw'] >= $s['raw']){$reject('No acumulable','Se conserva el mayor puntaje del grupo.');continue;}
                $out[$old]['status']='No acumulable';$out[$old]['reason']='Superado por mérito de mayor puntaje.';
            }
            if($group)$groups[$group]=$id;
            $used[$r['code']]=($used[$r['code']]??0)+$allowed;
            foreach($keys as $k)$seen[$k]=true;
            if($r['parallel'])$intervals[]=[$start,$end];
            $s['status']='Computable';$s['reason']=$allowed<$qty?'Cantidad parcialmente reconocida por tope.':'';
            $out[$id]=$s;
        }
        foreach($merits as $m){
            $id=(string)$m['id'];$s=&$out[$id];
            if($s['status']!=='Computable'){unset($s);continue;}
            $t=&$totals[$rules[$m['rule']]['c']];
            $t['raw']=round($t['raw']+$s['raw'],4);
            $s['score']=round(min($s['raw'],max(0,$t['cap']-$t['score'])),4);
            $t['score']=round($t['score']+$s['score'],4);
            if($s['score']<$s['raw']){$s['status']='Tope criterio';$s['reason']=trim($s['reason'].' Tope máximo del criterio aplicado.');}
            unset($s,$t);
        }
        return ['total'=>round(array_sum(array_column($totals,'score')),4),'threshold'=>($period['category']??'auxiliar')==='asociado'?60:50,'totals'=>array_values($totals),'results'=>$out,'period_valid'=>(bool)$validPeriod];
    }
}
