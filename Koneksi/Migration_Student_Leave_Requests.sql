-- Pilih database yang sama dengan DB_NAME aplikasi, lalu jalankan setelah Setup_Database.sql
-- dan Migration_Attendance_Schedule.sql.

CREATE TABLE IF NOT EXISTS `student_leave_requests` (
  `Id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `StudentUsername` VARCHAR(50) NOT NULL,
  `ScheduleId` INT UNSIGNED NOT NULL,
  `RequestDate` DATE NOT NULL,
  `Status` ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
  `Type` ENUM('Izin', 'Sakit') NOT NULL,
  `Note` VARCHAR(255) NULL,
  `Attachment` VARCHAR(255) NULL,
  `CreatedAt` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`Id`),
  UNIQUE KEY `uq_student_leave_request` (`StudentUsername`, `ScheduleId`, `RequestDate`),
  KEY `idx_student_leave_status` (`Status`, `RequestDate`),
  CONSTRAINT `fk_student_leave_user` FOREIGN KEY (`StudentUsername`) REFERENCES `login` (`Username`) ON DELETE CASCADE,
  CONSTRAINT `fk_student_leave_schedule` FOREIGN KEY (`ScheduleId`) REFERENCES `class_schedules` (`Id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET @leave_attachment_column_exists = (
  SELECT COUNT(*)
  FROM `information_schema`.`COLUMNS`
  WHERE `TABLE_SCHEMA` = DATABASE()
    AND `TABLE_NAME` = 'student_leave_requests'
    AND `COLUMN_NAME` = 'Attachment'
);

SET @leave_attachment_migration = IF(
  @leave_attachment_column_exists = 0,
  'ALTER TABLE `student_leave_requests` ADD COLUMN `Attachment` VARCHAR(255) NULL AFTER `Note`',
  'SELECT 1'
);

PREPARE leave_attachment_statement FROM @leave_attachment_migration;
EXECUTE leave_attachment_statement;
DEALLOCATE PREPARE leave_attachment_statement;
