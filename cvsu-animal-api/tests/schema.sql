CREATE TABLE `case_responses` (
  `id` int(11) NOT NULL,
  `report_id` varchar(50) NOT NULL,
  `responder_name` varchar(150) NOT NULL,
  `action_taken` text NOT NULL,
  `remarks` text DEFAULT NULL,
  `response_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




CREATE TABLE `rate_limits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `action_type` varchar(50) NOT NULL,
  `attempts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `window_start` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;




CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `report_id` varchar(50) NOT NULL,
  `animal_type` varchar(100) NOT NULL,
  `animal_condition` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `building_area` varchar(150) NOT NULL,
  `specific_location` varchar(255) NOT NULL,
  `coordinates` varchar(100) NOT NULL,
  `reporter_name` varchar(150) NOT NULL,
  `reporter_email` varchar(150) NOT NULL,
  `reporter_phone` varchar(30) NOT NULL,
  `image_path` text DEFAULT NULL,
  `status` enum('Pending','Verified','In Progress','Resolved') DEFAULT 'Pending',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `archived_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



ALTER TABLE `case_responses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_case_report` (`report_id`);

ALTER TABLE `rate_limits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_ip_action` (`ip_address`,`action_type`),
  ADD KEY `idx_window_start` (`window_start`);

ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_report_id` (`report_id`);


ALTER TABLE `case_responses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `rate_limits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `case_responses`
  ADD CONSTRAINT `fk_case_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON UPDATE CASCADE;
CREATE TABLE `api_users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','responder') NOT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_api_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `report_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `report_id` varchar(50) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`), KEY `idx_image_report` (`report_id`),
  UNIQUE KEY `uq_image_path` (`image_path`),
  CONSTRAINT `fk_image_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

