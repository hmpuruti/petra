-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Mar 29, 2025 at 02:47 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.1.17

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `harambee`
--

-- --------------------------------------------------------

--
-- Table structure for table `accounts`
--

CREATE TABLE `accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `denomination` varchar(255) DEFAULT NULL,
  `founded_date` date DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `banner_image` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `postal_code` varchar(255) DEFAULT NULL,
  `country` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `website` varchar(255) DEFAULT NULL,
  `facebook` varchar(255) DEFAULT NULL,
  `twitter` varchar(255) DEFAULT NULL,
  `instagram` varchar(255) DEFAULT NULL,
  `youtube` varchar(255) DEFAULT NULL,
  `service_times` text DEFAULT NULL,
  `mission_statement` text DEFAULT NULL,
  `vision_statement` text DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `subscription_plan` varchar(255) DEFAULT NULL,
  `subscription_expires_at` datetime DEFAULT NULL,
  `primary_color` varchar(255) DEFAULT NULL,
  `secondary_color` varchar(255) DEFAULT NULL,
  `custom_domain` varchar(255) DEFAULT NULL,
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`settings`)),
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `accounts`
--

INSERT INTO `accounts` (`id`, `name`, `slug`, `description`, `denomination`, `founded_date`, `logo`, `banner_image`, `address`, `city`, `state`, `postal_code`, `country`, `phone`, `email`, `website`, `facebook`, `twitter`, `instagram`, `youtube`, `service_times`, `mission_statement`, `vision_statement`, `status`, `is_verified`, `subscription_plan`, `subscription_expires_at`, `primary_color`, `secondary_color`, `custom_domain`, `settings`, `deleted_at`, `created_at`, `updated_at`) VALUES
(1, 'Tamara Solomon', 'tamara-solomon', 'Est dolores excepteu', 'Consequat Voluptate', '2021-06-24', '/storage/accounts/logos/ouzpdrXjxMfvPZ0UuCgM4JGODyqyhN0nbL7DS1So.png', NULL, 'Vel facilis consecte', 'Exercitation et vita', 'Assumenda quidem vel', 'Exercitation exercit', 'Molestias aspernatur', '+1 (851) 661-1228', 'hidedizis@mailinator.com', 'https://www.myhapexi.org.uk', 'Cillum voluptas ut a', 'Corporis magnam dolo', 'Cumque voluptas itaq', 'Ex nemo enim suscipi', 'Maiores recusandae', 'Recusandae Ea quia', 'Voluptatem quo quia', 'active', 1, 'Free', NULL, 'Eveniet consequatur', 'Consequatur delectus', 'Hic sunt omnis unde', NULL, NULL, '2025-03-09 12:40:24', '2025-03-09 12:41:42'),
(2, 'Adam Saunders', 'adam-saunders', NULL, NULL, '2001-09-25', NULL, NULL, 'Possimus sit vel eu', 'Animi dolores iusto', 'Voluptate rerum earu', 'Ipsam aliquam velit', 'Non et voluptatibus', '+1 (506) 506-4128', 'jawo@mailinator.com', 'https://www.rykoj.org.uk', 'Fugiat tempore in', 'Doloremque itaque so', 'Neque saepe sed occa', 'Earum error aut enim', 'Distinctio Dicta et', 'Velit dolores asperi', 'At excepturi quis re', 'active', 0, 'Free', NULL, 'Eaque tempore archi', 'Similique voluptas e', 'Facilis quibusdam is', NULL, NULL, '2025-03-28 10:41:18', '2025-03-28 10:41:18');

-- --------------------------------------------------------

--
-- Table structure for table `causes`
--

CREATE TABLE `causes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cause_code` varchar(255) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `description` longtext NOT NULL,
  `summary_description` text NOT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `banner_image` varchar(255) DEFAULT NULL,
  `goal_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `raised_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `contact_background_image` varchar(255) DEFAULT NULL,
  `faq_image_1` varchar(255) DEFAULT NULL,
  `faq_image_2` varchar(255) DEFAULT NULL,
  `organizer` varchar(255) DEFAULT NULL,
  `contact_email` varchar(255) DEFAULT NULL,
  `contact_phone` varchar(255) DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `gallery_images` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`gallery_images`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `causes`
--

INSERT INTO `causes` (`id`, `cause_code`, `title`, `slug`, `excerpt`, `description`, `summary_description`, `featured_image`, `banner_image`, `goal_amount`, `raised_amount`, `category_id`, `account_id`, `user_id`, `start_date`, `end_date`, `location`, `status`, `contact_background_image`, `faq_image_1`, `faq_image_2`, `organizer`, `contact_email`, `contact_phone`, `video_url`, `is_featured`, `order`, `created_at`, `updated_at`, `deleted_at`, `gallery_images`) VALUES
(1, 'H0001', 'Consequat Minima su', 'consequat-minima-su', 'Excepturi architecto aspernatur adipisci fugit ut', 'Qui voluptates illum. Qui voluptates illum. Qui voluptates illum. Qui voluptates illum. Qui voluptates illum. Qui voluptates illum. Qui voluptates illum. Qui voluptates illum. Qui voluptates illum. Qui voluptates illum. Qui voluptates illum. Qui voluptates illum.Qui voluptates illum. Qui voluptates illum. Qui voluptates illum. Qui voluptates illum.Qui voluptates illum. Qui voluptates illum. Qui voluptates illum. Qui voluptates illum.', 'Qui voluptates illum. Qui voluptates illum. Qui voluptates illum. Qui voluptates illum.Qui voluptates illum. Qui voluptates illum. Qui voluptates illum. Qui voluptates illum.', 'http://127.0.0.1:8000/storage/photos/1/causes/three.png', 'http://127.0.0.1:8000/storage/photos/1/banner-bg.jpg', 400000.00, 185000.00, NULL, 2, NULL, '2002-06-06', '2007-05-10', 'Ipsa quod sit proi', 'active', 'http://127.0.0.1:8000/storage/photos/1/banner-one-bg.jpg', 'http://127.0.0.1:8000/storage/photos/1/hmpuruti_A_heartwarming_scene_of_a_Tanzanian_community_partic_1857ad75-f80f-467b-b6f5-9f19516fa7a0_0.png', 'http://127.0.0.1:8000/storage/photos/1/hmpuruti_Banner_image_for_cause_in_tanzania_--v_6.1_1abc9659-bc98-45da-9acb-8fa525dde59d_1.png', 'Mollit non dolor in', 'hygovyf@mailinator.com', '+1 (997) 591-5149', 'https://www.youtube.com/watch?v=0EVB5LAtlDQ', 1, 1, '2025-03-16 07:20:47', '2025-03-29 06:47:20', '2025-03-29 06:47:20', '\"[{\\\"url\\\":\\\"http:\\\\\\/\\\\\\/127.0.0.1:8000\\\\\\/storage\\\\\\/photos\\\\\\/1\\\\\\/gallery\\\\\\/Banner_image_for_cause_in_tanzania_--v_6.1_1abc9659-bc98-45da-9acb-8fa525dde59d_1 (1).png\\\",\\\"caption\\\":null},{\\\"url\\\":\\\"http:\\\\\\/\\\\\\/127.0.0.1:8000\\\\\\/storage\\\\\\/photos\\\\\\/1\\\\\\/gallery\\\\\\/Banner_image_for_cause_in_tanzania_--v_6.1_1abc9659-bc98-45da-9acb-8fa525dde59d_2.png\\\",\\\"caption\\\":null},{\\\"url\\\":\\\"http:\\\\\\/\\\\\\/127.0.0.1:8000\\\\\\/storage\\\\\\/photos\\\\\\/1\\\\\\/gallery\\\\\\/Banner_image_for_cause_in_tanzania_--v_6.1_1abc9659-bc98-45da-9acb-8fa525dde59d_3.png\\\",\\\"caption\\\":null},{\\\"url\\\":\\\"http:\\\\\\/\\\\\\/127.0.0.1:8000\\\\\\/storage\\\\\\/photos\\\\\\/1\\\\\\/gallery\\\\\\/heartwarming_scene_of_a_Tanzanian_community_openin_97bb2e3c-363f-4bc8-abe1-40d510e533f5_3.png\\\",\\\"caption\\\":null},{\\\"url\\\":\\\"http:\\\\\\/\\\\\\/127.0.0.1:8000\\\\\\/storage\\\\\\/photos\\\\\\/1\\\\\\/gallery\\\\\\/heartwarming_scene_of_a_Tanzanian_community_openin_ba453b4d-a2a0-4773-969a-f786c04811ff_3.png\\\",\\\"caption\\\":null},{\\\"url\\\":\\\"http:\\\\\\/\\\\\\/127.0.0.1:8000\\\\\\/storage\\\\\\/photos\\\\\\/1\\\\\\/gallery\\\\\\/heartwarming_scene_of_a_Tanzanian_community_openin_cbf9fe3f-a7ab-4531-8a06-88832cff63d1_3.png\\\",\\\"caption\\\":null},{\\\"url\\\":\\\"http:\\\\\\/\\\\\\/127.0.0.1:8000\\\\\\/storage\\\\\\/photos\\\\\\/1\\\\\\/gallery\\\\\\/heartwarming_scene_of_a_Tanzanian_community_opening__6b8cd85c-7f6a-4d14-8ebf-79993c0903c9_1.png\\\",\\\"caption\\\":null}]\"'),
(3, 'H0003', 'Clean Water for Rural Tanzania', 'clean-water-rural-tanzania', 'Providing access to clean and safe drinking water to rural communities in Tanzania.', 'Access to clean drinking water remains a critical issue in many rural areas of Tanzania. Women and children often walk miles daily to fetch water from unreliable and unsafe sources, leading to health complications such as cholera and typhoid. This initiative aims to drill and install boreholes in ten remote villages, ensuring that communities have sustainable and safe water access.\r\n  \r\n  With your support, we will:\r\n  - Drill boreholes powered by solar energy.\r\n  - Train community members on water conservation and hygiene practices.\r\n  - Establish local water committees to oversee maintenance and sustainability.\r\n  - Reduce waterborne diseases, improving the overall health of the population.\r\n  \r\n  Every contribution, big or small, brings us closer to our goal of providing clean water to thousands of families. Join us in making a lasting impact!', 'This cause aims to install boreholes in ten rural villages in Tanzania to provide clean water access, reduce waterborne diseases, and improve community health.', 'http://127.0.0.1:8000/storage/photos/1/gallery/heartwarming_scene_of_a_Tanzanian_community_openin_cbf9fe3f-a7ab-4531-8a06-88832cff63d1_3.png', 'http://127.0.0.1:8000/storage/photos/1/banner-three-bg.jpg', 350000000.00, 107250.00, NULL, 1, 1, '2025-04-01', '2025-12-31', 'Dodoma, Tanzania', 'active', 'http://127.0.0.1:8000/storage/photos/1/banner-one-bg.jpg', 'http://127.0.0.1:8000/storage/photos/1/hmpuruti_A_heartwarming_scene_of_a_Tanzanian_community_partic_1857ad75-f80f-467b-b6f5-9f19516fa7a0_0.png', 'http://127.0.0.1:8000/storage/photos/1/thumb-lg.png', 'Tanzania Clean Water Initiative', 'info@cleanwatertz.org', '+255 765 123 456', 'https://www.youtube.com/watch?v=0EVB5LAtlDQ', 1, 1, '2025-03-24 11:52:05', '2025-03-28 12:43:43', NULL, '[{\"url\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/photos\\/1\\/gallery\\/Banner_image_for_cause_in_tanzania_--v_6.1_1abc9659-bc98-45da-9acb-8fa525dde59d_1 (1).png\",\"caption\":null},{\"url\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/photos\\/1\\/gallery\\/heartwarming_scene_of_a_Tanzanian_community_openin_ba453b4d-a2a0-4773-969a-f786c04811ff_3.png\",\"caption\":null},{\"url\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/photos\\/1\\/gallery\\/Banner_image_for_cause_in_tanzania_--v_6.1_1abc9659-bc98-45da-9acb-8fa525dde59d_3.png\",\"caption\":null},{\"url\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/photos\\/1\\/gallery\\/heartwarming_scene_of_a_Tanzanian_community_openin_cbf9fe3f-a7ab-4531-8a06-88832cff63d1_3.png\",\"caption\":null},{\"url\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/photos\\/1\\/gallery\\/heartwarming_scene_of_a_Tanzanian_community_opening__6b8cd85c-7f6a-4d14-8ebf-79993c0903c9_1.png\",\"caption\":null},{\"url\":null,\"caption\":null}]'),
(4, 'H0004', 'Building a Church in Arusha', 'building-church-arusha', 'Help us raise funds to build a new church in Arusha, Tanzania, to serve the growing Christian community.', '<h5>Join Us in Building a Place of Worship</h5>\r\n  <p>The Christian community in Arusha is expanding, and we need a new church to accommodate our congregation and serve as a center of faith, hope, and support.</p>\r\n  <h3><font size=\"4\">Our Mission:</font></h3>\r\n  <ul>\r\n    <li>Construct a church building with a capacity of 500 people.</li>\r\n    <li>Provide a community center for youth programs and spiritual guidance.</li>\r\n    <li>Support local outreach and charitable activities.</li>\r\n  </ul>\r\n  <p>Your generous donations will help us lay the foundation, raise the walls, and establish a lasting place of worship for future generations.</p>\r\n  <h3><font size=\"4\">How You Can Help:</font></h3>\r\n  <p>Every contribution, no matter how small, makes a difference. Whether it’s funding bricks, furniture, or construction labor, your support will bring us closer to realizing this dream.</p>\r\n  <p>Be part of this blessed journey and help us create a place where faith and community thrive.</p>', 'This cause aims to build a church in Arusha, Tanzania, to provide a place of worship, community support, and spiritual guidance.', 'http://127.0.0.1:8000/storage/photos/1/hmpuruti_Feature_image_for_a_harambee_call_to_raise_funds_to__ee67e3dd-24e2-4809-bb82-d58a9fc74788_0.png', 'http://127.0.0.1:8000/storage/photos/1/banner-one-bg.jpg', 150000000.00, 58500.00, NULL, 2, 1, '2025-06-01', '2026-06-01', 'Arusha, Tanzania', 'active', 'http://127.0.0.1:8000/storage/photos/1/banner-bg.jpg', 'http://127.0.0.1:8000/storage/photos/1/hmpuruti_Feature_image_for_a_harambee_call_to_raise_funds_to__ee67e3dd-24e2-4809-bb82-d58a9fc74788_0.png', 'http://127.0.0.1:8000/storage/photos/1/thumb-lg-two.jpg', 'Faith Builders Tanzania', 'contact@faithbuilders.org', '+255 789 456 123', 'https://www.youtube.com/watch?v=0EVB5LAtlDQ', 1, 1, '2025-03-24 11:59:03', '2025-03-29 08:46:23', NULL, '[{\"url\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/photos\\/1\\/gallery\\/Banner_image_for_cause_in_tanzania_--v_6.1_1abc9659-bc98-45da-9acb-8fa525dde59d_1 (1).png\",\"caption\":null},{\"url\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/photos\\/1\\/gallery\\/heartwarming_scene_of_a_Tanzanian_community_opening__6b8cd85c-7f6a-4d14-8ebf-79993c0903c9_1.png\",\"caption\":null},{\"url\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/photos\\/1\\/gallery\\/Banner_image_for_cause_in_tanzania_--v_6.1_1abc9659-bc98-45da-9acb-8fa525dde59d_3.png\",\"caption\":null}]'),
(5, 'H0005', 'Medical Aid for Tanzanian Children', 'medical-aid-tanzania', 'Help us provide life-saving medical treatment for children in Tanzania who cannot afford proper healthcare.', '<h6>Give Hope to Tanzanian Children in Need</h6>\r\n  <p>Thousands of children in Tanzania suffer from treatable illnesses due to a lack of access to medical care. We aim to provide essential treatments, surgeries, and medications for those in need.</p>\r\n  <h6>Our Goal:</h6>\r\n  <ul>\r\n    <li>Fund critical surgeries for children suffering from life-threatening conditions.</li>\r\n    <li>Provide medications and vaccines to prevent common childhood diseases.</li>\r\n    <li>Support local hospitals and clinics with essential medical supplies.</li>\r\n  </ul>\r\n  <p>Every child deserves a chance at a healthy life. With your support, we can save lives and bring hope to families in need.</p>\r\n  <h6>How You Can Help:</h6>\r\n  <p>Your donation can provide urgent medical assistance, from funding a child\'s surgery to covering hospital stays and medications.</p>\r\n  <p>Together, we can ensure no child is left without care due to financial barriers.</p>', 'This cause aims to provide medical aid for children in Tanzania by funding treatments, medications, and life-saving surgeries.', 'http://127.0.0.1:8000/storage/photos/1/Featured_image_for_a_harambee_call_to_raise_funds_fo_a10a196d-b5e1-474b-8cd5-6cbb1ec391a8_2.png', 'http://127.0.0.1:8000/storage/photos/1/cover_image_for_a_Harambee_call_to_r_ed5546bb-1207-48f1-86d0-b40bdf1b1c28_0.png', 675000000.00, 0.00, NULL, 1, 1, '2025-03-11', '2026-06-01', 'Dar es Salaam, Tanzania', 'active', 'http://127.0.0.1:8000/storage/photos/1/cover_image_for_a_Harambee_call_to_r_ed5546bb-1207-48f1-86d0-b40bdf1b1c28_0.png', 'http://127.0.0.1:8000/storage/photos/1/hmpuruti_Create_a_photo_realistic_cover_image_for_a_fundraise_a4f53a28-d532-4b53-b88d-88c95baeac71_2.png', 'http://127.0.0.1:8000/storage/photos/1/hmpuruti_Banner_image_for_cause_in_tanzania_--v_6.1_1abc9659-bc98-45da-9acb-8fa525dde59d_1.png', 'Tanzania Child Health Fund', 'contact@tanzaniachildhealth.org', '+255 789 654 321', 'https://www.youtube.com/watch?v=0EVB5LAtlDQ', 1, 1, '2025-03-24 12:03:10', '2025-03-29 07:16:25', NULL, '\"[\\\"medical_gallery1.jpg\\\",\\\"medical_gallery2.jpg\\\",\\\"medical_gallery3.jpg\\\"]\"');

-- --------------------------------------------------------

--
-- Table structure for table `cause_faqs`
--

CREATE TABLE `cause_faqs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `cause_id` bigint(20) UNSIGNED NOT NULL,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cause_faqs`
--

INSERT INTO `cause_faqs` (`id`, `account_id`, `cause_id`, `question`, `answer`, `order`, `created_at`, `updated_at`) VALUES
(33, 1, 3, 'Why is this clean water project needed?', 'Many rural communities in Tanzania rely on unsafe water sources, leading to health issues and hardships. This project ensures clean and accessible water for thousands of people.', 1, '2025-03-29 06:54:16', '2025-03-29 06:54:16'),
(34, 1, 3, 'How will my donation be used?', 'Your donation will help fund the construction of wells, boreholes, and water purification systems, ensuring safe drinking water for communities in need.', 2, '2025-03-29 06:54:16', '2025-03-29 06:54:16'),
(35, 1, 3, 'Which areas will benefit from this project?', 'We are currently focusing on rural villages in Arusha, Dodoma, and Singida, where access to clean water is scarce.', 3, '2025-03-29 06:54:16', '2025-03-29 06:54:16'),
(36, 1, 3, 'How do you ensure sustainability?', 'We train local communities on water management, maintenance, and conservation to keep the water sources functional for years to come.', 4, '2025-03-29 06:54:16', '2025-03-29 06:54:16'),
(46, 1, 5, 'Who benefits from this medical aid program?', 'The program supports Tanzanian children in need of urgent medical treatments, surgeries, and essential healthcare services.', 1, '2025-03-29 07:16:25', '2025-03-29 07:16:25'),
(47, 1, 5, 'How are the funds used?', 'Donations help cover medical expenses, purchase medicines, support local hospitals, and provide life-saving surgeries for children.', 2, '2025-03-29 07:16:25', '2025-03-29 07:16:25'),
(48, 1, 5, 'Can I choose to sponsor a specific child?', 'Yes, we offer sponsorship options where you can directly fund a child\'s treatment and receive updates on their progress.', 3, '2025-03-29 07:16:25', '2025-03-29 07:16:25'),
(49, 1, 5, 'How can I get involved beyond donating?', 'You can volunteer, spread awareness, or partner with us to expand medical access for children in need', 4, '2025-03-29 07:16:25', '2025-03-29 07:16:25'),
(53, 2, 4, 'Will there be transparency in how funds are used?', 'Yes! We will provide regular updates, financial reports, and progress images to donors so they can see how their contributions are making an impact.', 1, '2025-03-29 08:46:24', '2025-03-29 08:46:24'),
(54, 2, 4, 'What will the funds be used for?', 'The funds will cover land acquisition, construction materials, labor costs, interior furnishings, and utilities needed to ensure the church is fully functional.', 2, '2025-03-29 08:46:24', '2025-03-29 08:46:24'),
(55, 2, 4, 'How can I contribute to the construction?', '<p data-start=\"361\" data-end=\"538\" class=\"\">You can donate through our secure online platform using mobile payments, credit/debit cards, or bank transfers. Every contribution brings us closer to completing this project.</p>\r\n<h3 data-start=\"540\" data-end=\"581\" class=\"\"></h3>', 3, '2025-03-29 08:46:24', '2025-03-29 08:46:24');

-- --------------------------------------------------------

--
-- Table structure for table `cause_statistics`
--

CREATE TABLE `cause_statistics` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cause_id` bigint(20) UNSIGNED NOT NULL,
  `label` varchar(255) NOT NULL,
  `value` varchar(255) NOT NULL,
  `suffix` varchar(255) DEFAULT NULL,
  `icon` varchar(255) DEFAULT NULL,
  `order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cause_statistics`
--

INSERT INTO `cause_statistics` (`id`, `cause_id`, `label`, `value`, `suffix`, `icon`, `order`, `created_at`, `updated_at`) VALUES
(52, 3, 'Litres', '350', 'K+', 'icon-support', 1, '2025-03-29 06:54:16', '2025-03-29 06:54:16'),
(53, 3, 'Wells Built', '50', '+', 'icon-health', 2, '2025-03-29 06:54:16', '2025-03-29 06:54:16'),
(54, 3, 'People', '100', 'K+', 'icon-spread-love', 3, '2025-03-29 06:54:16', '2025-03-29 06:54:16'),
(55, 3, 'Children', '20', 'K+', 'icon-fund', 4, '2025-03-29 06:54:16', '2025-03-29 06:54:16'),
(76, 5, 'Children Helped', '500', '+', 'icon-support-hand', 1, '2025-03-29 07:16:25', '2025-03-29 07:16:25'),
(77, 5, 'Sponsored Surgeries', '25', '+', 'icon-heart', 2, '2025-03-29 07:16:25', '2025-03-29 07:16:25'),
(78, 5, 'Partner Hospitals', '15', NULL, 'icon-fund', 3, '2025-03-29 07:16:25', '2025-03-29 07:16:25'),
(79, 5, 'Medications & Supplies Delivered', '1000', '+', 'icon-health', 4, '2025-03-29 07:16:25', '2025-03-29 07:16:25'),
(84, 4, 'Progress', '60', '%', 'icon-support', 1, '2025-03-29 08:46:23', '2025-03-29 08:46:23'),
(85, 4, 'Volunteers', '30', '+', 'icon-support-heart', 2, '2025-03-29 08:46:23', '2025-03-29 08:46:23'),
(86, 4, 'Acres of Land', '2', NULL, 'icon-circle-check', 3, '2025-03-29 08:46:23', '2025-03-29 08:46:23'),
(87, 4, 'Donors', '320', '+', 'icon-make-donation', 4, '2025-03-29 08:46:23', '2025-03-29 08:46:23');

-- --------------------------------------------------------

--
-- Table structure for table `team_members`
--

CREATE TABLE `team_members` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `position` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `team_members`
--

INSERT INTO `team_members` (`id`, `account_id`, `name`, `position`, `bio`, `profile_image`, `email`, `phone`, `order`, `created_at`, `updated_at`) VALUES
(1, 1, 'Sarah Mtemvu', 'NGO Coordinator', 'Natus irure eu volup', 'http://127.0.0.1:8000/storage/photos/1/Potraits/hmpuruti_Sarah_Mtemvu_-_NGO_Coordinator_realistic_potrait_--v_7352d14c-1b29-4a5d-86c6-c5b4b39bd387_3.png', 'tajyl@mailinator.com', '+1 (952) 996-7892', 172, '2025-03-16 08:21:39', '2025-03-24 07:58:53'),
(2, 1, 'John Mwakalinga', 'Church Treasurer', 'Et in magna sit inve', 'http://127.0.0.1:8000/storage/photos/1/hmpuruti_John_Mwakalinga_-_Church_Treasurer_potrait_--v_6.1_ba8ed96d-727a-4103-a6cf-7cc0eb005133_2.png', 'cyzyc@mailinator.com', '+1 (167) 477-7717', 31, '2025-03-24 07:57:29', '2025-03-24 07:58:22'),
(3, 1, 'Pastor Daniel Mwenda', 'Church Leader', 'Id qui ipsum porro', 'http://127.0.0.1:8000/storage/photos/1/Potraits/hmpuruti_Pastor_Daniel_Mwenda_-_Church_Leader_photo_realistic_687367f8-7622-440e-a97d-10b97982c03f_1.png', 'lajexilu@mailinator.com', '+1 (405) 483-8966', 317, '2025-03-24 07:58:07', '2025-03-24 07:58:07'),
(4, 1, 'Adena Tanner', 'Sunt eu ut culpa at', 'Possimus et consect', 'http://127.0.0.1:8000/storage/photos/2/hmpuruti_Amina_Juma_-_Community_Volunteer_photo_realistic_pro_6c0f38aa-3ade-4622-a7b6-7d949500add8_3.png', 'bygawa@mailinator.com', '+1 (651) 879-2208', 399, '2025-03-28 12:34:17', '2025-03-28 12:34:17');

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

CREATE TABLE `testimonials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cause_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `position` varchar(255) DEFAULT NULL,
  `content` text NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `rating` int(11) NOT NULL DEFAULT 5,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `testimonials`
--

INSERT INTO `testimonials` (`id`, `account_id`, `cause_id`, `name`, `position`, `content`, `avatar`, `rating`, `is_featured`, `order`, `created_at`, `updated_at`) VALUES
(3, NULL, NULL, 'Amos Patton', 'Contributor', '* This script is from React DevTools.\r\n * You\'re likely here because you thought it sent an error or warning to the console.\r\n * React DevTools patches the console to support features like appending component stacks, \r\n * so this file appears as a source. However, the console call actually came from another script.\r\n * To remove this script from stack traces, open your browser\'s DevTools (to enable source mapping) before these console calls happen.', 'http://127.0.0.1:8000/storage/photos/1/Testimonial/two.png', 4, 0, 1, '2025-03-16 13:52:18', '2025-03-16 13:52:18'),
(9, NULL, NULL, 'Hilda Nyerere', 'Social Worker', 'I never thought donating to our community projects could be this seamless. It has restored my faith in digital giving.', 'http://127.0.0.1:8000/storage/photos/1/Potraits/hmpuruti_Hilda_Nyerere_-_Social_Worker_photo_realistic_profil_0fcb278e-c0ad-4a38-90cc-d4f9632e9d7f_1.png', 5, 0, 0, '2025-03-24 07:52:07', '2025-03-24 07:52:07'),
(44, NULL, 3, 'Elijah Mwangi', 'Community Elder', 'For years, we have struggled to find clean water. Thanks to this initiative, our children no longer have to walk miles to fetch water.', 'http://127.0.0.1:8000/storage/photos/1/Potraits/hmpuruti_Peter_Mshana_Local_Business_Owner_photo_realistic_pr_1562a1b8-98c3-4cf4-82ff-6b27ac5b0eb2_0.png', 5, 0, 0, '2025-03-29 06:54:16', '2025-03-29 06:54:16'),
(45, NULL, 3, 'Fatima Rashid', 'Mother', 'Having access to safe drinking water has improved my family\'s health. This project is a true blessing!', 'http://127.0.0.1:8000/storage/photos/1/Potraits/hmpuruti_Sarah_Mtemvu_-_NGO_Coordinator_realistic_potrait_--v_7352d14c-1b29-4a5d-86c6-c5b4b39bd387_1.png', 5, 0, 0, '2025-03-29 06:54:16', '2025-03-29 06:54:16'),
(46, NULL, 3, 'Pastor Joseph Lema', 'Local Church Leader', 'Water is life, and this project is bringing life to our village. May God bless all those who contribute to this caus', 'http://127.0.0.1:8000/storage/photos/1/Potraits/hmpuruti_Pastor_Daniel_Mwenda_-_Church_Leader_photo_realistic_687367f8-7622-440e-a97d-10b97982c03f_1.png', 5, 0, 0, '2025-03-29 06:54:16', '2025-03-29 06:54:16'),
(47, NULL, 3, 'Asha Kombe', 'School Teacher', 'Now that we have clean water, students can focus on their education instead of fetching water all day', 'http://127.0.0.1:8000/storage/photos/1/Potraits/hmpuruti_Amina_Juma_-_Community_Volunteer_photo_realistic_pro_6c0f38aa-3ade-4622-a7b6-7d949500add8_1.png', 5, 0, 0, '2025-03-29 06:54:16', '2025-03-29 06:54:16'),
(64, NULL, 5, 'Aisha K.', 'Doctor', 'Thanks to this initiative, children in remote villages are receiving life-saving treatments they never had access to before', 'http://127.0.0.1:8000/storage/photos/1/Potraits/Aisha_K._Nurse_realistic_profile_photo_and_environme_ab590d88-a697-4587-8396-915057b251c1_3.png', 5, 0, 0, '2025-03-29 07:16:25', '2025-03-29 07:16:25'),
(65, NULL, 5, 'Dr. James R.', 'Pediatrician', 'The medical aid program has funded surgeries for children who had no hope. It\'s inspiring to be part of this mission', 'http://127.0.0.1:8000/storage/photos/1/Potraits/Dr._James_R._Pediatrician_realistic_profile_photo_an_635ae378-52a6-43e3-a43e-db0e129887ca_1.png', 5, 0, 0, '2025-03-29 07:16:25', '2025-03-29 07:16:25'),
(66, NULL, 5, 'Fatma L', 'Parent', 'My son needed an urgent heart surgery. This program made it possible, and today he is healthy and thriving', 'http://127.0.0.1:8000/storage/photos/1/Potraits/hmpuruti_Sarah_Mtemvu_-_NGO_Coordinator_realistic_potrait_--v_7352d14c-1b29-4a5d-86c6-c5b4b39bd387_3.png', 5, 0, 0, '2025-03-29 07:16:25', '2025-03-29 07:16:25'),
(67, NULL, 5, 'Jackson M', 'Social Worker', 'Medical access should not be a privilege. This platform is bridging the gap for children in Tanzania.', 'http://127.0.0.1:8000/storage/photos/1/Potraits/hmpuruti_Peter_Mshana_Local_Business_Owner_photo_realistic_pr_1562a1b8-98c3-4cf4-82ff-6b27ac5b0eb2_2.png', 5, 0, 0, '2025-03-29 07:16:25', '2025-03-29 07:16:25'),
(72, NULL, 4, 'John Mwakalebela', 'Community Leader', 'This church will be a beacon of hope for our community. It’s amazing to see people coming together to make this vision a reality', 'http://127.0.0.1:8000/storage/photos/1/Potraits/hmpuruti_Peter_Mshana_Local_Business_Owner_photo_realistic_pr_1562a1b8-98c3-4cf4-82ff-6b27ac5b0eb2_1.png', 5, 0, 0, '2025-03-29 08:46:23', '2025-03-29 08:46:23'),
(73, NULL, 4, 'Sister Maria Njoroge', 'Missionary', 'A place of worship is more than a building; it’s a foundation for faith and unity. I am honored to support this cause.\"', 'http://127.0.0.1:8000/storage/photos/1/Potraits/hmpuruti_Sister_Maria_Njoroge_Missionary_photo_realistic_prof_cdb46b5c-dcbd-4194-9782-b2262066621d_1.png', 5, 0, 0, '2025-03-29 08:46:24', '2025-03-29 08:46:24'),
(74, NULL, 4, 'Rev. Samuel Ndulu', 'Pastor', 'With your support, we are creating a sacred space where people can find spiritual guidance, peace, and fellowship.', 'http://127.0.0.1:8000/storage/photos/1/Potraits/hmpuruti_Rev._Joseph_Kimaro_-_Bishop_photo_realistic_profile__c1fb8cac-b910-4f21-9eb1-c40a84121cd3_2.png', 5, 0, 0, '2025-03-29 08:46:24', '2025-03-29 08:46:24'),
(75, NULL, 4, 'Peter Mshana', 'Local Business Owner', 'Giving towards this church is investing in the future of our children. A place to learn, pray, and grow together', 'http://127.0.0.1:8000/storage/photos/1/Potraits/hmpuruti_Peter_Mshana_Local_Business_Owner_photo_realistic_pr_1562a1b8-98c3-4cf4-82ff-6b27ac5b0eb2_3.png', 5, 0, 0, '2025-03-29 08:46:24', '2025-03-29 08:46:24');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `account_id` bigint(20) UNSIGNED NOT NULL,
  `cause_id` bigint(20) UNSIGNED NOT NULL,
  `mobile` varchar(255) NOT NULL,
  `reference` varchar(255) NOT NULL,
  `channel` varchar(255) NOT NULL,
  `amount` decimal(20,2) NOT NULL,
  `fee_percentage` double DEFAULT NULL,
  `fee` decimal(10,2) DEFAULT NULL,
  `net_amount` decimal(20,2) DEFAULT NULL,
  `donor_name` varchar(255) DEFAULT NULL,
  `donor_email` varchar(255) DEFAULT NULL,
  `donor_phone` varchar(255) DEFAULT NULL,
  `response_message` text DEFAULT NULL,
  `external_reference` text DEFAULT NULL,
  `payment_id` varchar(255) DEFAULT NULL,
  `channel_reference` varchar(255) DEFAULT NULL,
  `utility_reference` varchar(255) DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'PENDING',
  `dividend_status` varchar(255) NOT NULL DEFAULT 'PENDING',
  `dividend_status_message` text DEFAULT NULL,
  `payment_date` datetime DEFAULT NULL,
  `expire_at` datetime DEFAULT NULL,
  `message` text DEFAULT NULL,
  `is_anonymous` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `account_id`, `cause_id`, `mobile`, `reference`, `channel`, `amount`, `fee_percentage`, `fee`, `net_amount`, `donor_name`, `donor_email`, `donor_phone`, `response_message`, `external_reference`, `payment_id`, `channel_reference`, `utility_reference`, `status`, `dividend_status`, `dividend_status_message`, `payment_date`, `expire_at`, `message`, `is_anonymous`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 3, '0717337273', '3_2025032811073434834', 'Tigo', 10000.00, 0.025, 250.00, 9750.00, NULL, NULL, NULL, 'success', 'e7a9eb7e-e905-49b9-92b5-568ff0ef5c80', '1811aea0-9e5e-43ba-984c-939c83ff07c3', '0a8c45a5-f798-4d04-9afb-d0a6172d8234', '3_2025032811073434834', 'SUCCESS', 'PENDING', NULL, NULL, '2025-03-28 11:07:34', NULL, 0, '2025-03-28 08:07:34', '2025-03-28 08:07:34', NULL),
(2, 2, 1, '0717337273', '1_2025032814292190833', 'Tigo', 50000.00, 0.025, 1250.00, 48750.00, NULL, NULL, NULL, 'success', '88284e9c-ddea-41cb-ad0e-f9ca7c31ffd2', '3627be31-4558-43bc-895e-92ef27a9dd21', '433619d2-fcec-4592-baa6-dc3edc8303b4', '1_2025032814292190833', 'SUCCESS', 'PENDING', NULL, NULL, '2025-03-28 14:29:21', NULL, 0, '2025-03-28 11:29:21', '2025-03-28 11:29:42', NULL),
(3, 1, 3, '0747282029', '3_2025032815364834055', 'Mpesa', 100000.00, 0.025, 2500.00, 97500.00, NULL, NULL, NULL, 'success', '14360360-cebb-4242-b309-2d0dc0bf252b', 'f31afe75-078e-40b2-927c-b30ae5ad0ddc', 'f77a0777-3723-4e4d-9378-7e49444c765e', '3_2025032815364834055', 'SUCCESS', 'PENDING', NULL, NULL, '2025-03-28 15:36:48', NULL, 0, '2025-03-28 12:36:48', '2025-03-28 12:36:48', NULL),
(4, 2, 4, '0717337273', '4_2025032911404951725', 'Tigo', 50000.00, 0.025, 1250.00, 48750.00, NULL, NULL, NULL, 'success', 'b93c88dc-fa9b-45bc-882f-42e6be9704a0', '8b7b18ac-1efe-4356-b689-dc72bf1710c3', '895e9c3c-525d-420f-8e09-227d7d676684', '4_2025032911404951725', 'SUCCESS', 'PENDING', NULL, NULL, '2025-03-29 11:40:49', NULL, 0, '2025-03-29 08:40:49', '2025-03-29 08:41:17', NULL),
(5, 2, 4, '0717337273', '4_2025032911452082724', 'Tigo', 10000.00, 0.025, 250.00, 9750.00, NULL, NULL, NULL, 'success', '9204ac60-8988-4932-9309-503ce5152a3d', '095370e3-dd20-4cbe-99b7-2dd804aa598e', 'bab9a784-116e-410f-b61a-902b999134f1', '4_2025032911452082724', 'SUCCESS', 'PENDING', NULL, NULL, '2025-03-29 11:45:20', NULL, 0, '2025-03-29 08:45:20', '2025-03-29 08:45:21', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accounts`
--
ALTER TABLE `accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `accounts_slug_unique` (`slug`);

--
-- Indexes for table `causes`
--
ALTER TABLE `causes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `causes_slug_unique` (`slug`),
  ADD UNIQUE KEY `causes_cause_code_unique` (`cause_code`),
  ADD KEY `causes_category_id_foreign` (`category_id`),
  ADD KEY `causes_account_id_foreign` (`account_id`),
  ADD KEY `causes_user_id_foreign` (`user_id`);

--
-- Indexes for table `cause_faqs`
--
ALTER TABLE `cause_faqs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cause_faqs_account_id_foreign` (`account_id`),
  ADD KEY `cause_faqs_cause_id_foreign` (`cause_id`);

--
-- Indexes for table `cause_statistics`
--
ALTER TABLE `cause_statistics`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cause_statistics_cause_id_foreign` (`cause_id`);

--
-- Indexes for table `team_members`
--
ALTER TABLE `team_members`
  ADD PRIMARY KEY (`id`),
  ADD KEY `team_members_account_id_foreign` (`account_id`);

--
-- Indexes for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `testimonials_account_id_foreign` (`account_id`),
  ADD KEY `testimonials_cause_id_foreign` (`cause_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `transactions_account_id_foreign` (`account_id`),
  ADD KEY `transactions_cause_id_foreign` (`cause_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accounts`
--
ALTER TABLE `accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `causes`
--
ALTER TABLE `causes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `cause_faqs`
--
ALTER TABLE `cause_faqs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT for table `cause_statistics`
--
ALTER TABLE `cause_statistics`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=88;

--
-- AUTO_INCREMENT for table `team_members`
--
ALTER TABLE `team_members`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `testimonials`
--
ALTER TABLE `testimonials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=76;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `causes`
--
ALTER TABLE `causes`
  ADD CONSTRAINT `causes_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`),
  ADD CONSTRAINT `causes_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `cause_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `causes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `cause_faqs`
--
ALTER TABLE `cause_faqs`
  ADD CONSTRAINT `cause_faqs_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cause_faqs_cause_id_foreign` FOREIGN KEY (`cause_id`) REFERENCES `causes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cause_statistics`
--
ALTER TABLE `cause_statistics`
  ADD CONSTRAINT `cause_statistics_cause_id_foreign` FOREIGN KEY (`cause_id`) REFERENCES `causes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `team_members`
--
ALTER TABLE `team_members`
  ADD CONSTRAINT `team_members_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD CONSTRAINT `testimonials_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `testimonials_cause_id_foreign` FOREIGN KEY (`cause_id`) REFERENCES `causes` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_account_id_foreign` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `transactions_cause_id_foreign` FOREIGN KEY (`cause_id`) REFERENCES `causes` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
