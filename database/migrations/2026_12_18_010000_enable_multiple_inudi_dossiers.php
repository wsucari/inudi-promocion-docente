<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if(DB::connection()->getDriverName()!=='sqlite')throw new RuntimeException('Esta migración está diseñada para SQLite.');
        Schema::table('evaluation_periods',function(Blueprint $t){
            $t->string('title',160)->default('Expediente de promoción');
            $t->boolean('selected')->default(false);
            $t->timestamp('archived_at')->nullable();
        });
        // SQLite exposes the existing unique constraint as a named unique index.
        Schema::table('evaluation_periods',fn(Blueprint $t)=>$t->dropUnique(['user_id']));
        DB::table('evaluation_periods')->update(['selected'=>true]);
        DB::statement('CREATE UNIQUE INDEX inudi_selected_period_unique ON evaluation_periods (user_id) WHERE selected = 1');
        Schema::table('evaluation_periods',fn(Blueprint $t)=>$t->index(['user_id','archived_at'],'inudi_period_owner_archive'));
    }

    public function down(): void
    {
        if(DB::table('evaluation_periods')->select('user_id')->groupBy('user_id')->havingRaw('COUNT(*) > 1')->exists())throw new RuntimeException('No puede revertir si existen varios expedientes por docente. Conserve el respaldo.');
        DB::statement('DROP INDEX IF EXISTS inudi_selected_period_unique');
        Schema::table('evaluation_periods',function(Blueprint $t){
            $t->dropIndex('inudi_period_owner_archive');
            $t->dropColumn(['title','selected','archived_at']);
            $t->unique('user_id');
        });
    }
};
