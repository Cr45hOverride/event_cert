-- Migration: Add education_status and field_of_study to participants table
ALTER TABLE `participants`
  ADD COLUMN `education_status` VARCHAR(60) NULL AFTER `email`,
  ADD COLUMN `field_of_study` VARCHAR(40) NULL AFTER `education_status`;
