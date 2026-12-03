-- Migration: Replace single event_date with start_date and end_date on existing databases
USE `kismec_cert`;

ALTER TABLE `events`
  CHANGE COLUMN `event_date` `start_date` DATE NOT NULL,
  ADD COLUMN `end_date` DATE NULL AFTER `start_date`;

UPDATE `events` SET `end_date` = `start_date` WHERE `end_date` IS NULL;

ALTER TABLE `events`
  MODIFY COLUMN `end_date` DATE NOT NULL,
  DROP INDEX `idx_events_date`,
  ADD KEY `idx_events_dates` (`start_date`, `end_date`);
