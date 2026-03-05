-- Migration: Add support for multiple images in OJT entries
-- This migration adds a new image_paths column to store multiple image filenames as JSON

-- Add new column for multiple images (as JSON array)
ALTER TABLE `ojt_entries` 
ADD COLUMN `image_paths` JSON DEFAULT NULL COMMENT 'JSON array of image filenames' AFTER `image_path`;

-- Update existing entries to migrate single image_path to image_paths format
UPDATE `ojt_entries` 
SET `image_paths` = JSON_ARRAY(`image_path`) 
WHERE `image_path` IS NOT NULL AND `image_paths` IS NULL;

-- Optional: Keep image_path for backward compatibility, or drop it later if not needed
-- ALTER TABLE `ojt_entries` DROP COLUMN `image_path`;
