ALTER TABLE movies ADD COLUMN mv_elearning TEXT DEFAULT NULL;
INSERT OR REPLACE INTO config (cf_key, cf_value) VALUES ('dbVersion', '27');