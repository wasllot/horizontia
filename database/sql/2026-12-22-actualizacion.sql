-- ============================================================================================
-- Horizontia · actualización de la base de datos del 22-dic-2026 (equivale a «php artisan migrate»)
--
-- Para hostings sin SSH/artisan (Plesk): Bases de datos → phpMyAdmin → tu base → pestaña «Importar»
-- (o «SQL» y pegar este contenido) → Continuar.
--
--   · IMPÓRTALO ANTES de subir el código: el código nuevo usa estas tablas y columnas; el actual las ignora.
--   · Es SEGURO repetirlo: crea o agrega solo lo que falta y no toca datos existentes.
--   · Registra la migración en la tabla `migrations`, así un futuro `php artisan migrate` no la repite.
--   · Haz un respaldo de la base antes (Plesk → Bases de datos → Exportar).
--   · Supone el prefijo de tablas del módulo de cursos por defecto: `courses_`.
--   · Migración que incluye: 2026_12_22_000001_add_study_tools
-- ============================================================================================

-- 1) Fecha límite de cada lección: un día fijo (due_at) o N días después de inscribirse (due_days)
SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'courses_curriculums' AND COLUMN_NAME = 'due_at') = 0,
    'ALTER TABLE `courses_curriculums` ADD COLUMN `due_at` DATETIME NULL',
    'SELECT ''courses_curriculums.due_at ya existe'' AS aviso');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'courses_curriculums' AND COLUMN_NAME = 'due_days') = 0,
    'ALTER TABLE `courses_curriculums` ADD COLUMN `due_days` SMALLINT UNSIGNED NULL',
    'SELECT ''courses_curriculums.due_days ya existe'' AS aviso');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2) Meta semanal de estudio de cada alumno
SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'study_goal_days') = 0,
    'ALTER TABLE `users` ADD COLUMN `study_goal_days` TINYINT UNSIGNED NULL',
    'SELECT ''users.study_goal_days ya existe'' AS aviso');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 3) Días en que cada alumno estudió (racha y meta de la semana)
CREATE TABLE IF NOT EXISTS `courses_study_days` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `day` date NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `study_days_user_day_unique` (`user_id`,`day`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Punto de partida: el último día en que se avanzó cada lección
INSERT IGNORE INTO `courses_study_days` (`user_id`, `day`)
SELECT DISTINCT `user_id`, DATE(`updated_at`) FROM `courses_watchtimes` WHERE `duration` > 0 AND `updated_at` IS NOT NULL;

-- 4) Banco de preguntas de cada instructor
CREATE TABLE IF NOT EXISTS `courses_question_bank` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `topic` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `text` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` json NOT NULL,
  `correct` json NOT NULL,
  `explanation` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `courses_question_bank_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Registro en `migrations` (un lote nuevo; no duplica si ya estaba)
INSERT INTO `migrations` (`migration`, `batch`)
SELECT m.nombre, b.lote
FROM (SELECT '2026_12_22_000001_add_study_tools' AS nombre) AS m
CROSS JOIN (SELECT COALESCE(MAX(`batch`), 0) + 1 AS lote FROM `migrations`) AS b
WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.`migration` = m.nombre);
