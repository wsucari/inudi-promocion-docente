<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('data/rr-2989-2025-anexo2-v1.json');
        $json = file_get_contents($file);
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        if (count($data['criteria']) !== 14 || count($data['rules']) !== 86 || array_sum(array_column($data['criteria'], 'cap')) !== 100) {
            throw new RuntimeException('El catálogo normativo no coincide con los controles esperados.');
        }
        Schema::create('regulations', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->date('approved_at');
            $table->string('source');
            $table->string('source_sha256', 64);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('regulation_criteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regulation_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('name');
            $table->decimal('cap', 8, 4);
            $table->boolean('period_restricted')->default(true);
            $table->unique(['regulation_id','number']);
        });
        Schema::create('regulation_subcriteria', function (Blueprint $table) {
            $table->id();
            $table->foreignId('regulation_criterion_id')->constrained('regulation_criteria')->restrictOnDelete();
            $table->string('code', 20);
            $table->string('name');
            $table->string('unit', 40);
            $table->decimal('rate', 8, 4);
            $table->decimal('coauthor_rate', 8, 4)->nullable();
            $table->decimal('max_quantity', 8, 4)->nullable();
            $table->string('formula', 30)->nullable();
            $table->string('exclusive_group', 30)->nullable();
            $table->boolean('no_parallel')->default(false);
            $table->json('bonuses')->nullable();
            $table->text('proof')->nullable();
            $table->unique(['regulation_criterion_id','code']);
        });
        Schema::create('evaluation_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('regulation_id')->constrained()->restrictOnDelete();
            $table->string('category', 20);
            $table->date('category_start');
            $table->date('period_end')->nullable();
            $table->string('faculty')->nullable();
            $table->string('department')->nullable();
            $table->json('requirements')->nullable();
            $table->timestamps();
        });
        $id = DB::table('regulations')->insertGetId([
            'code'=>$data['code'],'name'=>$data['name'],'approved_at'=>$data['approved'],'source'=>$data['source'],
            'source_sha256'=>hash('sha256',$json),'active'=>true,'created_at'=>now(),'updated_at'=>now(),
        ]);
        $criteria = [];
        foreach ($data['criteria'] as $item) {
            $criteria[$item['id']] = DB::table('regulation_criteria')->insertGetId([
                'regulation_id'=>$id,'number'=>$item['id'],'name'=>$item['label'],'cap'=>$item['cap'],
                'period_restricted'=>!in_array($item['id'],[1,12],true),
            ]);
        }
        foreach ($data['rules'] as $rule) {
            DB::table('regulation_subcriteria')->insert([
                'regulation_criterion_id'=>$criteria[$rule['c']],'code'=>$rule['id'],'name'=>$rule['label'],
                'unit'=>$rule['unit'],'rate'=>$rule['rate'],'coauthor_rate'=>$rule['co']??null,
                'max_quantity'=>$rule['max']??null,'formula'=>$rule['formula']??null,'exclusive_group'=>$rule['group']??null,
                'no_parallel'=>$rule['parallel']??false,'bonuses'=>isset($rule['bonus'])?json_encode($data['bonus'][$rule['bonus']],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE):null,
                'proof'=>$rule['proof']??'Acredite el mérito, su pertinencia y las condiciones del Anexo 2.',
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('evaluation_periods');
        Schema::dropIfExists('regulation_subcriteria');
        Schema::dropIfExists('regulation_criteria');
        Schema::dropIfExists('regulations');
    }
};
