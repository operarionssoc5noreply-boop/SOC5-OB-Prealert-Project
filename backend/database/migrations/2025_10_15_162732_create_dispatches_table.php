<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('dispatches', function (Blueprint $table) {
            $table->id();

            // Business identifier
            $table->uuid('dispatch_id')->unique();

            // Creator metadata
            $table->string('created_by_ops_id');
            $table->string('created_by_name');

            // Encoded timestamp from client
            $table->dateTimeTz('encoded_at')->nullable();

            // Batch information
            $table->string('batch_label')->nullable();
            $table->unsignedInteger('batch_sequence')->default(0);

            // Core fields
            $table->string('region');
            $table->string('cluster_name');
            $table->string('station_name');
            $table->unsignedInteger('count_of_to');
            $table->unsignedInteger('total_oid_loaded');
            $table->string('dock_number');
            $table->boolean('dock_confirmed')->default(false);
            $table->dateTimeTz('actual_docked_time');
            $table->dateTimeTz('actual_depart_time');
            $table->string('processor_name');
            $table->string('lh_trip');
            $table->string('plate_number')->nullable();
            $table->enum('fleet_size', ['4WH','6W','6WF','10WH','CV'])->nullable();
            $table->string('assigned_ops_id');
            $table->string('assigned_ops_name')->nullable();

            // Verification & status
            $table->boolean('verified_flag')->default(false);
            $table->string('verified_by')->nullable();
            $table->dateTimeTz('verified_at')->nullable();
            $table->enum('status', ['Pending','Ongoing','Done'])->default('Pending');

            // Integrations
            $table->string('seatalk_message_id')->nullable();
            $table->text('csv_file_link')->nullable();

            // Misc
            $table->text('notes')->nullable();

            $table->timestampsTz();

            // Indexes for common filters
            $table->index(['region']);
            $table->index(['station_name']);
            $table->index(['status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dispatches');
    }
};
