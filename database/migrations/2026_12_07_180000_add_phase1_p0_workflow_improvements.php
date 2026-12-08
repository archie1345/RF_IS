<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('training_holidays')) {
            Schema::create('training_holidays', function (Blueprint $table): void {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->date('holiday_date')->index();
                $table->string('name', 150);
                $table->string('notes', 500)->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->foreign('branch_id')
                    ->references('branch_id')
                    ->on('branches')
                    ->nullOnDelete();

                $table->foreign('created_by')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('training_sessions') && ! Schema::hasColumn('training_sessions', 'is_manually_overridden')) {
            Schema::table('training_sessions', function (Blueprint $table): void {
                $table->boolean('is_manually_overridden')->default(false)->after('status');
            });
        }

        if (Schema::hasTable('athlete_attendance')) {
            Schema::table('athlete_attendance', function (Blueprint $table): void {
                if (! Schema::hasColumn('athlete_attendance', 'check_in_latitude')) {
                    $table->decimal('check_in_latitude', 10, 7)->nullable()->after('checked_in_at');
                }
                if (! Schema::hasColumn('athlete_attendance', 'check_in_longitude')) {
                    $table->decimal('check_in_longitude', 10, 7)->nullable()->after('check_in_latitude');
                }
                if (! Schema::hasColumn('athlete_attendance', 'distance_meters')) {
                    $table->unsignedInteger('distance_meters')->nullable()->after('check_in_longitude');
                }
                if (! Schema::hasColumn('athlete_attendance', 'location_warning')) {
                    $table->boolean('location_warning')->default(false)->after('distance_meters');
                }
                if (! Schema::hasColumn('athlete_attendance', 'location_status')) {
                    $table->string('location_status', 32)->nullable()->after('location_warning');
                }
            });
        }

        if (Schema::hasTable('billing_settings')) {
            Schema::table('billing_settings', function (Blueprint $table): void {
                if (! Schema::hasColumn('billing_settings', 'last_generated_period')) {
                    $table->string('last_generated_period', 7)->nullable()->after('is_active');
                }
                if (! Schema::hasColumn('billing_settings', 'last_generated_at')) {
                    $table->timestamp('last_generated_at')->nullable()->after('last_generated_period');
                }
            });
        }

        if (Schema::hasTable('athletes')) {
            foreach (Schema::getForeignKeys('athletes') as $foreignKey) {
                $columns = $foreignKey['columns'] ?? [];
                if (array_intersect($columns, ['branch_id', 'group_id']) !== []) {
                    Schema::table('athletes', function (Blueprint $table) use ($foreignKey, $columns): void {
                        $table->dropForeign($foreignKey['name'] ?? $columns);
                    });
                }
            }

            Schema::table('athletes', function (Blueprint $table): void {
                $table->unsignedBigInteger('branch_id')->nullable()->change();
                $table->unsignedBigInteger('group_id')->nullable()->change();
                $table->decimal('height_cm', 5, 2)->default(0)->change();
                $table->decimal('weight_kg', 5, 2)->default(0)->change();
            });

            Schema::table('athletes', function (Blueprint $table): void {
                $table->foreign('branch_id')
                    ->references('branch_id')
                    ->on('branches')
                    ->nullOnDelete();

                $table->foreign('group_id')
                    ->references('group_id')
                    ->on('class_groups')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('training_holidays')) {
            Schema::dropIfExists('training_holidays');
        }

        if (Schema::hasTable('training_sessions') && Schema::hasColumn('training_sessions', 'is_manually_overridden')) {
            Schema::table('training_sessions', function (Blueprint $table): void {
                $table->dropColumn('is_manually_overridden');
            });
        }

        if (Schema::hasTable('athlete_attendance')) {
            $cols = array_values(array_filter([
                'check_in_latitude',
                'check_in_longitude',
                'distance_meters',
                'location_warning',
                'location_status',
            ], fn (string $col): bool => Schema::hasColumn('athlete_attendance', $col)));

            if ($cols !== []) {
                Schema::table('athlete_attendance', function (Blueprint $table) use ($cols): void {
                    $table->dropColumn($cols);
                });
            }
        }

        if (Schema::hasTable('billing_settings')) {
            $cols = array_values(array_filter([
                'last_generated_period',
                'last_generated_at',
            ], fn (string $col): bool => Schema::hasColumn('billing_settings', $col)));

            if ($cols !== []) {
                Schema::table('billing_settings', function (Blueprint $table) use ($cols): void {
                    $table->dropColumn($cols);
                });
            }
        }
    }
};
