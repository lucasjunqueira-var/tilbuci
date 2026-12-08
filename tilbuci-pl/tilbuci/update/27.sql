ALTER TABLE `{PR}tilbuci_movies` ADD `mv_elearning` LONGTEXT NULL DEFAULT NULL;
ALTER TABLE `{PR}tilbuci_instancedesc` CHANGE `id_order` `id_order` INT(11) NOT NULL DEFAULT '0';
INSERT INTO `{PR}tilbuci_config` (`cf_key`, `cf_value`) VALUES ('dbVersion', '27') ON DUPLICATE KEY UPDATE `cf_value`=VALUES(`cf_value`);