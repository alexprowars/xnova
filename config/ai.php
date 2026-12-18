<?php

return [
	'log_decisions' => env('AI_LOG_DECISIONS', false),
	'fleet_interval_seconds' => env('AI_FLEET_INTERVAL_SECONDS', 300),
	'development_interval_seconds' => env('AI_DEVELOPMENT_INTERVAL_SECONDS', 300),
	'min_interval_seconds' => env('AI_MIN_INTERVAL_SECONDS', 300),
	'idle_interval_minutes' => 30,
	// Горизонт накопления, роста приоритета ожидающих целей и пересмотра развития.
	'saving_horizon_hours' => 3,
	// Максимальный срок окупаемости улучшения шахты для военного бота после старта.
	'military_mine_payback_hours' => 14 * 24,
	'max_batch' => 20,
	'shipyard_hours' => 2,
	'energy' => [
		// Спутники закрывают только небольшой дефицит, основную мощность дают электростанции.
		'satellite_limit' => 20,
		'satellite_shortage_ratio' => 0.1,
	],
	'search_radius' => 100,
	'search_galaxy_radius' => 2,
	'target_limit' => 30,
	'target_cache_minutes' => 30,
	// При небольшом числе активных за сутки игроков боты предпочитают воевать друг с другом.
	'active_humans_threshold' => 0,
	'active_humans_hours' => 24,
	'bot_target_bonus' => 3,
	'report_lifetime_minutes' => 120,
	// Паузы для повторного шпионажа и атак одним ботом на ту же планету, включая цели-ботов.
	'scout_cooldown_minutes' => 30,
	'attack_cooldown_minutes' => 360,
	// Пауза между отправками на сбор обломков, общая для всех планет бота.
	'recycle_cooldown_minutes' => env('AI_RECYCLE_COOLDOWN_MINUTES', 180),
	'max_probes' => 32,
	'max_flight_hours' => 12,
	'max_colonization_flight_hours' => 48,
	'max_bots_per_system' => 3,
	'min_raid_profit' => 1000,
	'max_loss_ratio' => 0.15,
	'combat_margin' => 1.15,
	'combat_margin_per_hour' => 0.05,
	'combat_margin_max' => 1.75,
	// Общий бюджет для всех планет бота; попадания в кэш его не расходуют.
	'simulations_per_turn' => 12,
	'simulation_unit_limit' => 50000,
	'colonization_system_limit' => 32,
	'raid_target_limit' => 3,
	'forecast_cache_seconds' => 600,
	'world_cache_seconds' => 300,
	'threat_minutes' => 10,
	'threat_sync_minutes' => 5,
	'reserve_slot_minutes' => 30,
	'supply_surplus_fraction' => 0.5,
	'min_supply_value' => 1000,
	'retry_seconds' => 60,
	'retry_max_seconds' => 3600,
];
