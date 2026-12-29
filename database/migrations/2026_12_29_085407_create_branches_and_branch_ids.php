<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tables whose rows belong to one branch. Existing rows go to the Main Branch. */
    private const BRANCH_TABLES = [
        'school_classes', 'sections', 'subjects', 'students', 'exams', 'fees', 'payments', 'expenses',
        'questions', 'question_papers', 'attendances', 'promotions',
    ];

    /** Head-office (null) rows stay global: notices, study resources and their categories. */
    private const OPTIONAL_BRANCH_TABLES = ['notices', 'study_resources', 'study_resource_categories'];

    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('name_bn', 150)->nullable();
            $table->string('code', 20)->unique();
            $table->string('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $mainId = DB::table('branches')->insertGetId([
            'name' => 'Main Branch', 'name_bn' => 'প্রধান শাখা', 'code' => 'MAIN', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin','branch_manager','accounts','teacher','guardian','student') NOT NULL");
        }

        foreach (['users', ...self::BRANCH_TABLES, ...self::OPTIONAL_BRANCH_TABLES] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->unsignedBigInteger('branch_id')->nullable()->index();
            });
        }

        Schema::table('study_resource_shares', function (Blueprint $t) {
            $t->unsignedBigInteger('branch_id')->nullable()->index(); // branch that created the share (null = head office)
            $t->unsignedBigInteger('target_branch_id')->nullable()->index(); // for scope "branch"
        });

        DB::table('users')->where('role', '!=', 'admin')->update(['branch_id' => $mainId]);
        foreach (self::BRANCH_TABLES as $table) {
            DB::table($table)->update(['branch_id' => $mainId]);
        }
    }

    public function down(): void
    {
        Schema::table('study_resource_shares', function (Blueprint $t) {
            $t->dropColumn(['branch_id', 'target_branch_id']);
        });

        foreach (['users', ...self::BRANCH_TABLES, ...self::OPTIONAL_BRANCH_TABLES] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('branch_id');
            });
        }

        DB::table('users')->where('role', 'branch_manager')->update(['role' => 'admin']);
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY role ENUM('admin','accounts','teacher','guardian','student') NOT NULL");
        }

        Schema::dropIfExists('branches');
    }
};
