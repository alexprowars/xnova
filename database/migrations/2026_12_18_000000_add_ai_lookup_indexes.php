<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
	public function up(): void
	{
		Schema::table('fleets', function (Blueprint $table) {
			$table->index(['mess', 'mission', 'start_date', 'target_user_id'], 'fleets_incoming_index');
			$table->index([
				'end_galaxy',
				'end_system',
				'end_planet',
				'end_type',
				'mess',
				'mission',
				'start_date',
			], 'fleets_destination_index');
		});

		Schema::table('messages', function (Blueprint $table) {
			$table->index(['user_id', 'type', 'deleted_at', 'date', 'id'], 'messages_recent_index');
		});

		Schema::table('logs_fleets', function (Blueprint $table) {
			$table->index(['mission', 's_id', 'created_at'], 'logs_fleets_daily_index');
		});
	}

	public function down(): void
	{
		Schema::table('logs_fleets', function (Blueprint $table) {
			$table->dropIndex('logs_fleets_daily_index');
		});

		Schema::table('messages', function (Blueprint $table) {
			$table->dropIndex('messages_recent_index');
		});

		Schema::table('fleets', function (Blueprint $table) {
			$table->dropIndex('fleets_destination_index');
			$table->dropIndex('fleets_incoming_index');
		});
	}
};
