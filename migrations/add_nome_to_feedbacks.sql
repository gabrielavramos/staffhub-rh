-- Migration: add nome (fallback author name) to existing feedbacks table
ALTER TABLE feedbacks
  ADD COLUMN nome VARCHAR(255) NULL;
