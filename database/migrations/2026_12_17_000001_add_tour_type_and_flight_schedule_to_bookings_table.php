<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('tour_type')->default('Domestic')->after('package_description');
            $table->string('flight_name')->nullable()->after('tour_type');
            $table->string('flight_pnr', 100)->nullable()->after('flight_name');
            $table->date('flight_departure_date')->nullable()->after('flight_pnr');
            $table->date('flight_return_date')->nullable()->after('flight_departure_date');
            $table->string('flight_sector')->nullable()->after('flight_return_date');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'tour_type',
                'flight_name',
                'flight_pnr',
                'flight_departure_date',
                'flight_return_date',
                'flight_sector',
            ]);
        });
    }
};
