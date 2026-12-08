<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Drop all unused quiz, quiz result, assignment, and certificate tables (child tables first)
        Schema::disableForeignKeyConstraints();

        $tablesToDrop = [
            'quiz_attempt_answers',
            'quiz_attempts',
            'quiz_questions',
            'quizzes',
            'assignment_submission_files',
            'assignment_submissions',
            'assignment_files',
            'assignments',
            'certificate_templates',
            'certificates',
        ];

        foreach ($tablesToDrop as $table) {
            Schema::dropIfExists($table);
        }

        // 2. Drop legacy certificate columns from enrollments if present
        if (Schema::hasTable('enrollments')) {
            $certCols = array_values(array_filter([
                'certificate_serial',
                'certificate_status',
                'certificate_ready_at',
                'certificate_issued_at',
                'certificate_issued_by',
            ], fn (string $col) => Schema::hasColumn('enrollments', $col)));

            if (! empty($certCols)) {
                Schema::table('enrollments', function (Blueprint $table) use ($certCols) {
                    $table->dropColumn($certCols);
                });
            }
        }

        Schema::enableForeignKeyConstraints();

        // 3. Sync platform branding settings to the new Maarifa23 logos & favicon
        if (Schema::hasTable('platform_settings')) {
            $logoDefaults = [
                'primary_logo_path' => 'assets/front/img/logo/maarifazone-logo.png',
                'dark_logo_path'    => 'assets/front/img/logo/maarifazone-logo-dark.png',
                'footer_logo_path'  => 'assets/front/img/logo/maarifazone-logo-dark.png',
                'favicon_path'      => 'assets/front/img/logo/maarifazone-favicon.png',
                'og_image_path'     => 'assets/front/img/logo/maarifazone-logo.png',
            ];

            foreach ($logoDefaults as $key => $value) {
                DB::table('platform_settings')->updateOrInsert(
                    ['group' => 'branding', 'key' => $key],
                    [
                        'type' => 'string',
                        'payload' => json_encode(['value' => $value]),
                        'is_encrypted' => false,
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }
        }
    }

    public function down(): void
    {
        // Irreversible business-model cleanup (quizzes, assignments & certificates removed).
    }
};
