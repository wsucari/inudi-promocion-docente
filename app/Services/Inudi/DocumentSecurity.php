<?php

namespace App\Services\Inudi;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final class DocumentSecurity
{
    public function __construct(private MalwareScanner $scanner){}
    public function allowed():array{return ['pdf','jpg','jpeg','png'];}
    private function reject(string $message):never
    {
        throw ValidationException::withMessages(['files'=>$message]);
    }
    public function checkBatch(int $uid,array $files):void
    {
        if(count($files)>config('inudi_documents.max_files_per_batch'))$this->reject('Demasiados archivos por envío.');
        $bytes=0;
        foreach($files as $file){
            if(!$file instanceof UploadedFile||!$file->isValid())$this->reject('No se recibió un documento válido.');
            $size=$file->getSize();
            if($size<1||$size>config('inudi_documents.max_file_kb')*1024)$this->reject('Cada archivo admite como máximo 20 MB y no puede estar vacío.');
            $bytes+=$size;
        }
        if($bytes>config('inudi_documents.max_batch_bytes'))$this->reject('Máximo 60 MB por envío.');
        foreach($files as $file){
            $path=$file->getRealPath();$ext=strtolower($file->getClientOriginalExtension());
            if(!$path||!in_array($ext,$this->allowed(),true))$this->reject('Solo se admiten PDF, JPG y PNG.');
            $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($path);
            $expected=match($ext){'pdf'=>'application/pdf','jpg','jpeg'=>'image/jpeg','png'=>'image/png'};
            if($mime!==$expected)$this->reject('La extensión no coincide con el contenido real.');
            $head=file_get_contents($path,false,null,0,16);
            if($head===false)$this->reject('No se pudo leer el documento.');
            if($ext==='pdf'){
                if(!preg_match('/^%PDF-[0-9]\.[0-9]/D',$head))$this->reject('Cabecera PDF inválida.');
                $tail=file_get_contents($path,false,null,max(0,$file->getSize()-8192));
                if($tail===false||!preg_match('/%%EOF[\x09\x0a\x0c\x0d\x20]*$/D',$tail))$this->reject('PDF incompleto o con contenido añadido después del cierre.');
            }else{
                $signature=$ext==='png'?"\x89PNG\r\n\x1a\n":"\xff\xd8\xff";
                if(!str_starts_with($head,$signature))$this->reject('Cabecera de imagen inválida.');
                $info=@getimagesize($path);
                if(!$info||$info['mime']!==$expected||$info[0]<1||$info[1]<1||$info[0]>12000||$info[1]>12000||$info[0]*$info[1]>40000000)$this->reject('Imagen inválida o de dimensiones excesivas.');
            }
            $result=$this->scanner->scan($path);
            if($result==='infected'){Log::warning('INUDI upload rejected',['user_id'=>$uid,'reason'=>'malware']);$this->reject('El antivirus rechazó el documento.');}
            if($result!=='clean'&&($result!=='not-required'||$this->scanner->required())){Log::warning('INUDI upload rejected',['user_id'=>$uid,'reason'=>'scanner_unavailable']);$this->reject('El antivirus no está disponible. No se guardó ningún archivo. Intente más tarde.');}
        }
    }
    public function checkStored(int $uid,string $path,string $sha256,int $bytes,bool $scan=true):void
    {
        clearstatcache(true,$path);
        if(!is_file($path)||filesize($path)!==$bytes||!hash_equals($sha256,(string)hash_file('sha256',$path))){
            Log::warning('INUDI stored document failed integrity',['user_id'=>$uid]);
            abort(409,'La evidencia no coincide con el original registrado.');
        }
        if(!$scan)return;
        $result=$this->scanner->scan($path);
        if($result==='infected'){Log::warning('INUDI stored document rejected',['user_id'=>$uid,'reason'=>'malware']);abort(403,'La evidencia no puede descargarse.');}
        if($result!=='clean'&&($result!=='not-required'||$this->scanner->required()))abort(503,'El antivirus no está disponible. Intente más tarde.');
    }
}
