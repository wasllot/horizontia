-- ============================================================================================
-- Horizontia · lecciones SCORM (22-dic-2026). Impórtalo DESPUÉS de 2026-12-22-actualizacion.sql y ANTES de subir el código.
--
-- Para Plesk: Bases de datos → phpMyAdmin → tu base → pestaña «Importar» → este archivo → Continuar.
--
--   · Haz un respaldo de la base antes. No borra nada y se puede repetir sin problema.
--   · Guarda en qué página del paquete se quedó cada alumno (columna nueva).
--   · Corrige las lecciones que valían 0 minutos y por eso nunca contaban como terminadas: paquetes SCORM y enlaces de video o
--     Genially sin duración. Pasan a 10 minutos; el instructor puede cambiarlos en cada lección.
--   · Las grabaciones de sesiones en vivo se quedan en 0 a propósito: son un extra y no deben bajar el avance de quien ya terminó.
--   · Migración que incluye: 2026_12_22_000002_add_lesson_location_to_scorm_progresses
-- ============================================================================================

-- 1. Dónde se quedó el alumno dentro del paquete.
SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'courses_scorm_progresses' AND COLUMN_NAME = 'lesson_location') = 0,
    'ALTER TABLE `courses_scorm_progresses` ADD COLUMN `lesson_location` VARCHAR(1000) NULL',
    'SELECT ''lesson_location ya existe'' AS aviso');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. Quien ya había marcado como completada una de esas lecciones conserva el mérito.
UPDATE `courses_watchtimes` w
JOIN `courses_curriculums` c ON c.id = w.curriculum_id
SET w.duration = 600
WHERE COALESCE(c.content_length, 0) = 0 AND c.type IN ('scorm', 'yt_link', 'vm_link', 'genially_link') AND COALESCE(c.media_path, '') <> '' AND COALESCE(c.description, '') NOT LIKE 'Grabación de la sesión en vivo%';

-- 3. Quien aprobó o terminó un paquete SCORM y no tenía registro de avance lo recibe.
INSERT INTO `courses_watchtimes` (`user_id`, `course_id`, `section_id`, `curriculum_id`, `duration`, `created_at`, `updated_at`)
SELECT p.user_id, s.course_id, c.section_id, c.id, CASE WHEN COALESCE(c.content_length, 0) = 0 THEN 600 ELSE c.content_length END, NOW(), NOW()
FROM `courses_scorm_progresses` p
JOIN `courses_curriculums` c ON c.id = p.curriculum_id AND c.type = 'scorm'
JOIN `courses_sections` s ON s.id = c.section_id
JOIN `courses_enrollments` e ON e.course_id = s.course_id AND e.student_id = p.user_id AND e.status = 1
LEFT JOIN `courses_watchtimes` w ON w.user_id = p.user_id AND w.curriculum_id = c.id
WHERE p.lesson_status IN ('passed', 'completed') AND w.id IS NULL
GROUP BY p.user_id, s.course_id, c.section_id, c.id, c.content_length;

-- 4. Las lecciones pasan a valer 10 minutos.
UPDATE `courses_curriculums` c
SET c.content_length = 600
WHERE COALESCE(c.content_length, 0) = 0 AND c.type IN ('scorm', 'yt_link', 'vm_link', 'genially_link') AND COALESCE(c.media_path, '') <> '' AND COALESCE(c.description, '') NOT LIKE 'Grabación de la sesión en vivo%';

-- 5. La duración de cada curso se vuelve a sumar.
UPDATE `courses_courses` k
JOIN (SELECT s.course_id, SUM(COALESCE(c.content_length, 0)) AS total FROM `courses_sections` s JOIN `courses_curriculums` c ON c.section_id = s.id GROUP BY s.course_id) t ON t.course_id = k.id
SET k.content_length = t.total
WHERE COALESCE(k.content_length, 0) <> t.total;

-- 6. Registro en `migrations` (no se duplica si ya estaba).
INSERT INTO `migrations` (`migration`, `batch`)
SELECT m.nombre, b.lote
FROM (SELECT '2026_12_22_000002_add_lesson_location_to_scorm_progresses' AS nombre) AS m
CROSS JOIN (SELECT COALESCE(MAX(`batch`), 0) + 1 AS lote FROM `migrations`) AS b
WHERE NOT EXISTS (SELECT 1 FROM `migrations` x WHERE x.`migration` = m.nombre);
