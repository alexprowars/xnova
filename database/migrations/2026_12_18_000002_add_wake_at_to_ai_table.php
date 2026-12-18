<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
	public function up(): void
	{
		Schema::table('ai', function (Blueprint $table) {
			$table->timestamp('wake_at')->nullable()->index();
		});
	}

	public function down(): void
	{
		Schema::table('ai', function (Blueprint $table) {
			$table->dropIndex(['wake_at']);
			$table->dropColumn('wake_at');
		});
	}
};
