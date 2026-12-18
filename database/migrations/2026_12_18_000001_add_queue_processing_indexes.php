<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
	public function up(): void
	{
		Schema::table('queues', function (Blueprint $table) {
			$table->index(['date_end', 'planet_id', 'type', 'date'], 'queues_due_index');
			$table->index(['type', 'planet_id', 'id'], 'queues_planet_order_index');
		});
	}

	public function down(): void
	{
		Schema::table('queues', function (Blueprint $table) {
			$table->dropIndex('queues_due_index');
			$table->dropIndex('queues_planet_order_index');
		});
	}
};
