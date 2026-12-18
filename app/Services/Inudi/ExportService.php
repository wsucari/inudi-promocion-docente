<?php

namespace App\Services\Inudi;

use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use ZipArchive;

final class ExportService
{
    public function __construct(private DossierService $dossiers) {}

    public function data(User $user): ?array
    {
        $snapshot=$this->dossiers->snapshot((int)$user->id);
        if(!$snapshot)return null;
        $merits=array_values(array_filter($snapshot['merits'],fn($x)=>$x['merit']->archived_at===null));
        usort($merits,fn($a,$b)=>[$a['rule']['c'],$a['rule']['id'],$a['merit']->end_date,$a['merit']->id]<=>[$b['rule']['c'],$b['rule']['id'],$b['merit']->end_date,$b['merit']->id]);
        $docs=[];$totalBytes=0;
        foreach($merits as $i=>&$x){
            $m=$x['merit'];$r=$x['rule'];$x['folio']=sprintf('M%05d',$i+1);
            $folder=sprintf('02_Documentos/%02d_%s/%s_%s/%s', $r['c'], $this->safe($snapshot['catalog']['criteria'][$r['c']-1]['label']??'Criterio',45),$this->safe($r['code'],18),$this->safe($r['label'],35),$x['folio']);
            $x['evidence']=[];$seq=0;
            foreach($x['documents'] as $d){
                $seq++;$ext=strtolower(pathinfo($d->storage_path,PATHINFO_EXTENSION));
                $name=$this->safe(pathinfo($d->original_name,PATHINFO_FILENAME),60);
                $entry=$folder.'/'.sprintf('%02d_D%d_%s.%s',$seq,$d->id,$name,$ext);
                $row=['merit_id'=>$m->id,'folio'=>$x['folio'],'rule'=>$m->rule,'document_id'=>$d->id,'original'=>$d->original_name,'entry'=>$entry,'sha256'=>$d->sha256,'bytes'=>(int)$d->size_bytes,'available'=>(bool)$d->available,'storage_path'=>$d->storage_path];
                $docs[]=$row;$x['evidence'][]=$row;$totalBytes+=(int)$d->size_bytes;
            }
        }
        unset($x);
        return ['person'=>$user->name,'username'=>$user->username,'period'=>$snapshot['period'],'regulation'=>$snapshot['catalog']['regulation']->name,
            'scores'=>$snapshot['scores'],'merits'=>$merits,'documents'=>$docs,'archived'=>count($snapshot['merits'])-count($merits),
            'bytes'=>$totalBytes,'generated'=>now('America/Lima')->format('Y-m-d H:i:s'),'reference'=>Str::uuid()->toString()];
    }

    private function safe(string $s,int $max): string
    {
        $s=trim(preg_replace('/[^A-Za-z0-9_-]+/','_',Str::ascii($s))??'','_-');
        return substr($s?:'documento',0,$max);
    }

    private function verify(array $data,bool $zip): void
    {
        if(count($data['merits'])>config('inudi_exports.max_merits'))throw ValidationException::withMessages(['export'=>'El expediente supera el límite de méritos de una exportación.']);
        if($zip && $data['bytes']>config('inudi_exports.max_zip_bytes'))throw ValidationException::withMessages(['export'=>'El expediente supera los 512 MB de documentos por ZIP. Póngase en contacto con el administrador.']);
        $disk=$this->dossiers->disk();
        foreach($data['documents'] as $d){
            if(!$d['available'])throw ValidationException::withMessages(['export'=>'Falta una evidencia de '.$d['folio'].'. Revise los documentos antes de exportar.']);
            $path=$disk->path($d['storage_path']);
            if(!is_file($path) || filesize($path)!==$d['bytes'] || !hash_equals($d['sha256'],(string)hash_file('sha256',$path)))throw ValidationException::withMessages(['export'=>'No coincide la integridad de una evidencia de '.$d['folio'].'. Revise el original antes de exportar.']);
            if($zip)app(DocumentSecurity::class)->checkStored((int)$data['period']->user_id,$path,$d['sha256'],$d['bytes']);
        }
    }

    private function temp(): string
    {
        $root=config('inudi_exports.root');
        File::ensureDirectoryExists($root,0700,true);
        $p=tempnam($root,'inudi_');
        if($p===false)throw new RuntimeException('No se pudo crear el archivo temporal.');
        @chmod($p,0600);
        return $p;
    }

    public function filename(array $data,string $type): string
    {
        return 'INUDI_'.$this->safe($data['username'],32).'_E'.$data['period']->id.'_'.str_replace(['-',':',' '],['','','_'],$data['generated']).'.'.$type;
    }

    public function build(array $data,string $type): string
    {
        if(!in_array($type,['pdf','xlsx','zip'],true))throw new RuntimeException('Formato desconocido.');
        $this->verify($data,$type==='zip');
        $result=$this->temp();
        try {
            if($type==='pdf')$this->pdf($data,$result);
            elseif($type==='xlsx')$this->excel($data,$result);
            else $this->zip($data,$result);
            return $result;
        } catch(\Throwable $e) {
            @unlink($result);throw $e;
        }
    }

    private function pdf(array $data,string $path): void
    {
        $options=new Options();
        $options->set('isRemoteEnabled',false);
        $options->set('isPhpEnabled',false);
        $options->set('isJavascriptEnabled',false);
        $options->set('defaultFont','DejaVu Sans');
        $options->set('tempDir',config('inudi_exports.root'));
        $options->set('fontCache',config('inudi_exports.root'));
        $pdf=new Dompdf($options);
        $pdf->loadHtml(view('inudi.export-pdf',['data'=>$data])->render(),'UTF-8');
        $pdf->setPaper('A4','portrait');
        $pdf->render();
        $canvas=$pdf->getCanvas();
        $font=$pdf->getFontMetrics()->getFont('DejaVu Sans','normal');
        $canvas->page_text(425,815,'Página {PAGE_NUM} de {PAGE_COUNT}',$font,8,[0.3,0.36,0.43]);
        if(file_put_contents($path,$pdf->output())===false)throw new RuntimeException('No se pudo escribir el PDF.');
    }

    private function row(Worksheet $sheet,int $row,array $cells): void
    {
        foreach(array_values($cells) as $i=>$value){
            $address=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i+1).$row;
            if(is_int($value)||is_float($value))$sheet->setCellValueExplicit($address,$value,DataType::TYPE_NUMERIC);
            else $sheet->setCellValueExplicit($address,(string)($value??''),DataType::TYPE_STRING);
        }
    }
    private function table(Worksheet $sheet,int $start,array $headers,array $rows,array $widths): void
    {
        $this->row($sheet,$start,$headers);
        $last=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $range='A'.$start.':'.$last.$start;
        $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($range)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setRGB('234763');
        foreach($rows as $i=>$r)$this->row($sheet,$start+$i+1,$r);
        $end=$start+count($rows);
        $sheet->getStyle('A'.$start.':'.$last.$end)->getAlignment()->setWrapText(true)->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP);
        $sheet->freezePane('A'.($start+1));
        if($rows)$sheet->setAutoFilter('A'.$start.':'.$last.$end);
        foreach($widths as $i=>$w)$sheet->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i+1))->setWidth($w);
    }

    private function excel(array $d,string $path): void
    {
        $book=new Spreadsheet();
        try {
            $s=$book->getActiveSheet();$s->setTitle('Resumen');
            $p=$d['period'];$score=$d['scores'];
            $meta=[['INUDI Promoción Docente — Autoevaluación',$p->title],['Docente',$d['person']],['Reglamento',$d['regulation']],['Categoría actual',$p->category],['Categoría solicitada',$p->category==='auxiliar'?'asociado':'principal'],['Inicio',$p->category_start],['Corte',$p->period_end??substr($d['generated'],0,10)],['Generado (Lima)',$d['generated']],['Identificador',$d['reference']],['Total computable',$score['total']],['Umbral estimado',$score['threshold']],['Archivados excluidos',$d['archived']]];
            foreach($meta as $i=>$r)$this->row($s,$i+1,$r);
            $s->getStyle('A1')->getFont()->setBold(true)->setSize(15);
            $rows=array_map(fn($c)=>[$c['id'],$c['label'],$c['raw'],$c['score'],$c['cap']],$score['totals']);
            $this->table($s,14,['N.º','Criterio','Bruto','Computable','Máximo'],$rows,[24,70,16,16,16]);
            $s->getStyle('C15:E'.(14+count($rows)))->getNumberFormat()->setFormatCode('0.00');
            $s=$book->createSheet();$s->setTitle('Méritos');
            $rows=[];
            foreach($d['merits'] as $x){$m=$x['merit'];$sc=$x['score'];$rows[]=[$x['folio'],$m->id,$m->rule,$x['rule']['label'],$m->title,$m->institution,$m->identifier,$m->start_date,$m->end_date,(float)$m->quantity,$m->author_role,$m->bonus_code,$sc['base'],$sc['bonus'],$sc['raw'],$sc['score'],$sc['status'],$sc['reason'],$m->notes,count($x['evidence'])];}
            $this->table($s,1,['Folio','ID','Subcriterio','Denominación','Mérito','Institución','Identificador','Inicio','Término','Cantidad','Rol','Bonificación','Base','Extra','Bruto','Computable','Estado','Observación','Sustento','Evidencias'],$rows,[13,9,13,40,50,30,26,14,14,12,13,18,12,12,12,14,22,46,45,12]);
            $s->getStyle('M2:P'.max(2,count($rows)+1))->getNumberFormat()->setFormatCode('0.00');
            $s=$book->createSheet();$s->setTitle('Documentos');
            $rows=array_map(fn($r)=>[$r['folio'],$r['rule'],$r['document_id'],$r['original'],$r['entry'],$r['bytes'],$r['sha256']],$d['documents']);
            $this->table($s,1,['Folio','Subcriterio','ID','Nombre original','Ruta en ZIP','Bytes','SHA-256'],$rows,[13,14,10,46,85,15,70]);
            $book->setActiveSheetIndex(0);
            (new Xlsx($book))->save($path);
        } finally {$book->disconnectWorksheets();}
    }

    private function zip(array $data,string $path): void
    {
        $pdf=$this->temp();$xlsx=null;$zip=null;$opened=false;
        try {
            $xlsx=$this->temp();
            $this->pdf($data,$pdf);$this->excel($data,$xlsx);
            $zip=new ZipArchive();
            if($zip->open($path,ZipArchive::CREATE|ZipArchive::OVERWRITE)!==true)throw new RuntimeException('No se pudo crear el ZIP.');
            $opened=true;
            $add=function(string $source,string $entry)use($zip){if(!$zip->addFile($source,$entry))throw new RuntimeException('No se pudo incorporar '.$entry);};
            $add($pdf,'01_Reportes/Informe_autoevaluacion.pdf');
            $add($xlsx,'01_Reportes/Calificacion_detallada.xlsx');
            $disk=$this->dossiers->disk();
            $manifest=[];
            foreach($data['documents'] as $d){
                $add($disk->path($d['storage_path']),$d['entry']);
                unset($d['storage_path'],$d['available']);$manifest[]=$d;
            }
            $json=json_encode(['reference'=>$data['reference'],'generated_lima'=>$data['generated'],'docente'=>$data['person'],'expediente_id'=>$data['period']->id,'expediente'=>$data['period']->title,'total'=>$data['scores']['total'],'archived_excluded'=>$data['archived'],'documents'=>$manifest],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
            if(!$zip->addFromString('03_Indice/manifest.json',$json)||!$zip->addFromString('LEEME.txt',"INUDI - Autoevaluación de promoción docente\nInforme y hoja de cálculo en 01_Reportes.\nEvidencias activas por criterio, subcriterio y folio en 02_Documentos.\nEl manifiesto conserva nombre original y SHA-256.\nIncluye méritos observados y no computables; excluye archivados y evidencias desvinculadas.\nNo constituye una certificación oficial. Contiene información privada.\n"))throw new RuntimeException('No se pudo incorporar el índice.');
            $ok=$zip->close();$opened=false;
            if(!$ok)throw new RuntimeException('No se pudo finalizar el ZIP.');
        } finally {
            if($opened && $zip){try{$zip->close();}catch(\Throwable $ignored){}}
            @unlink($pdf);if($xlsx!==null)@unlink($xlsx);
        }
    }
}
