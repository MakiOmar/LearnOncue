<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Step 1: Migrate existing educational_stages with school_type_id to the pivot table
        $stages = DB::table('educational_stages')->whereNotNull('school_type_id')->get();
        
        foreach ($stages as $stage) {
            DB::table('educational_stage_school_types')->insert([
                'educational_stage_id' => $stage->id,
                'school_type_id' => $stage->school_type_id,
                'is_required' => false,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Step 2: For stages that don't have a school_type_id, assign them to all school types
        $stagesWithoutSchoolType = DB::table('educational_stages')->whereNull('school_type_id')->get();
        $allSchoolTypes = DB::table('school_types')->get();
        
        foreach ($stagesWithoutSchoolType as $stage) {
            foreach ($allSchoolTypes as $schoolType) {
                DB::table('educational_stage_school_types')->insert([
                    'educational_stage_id' => $stage->id,
                    'school_type_id' => $schoolType->id,
                    'is_required' => false,
                    'sort_order' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Step 3: Drop the school_type_id column from educational_stages
        Schema::table('educational_stages', function (Blueprint $table) {
            $table->dropForeign(['school_type_id']);
            $table->dropColumn('school_type_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Re-add the school_type_id column
        Schema::table('educational_stages', function (Blueprint $table) {
            $table->foreignId('school_type_id')->nullable()->constrained('school_types')->onDelete('set null');
        });

        // Migrate data back (take the first school type from pivot table)
        $pivotData = DB::table('educational_stage_school_types')
            ->select('educational_stage_id', DB::raw('MIN(school_type_id) as school_type_id'))
            ->groupBy('educational_stage_id')
            ->get();

        foreach ($pivotData as $data) {
            DB::table('educational_stages')
                ->where('id', $data->educational_stage_id)
                ->update(['school_type_id' => $data->school_type_id]);
        }

        // Clear the pivot table
        DB::table('educational_stage_school_types')->truncate();
    }
};
