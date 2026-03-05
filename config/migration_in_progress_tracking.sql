-- Migration: Add in_progress_start_time column for duration tracking
-- Date: 2026-01-29

ALTER TABLE `ojt_entries` 
ADD COLUMN `in_progress_start_time` TIMESTAMP NULL DEFAULT NULL AFTER `status`;

-- This column will track when an entry's status changed to 'in_progress'
-- Used to calculate real-time duration tracking
