<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('reference', 40)->nullable()->unique();
            $table->string('inquiry_type', 30)->default('contact');
            $table->string('status', 30)->default('new');
            $table->string('quotation_status', 30)->default('not_started');
            $table->string('follow_up_status', 30)->default('none');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('company_name')->nullable();
            $table->string('phone_country_code', 8)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('product_form')->nullable();
            $table->string('thickness')->nullable();
            $table->string('size_grade')->nullable();
            $table->string('quantity_unit', 40)->nullable();
            $table->string('destination_port')->nullable();
            $table->text('project_requirements')->nullable();
        });

        Schema::create('enquiry_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 80)->nullable();
            $table->unsignedInteger('size')->default(0);
            $table->timestamps();
        });

        Schema::create('enquiry_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note');
            $table->timestamps();
        });

        Schema::create('enquiry_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->boolean('emailed')->default(false);
            $table->timestamps();
        });

        $year = now()->format('Y');
        $next = 1;
        foreach (DB::table('enquiries')->orderBy('id')->get(['id']) as $enquiry) {
            DB::table('enquiries')->where('id', $enquiry->id)->update([
                'reference' => sprintf('RIS-INQ-%s-%05d', $year, $next),
            ]);
            $next++;
        }

        DB::table('reference_sequences')->updateOrInsert(
            ['key' => 'inq-'.$year],
            ['next_number' => $next, 'created_at' => now(), 'updated_at' => now()],
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiry_replies');
        Schema::dropIfExists('enquiry_notes');
        Schema::dropIfExists('enquiry_attachments');

        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_to');
            $table->dropColumn([
                'reference',
                'inquiry_type',
                'status',
                'quotation_status',
                'follow_up_status',
                'company_name',
                'phone_country_code',
                'phone',
                'product_form',
                'thickness',
                'size_grade',
                'quantity_unit',
                'destination_port',
                'project_requirements',
            ]);
        });
    }
};
