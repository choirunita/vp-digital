-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 19 Nov 2026 pada 10.00
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `vp_digital_laravel`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `audit_log`
--

CREATE TABLE `audit_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `entity` varchar(100) DEFAULT NULL,
  `entity_id` bigint(20) UNSIGNED DEFAULT NULL,
  `detail` text NOT NULL DEFAULT '',
  `ip` varchar(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `audit_log`
--

INSERT INTO `audit_log` (`id`, `at`, `user_id`, `username`, `action`, `entity`, `entity_id`, `detail`, `ip`) VALUES
(1, '2026-11-18 19:32:58', 1, 'admin', 'LOGIN', 'user', 1, '', '::1'),
(2, '2026-11-18 19:42:59', 1, 'admin', 'LOGOUT', 'user', 1, '', '::1'),
(3, '2026-11-18 19:43:11', 1, 'admin', 'LOGIN', 'user', 1, '', '::1'),
(4, '2026-11-18 21:04:53', 1, 'admin', 'LOGOUT', 'user', 1, '', '::1'),
(5, '2026-11-18 21:05:39', 1, 'admin', 'LOGIN', 'user', 1, '', '::1'),
(6, '2026-11-18 23:23:31', 1, 'admin', 'LOGOUT', 'user', 1, '', '::1'),
(7, '2026-11-18 23:23:45', NULL, 'sesdir', 'LOGIN_GAGAL', 'user', NULL, '', '::1'),
(8, '2026-11-18 23:24:07', 6, 'sesdir', 'LOGIN', 'user', 6, '', '::1'),
(9, '2026-11-18 23:29:11', 6, 'sesdir', 'LOGOUT', 'user', 6, '', '::1'),
(10, '2026-11-18 23:29:21', 1, 'admin', 'LOGIN', 'user', 1, '', '::1'),
(11, '2026-11-18 23:42:29', 1, 'admin', 'LOGOUT', 'user', 1, '', '::1'),
(12, '2026-11-18 23:43:21', 1, 'admin', 'LOGIN', 'user', 1, '', '::1'),
(13, '2026-11-18 23:50:04', 1, 'admin', 'LOGOUT', 'user', 1, '', '::1'),
(14, '2026-11-18 23:50:22', 2, 'maker', 'LOGIN', 'user', 2, '', '::1'),
(15, '2026-11-18 23:50:27', 2, 'maker', 'VP_DRAFT', 'vp', 1, 'MASS', '::1'),
(16, '2026-11-18 23:50:35', 2, 'maker', 'VP_DRAFT', 'vp', 2, 'SINGLE', '::1'),
(17, '2026-11-18 23:55:49', 2, 'maker', 'REKENING_AJUKAN', 'vendor', 1, 'BNI 00112233', '::1'),
(18, '2026-11-18 23:55:56', 2, 'maker', 'LOGOUT', 'user', 2, '', '::1'),
(19, '2026-11-18 23:56:12', 3, 'checker', 'LOGIN', 'user', 3, '', '::1'),
(20, '2026-11-18 23:56:34', 3, 'checker', 'REKENING_SETUJU', 'vendor', 1, '', '::1'),
(21, '2026-11-18 23:59:34', 3, 'checker', 'LOGOUT', 'user', 3, '', '::1'),
(22, '2026-11-18 23:59:47', 2, 'maker', 'LOGIN', 'user', 2, '', '::1'),
(23, '2026-11-19 00:05:32', 2, 'maker', 'VP_DRAFT', 'vp', 3, 'SINGLE', '::1'),
(24, '2026-11-19 00:17:07', 2, 'maker', 'VP_PDF_PRATINJAU', 'vp', 3, 'Draft #3', '::1'),
(25, '2026-11-19 00:19:05', 2, 'maker', 'VP_PDF_PRATINJAU', 'vp', 3, 'Draft #3', '::1'),
(26, '2026-11-19 00:23:13', 2, 'maker', 'VP_PDF_PRATINJAU', 'vp', 3, 'Draft #3', '::1');

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_11_19_000003_create_vp_digital_tables', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pcs_accounts`
--

CREATE TABLE `pcs_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `bank` varchar(100) NOT NULL,
  `account_no` varchar(100) NOT NULL,
  `account_name` varchar(255) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('ysveUIw9DzH5aimxg6Yt4udkMDnrf1EgVsWlSXcW', 2, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'YTo1OntzOjY6Il90b2tlbiI7czo0MDoiWGJaa0JPUWRNRHlCYURjYmlneEM2NWNSVE1OVFpGVmoyaENORTdmbyI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NTE6Imh0dHA6Ly9sb2NhbGhvc3QvdnAtZGlnaXRhbC1sYXJhdmVsL3B1YmxpYy92cC8zL3BkZiI7czo1OiJyb3V0ZSI7czo2OiJ2cC5wZGYiO31zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToyO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiI4N2Q1YTczNmM4ZjRhNzhhOGUyNWQ3YjdhOTYzNjU3MTZiYTU5OGE4MjAwN2NiZjcwNGZlZTgxY2ZiNWMwNGU1Ijt9', 1795072994);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `role` enum('maker','checker','approver1','approver2','sesdir','admin','guest') NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `signature_path` varchar(255) DEFAULT NULL,
  `must_change_pw` tinyint(1) NOT NULL DEFAULT 0,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `title`, `role`, `active`, `signature_path`, `must_change_pw`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$12$diaSwhjdCBp3MWcIMt1Xm.EZ4QynXiWho27GwLBcjdSgyVu//q1O6', 'Admin Sistem', 'Tim TI', 'admin', 1, NULL, 0, NULL, '2026-11-18 19:31:39', '2026-11-18 19:38:27'),
(2, 'maker', '$2y$12$4J3mqAaTYg5ixLd46uWRtucybH1giTbGG/ASCC4KAftPWDXadZ8My', 'Staf Keuangan', 'Staf Keuangan', 'maker', 1, NULL, 0, NULL, '2026-11-18 19:38:26', '2026-11-18 19:38:26'),
(3, 'checker', '$2y$12$Oa8jeYG/X2NPHBbMiXHAW.Y/dkhjLL1DBiZ0q20mcvWLUyMY3EaHC', 'Manager Keuangan', 'Manager Keuangan', 'checker', 1, NULL, 0, NULL, '2026-11-18 19:38:26', '2026-11-18 19:38:26'),
(4, 'approver1', '$2y$12$SdE1kIY9LNrK.5BE0rpyQuhBtqvVW5nsHHZGBtkwIP/l1nVDIGMjW', 'Direktur Keuangan', 'Direktur Keuangan', 'approver1', 1, NULL, 0, NULL, '2026-11-18 19:38:26', '2026-11-18 19:38:26'),
(5, 'approver2', '$2y$12$Mxzhs/GVsc71AaRHh5bpeecmY/gBxGySYf/46DKpqJsMKaS2eprTy', 'Direktur Utama', 'Direktur Utama', 'approver2', 1, NULL, 0, NULL, '2026-11-18 19:38:26', '2026-11-18 19:38:26'),
(6, 'sesdir', '$2y$12$Nzbc6jPyI3ZhjDdNoaWGEeKdI1rapJmLCLZYwZXvPL3etxp1qEyV.', 'Sekretaris Direksi', 'Sekretaris Direksi', 'sesdir', 1, NULL, 0, NULL, '2026-11-18 19:38:26', '2026-11-18 19:38:26'),
(7, 'guest', '$2y$12$0kR/Ygf2vKYED6/Fz6z49u9XFNpSjMUbniOhepuRzn44BJuiwMmB.', 'Tamu (demo)', 'Hanya melihat', 'guest', 1, NULL, 0, NULL, '2026-11-18 19:38:27', '2026-11-18 19:38:27');

-- --------------------------------------------------------

--
-- Struktur dari tabel `vendors`
--

CREATE TABLE `vendors` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'Vendor',
  `bank` varchar(100) NOT NULL,
  `account_no` varchar(100) NOT NULL,
  `account_name` varchar(255) NOT NULL,
  `status` enum('PENDING','ACTIVE','REJECTED','INACTIVE') NOT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `vendors`
--

INSERT INTO `vendors` (`id`, `name`, `category`, `bank`, `account_no`, `account_name`, `status`, `attachment_path`, `created_by`, `created_at`, `reviewed_by`, `reviewed_at`, `review_note`) VALUES
(1, 'CV Tiga Meri', 'Vendor', 'BNI', '00112233', 'CV Tiga Meri', 'ACTIVE', NULL, 2, '2026-11-18 23:55:49', 3, '2026-11-18 23:56:34', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `vendor_changes`
--

CREATE TABLE `vendor_changes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `vendor_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `bank` varchar(100) NOT NULL,
  `account_no` varchar(100) NOT NULL,
  `account_name` varchar(255) NOT NULL,
  `reason` text NOT NULL DEFAULT '',
  `status` enum('PENDING','APPROVED','REJECTED') NOT NULL,
  `requested_by` bigint(20) UNSIGNED NOT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `review_note` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `vp`
--

CREATE TABLE `vp` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reg_no` varchar(255) DEFAULT NULL,
  `status` enum('DRAFT','DIAJUKAN','DIKEMBALIKAN','DIPERIKSA','DISETUJUI','DICETAK','SELESAI','DITOLAK') NOT NULL,
  `kind` enum('SINGLE','MASS') NOT NULL,
  `pcs_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ref_no` varchar(255) NOT NULL DEFAULT '',
  `pay_date` date DEFAULT NULL,
  `description` text NOT NULL DEFAULT '',
  `total` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `return_note` text DEFAULT NULL,
  `maker_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `submitted_at` timestamp NULL DEFAULT NULL,
  `checker_id` bigint(20) UNSIGNED DEFAULT NULL,
  `checked_at` timestamp NULL DEFAULT NULL,
  `approver1_id` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `printed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `printed_at` timestamp NULL DEFAULT NULL,
  `completed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `doc_hash` varchar(128) DEFAULT NULL,
  `verify_code` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `vp`
--

INSERT INTO `vp` (`id`, `reg_no`, `status`, `kind`, `pcs_account_id`, `ref_no`, `pay_date`, `description`, `total`, `revision`, `return_note`, `maker_id`, `created_at`, `submitted_at`, `checker_id`, `checked_at`, `approver1_id`, `approved_at`, `printed_by`, `printed_at`, `completed_by`, `completed_at`, `doc_hash`, `verify_code`) VALUES
(1, NULL, 'DRAFT', 'MASS', NULL, '', '2026-11-19', '', 0, 0, NULL, 2, '2026-11-18 23:50:27', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2, NULL, 'DRAFT', 'SINGLE', NULL, '', '2026-11-19', '', 0, 0, NULL, 2, '2026-11-18 23:50:35', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(3, NULL, 'DRAFT', 'SINGLE', NULL, '', '2026-11-19', '', 0, 0, NULL, 2, '2026-11-19 00:05:32', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `vp_attachments`
--

CREATE TABLE `vp_attachments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `vp_id` bigint(20) UNSIGNED NOT NULL,
  `filename` varchar(255) NOT NULL,
  `stored_name` varchar(255) NOT NULL,
  `size` bigint(20) UNSIGNED NOT NULL,
  `sha256` varchar(128) NOT NULL,
  `uploaded_by` bigint(20) UNSIGNED NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `vp_history`
--

CREATE TABLE `vp_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `vp_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(255) NOT NULL,
  `from_status` varchar(30) DEFAULT NULL,
  `to_status` varchar(30) DEFAULT NULL,
  `note` text NOT NULL DEFAULT '',
  `at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `vp_history`
--

INSERT INTO `vp_history` (`id`, `vp_id`, `user_id`, `action`, `from_status`, `to_status`, `note`, `at`) VALUES
(1, 1, 2, 'Draft dibuat', NULL, 'DRAFT', '', '2026-11-18 23:50:27'),
(2, 2, 2, 'Draft dibuat', NULL, 'DRAFT', '', '2026-11-18 23:50:35'),
(3, 3, 2, 'Draft dibuat', NULL, 'DRAFT', '', '2026-11-19 00:05:32');

-- --------------------------------------------------------

--
-- Struktur dari tabel `vp_lines`
--

CREATE TABLE `vp_lines` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `vp_id` bigint(20) UNSIGNED NOT NULL,
  `vendor_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `bank` varchar(100) NOT NULL,
  `account_no` varchar(100) NOT NULL,
  `account_name` varchar(255) NOT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `note` text NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `vp_seq`
--

CREATE TABLE `vp_seq` (
  `year` smallint(5) UNSIGNED NOT NULL,
  `month` tinyint(3) UNSIGNED NOT NULL,
  `last` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audit_log_user_id_foreign` (`user_id`),
  ADD KEY `audit_log_entity_entity_id_index` (`entity`,`entity_id`);

--
-- Indeks untuk tabel `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indeks untuk tabel `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indeks untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indeks untuk tabel `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indeks untuk tabel `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indeks untuk tabel `pcs_accounts`
--
ALTER TABLE `pcs_accounts`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_username_unique` (`username`);

--
-- Indeks untuk tabel `vendors`
--
ALTER TABLE `vendors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vendors_created_by_foreign` (`created_by`),
  ADD KEY `vendors_reviewed_by_foreign` (`reviewed_by`),
  ADD KEY `vendors_bank_account_no_index` (`bank`,`account_no`);

--
-- Indeks untuk tabel `vendor_changes`
--
ALTER TABLE `vendor_changes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vendor_changes_vendor_id_foreign` (`vendor_id`),
  ADD KEY `vendor_changes_requested_by_foreign` (`requested_by`),
  ADD KEY `vendor_changes_reviewed_by_foreign` (`reviewed_by`);

--
-- Indeks untuk tabel `vp`
--
ALTER TABLE `vp`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `vp_reg_no_unique` (`reg_no`),
  ADD UNIQUE KEY `vp_verify_code_unique` (`verify_code`),
  ADD KEY `vp_pcs_account_id_foreign` (`pcs_account_id`),
  ADD KEY `vp_maker_id_foreign` (`maker_id`),
  ADD KEY `vp_checker_id_foreign` (`checker_id`),
  ADD KEY `vp_approver1_id_foreign` (`approver1_id`),
  ADD KEY `vp_printed_by_foreign` (`printed_by`),
  ADD KEY `vp_completed_by_foreign` (`completed_by`),
  ADD KEY `vp_status_submitted_at_index` (`status`,`submitted_at`);

--
-- Indeks untuk tabel `vp_attachments`
--
ALTER TABLE `vp_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vp_attachments_vp_id_foreign` (`vp_id`),
  ADD KEY `vp_attachments_uploaded_by_foreign` (`uploaded_by`);

--
-- Indeks untuk tabel `vp_history`
--
ALTER TABLE `vp_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vp_history_vp_id_foreign` (`vp_id`),
  ADD KEY `vp_history_user_id_foreign` (`user_id`);

--
-- Indeks untuk tabel `vp_lines`
--
ALTER TABLE `vp_lines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vp_lines_vp_id_foreign` (`vp_id`),
  ADD KEY `vp_lines_vendor_id_foreign` (`vendor_id`);

--
-- Indeks untuk tabel `vp_seq`
--
ALTER TABLE `vp_seq`
  ADD PRIMARY KEY (`year`,`month`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `pcs_accounts`
--
ALTER TABLE `pcs_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `vendors`
--
ALTER TABLE `vendors`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `vendor_changes`
--
ALTER TABLE `vendor_changes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `vp`
--
ALTER TABLE `vp`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `vp_attachments`
--
ALTER TABLE `vp_attachments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `vp_history`
--
ALTER TABLE `vp_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `vp_lines`
--
ALTER TABLE `vp_lines`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `audit_log_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `vendors`
--
ALTER TABLE `vendors`
  ADD CONSTRAINT `vendors_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `vendors_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `vendor_changes`
--
ALTER TABLE `vendor_changes`
  ADD CONSTRAINT `vendor_changes_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `vendor_changes_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `vendor_changes_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`);

--
-- Ketidakleluasaan untuk tabel `vp`
--
ALTER TABLE `vp`
  ADD CONSTRAINT `vp_approver1_id_foreign` FOREIGN KEY (`approver1_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `vp_checker_id_foreign` FOREIGN KEY (`checker_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `vp_completed_by_foreign` FOREIGN KEY (`completed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `vp_maker_id_foreign` FOREIGN KEY (`maker_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `vp_pcs_account_id_foreign` FOREIGN KEY (`pcs_account_id`) REFERENCES `pcs_accounts` (`id`),
  ADD CONSTRAINT `vp_printed_by_foreign` FOREIGN KEY (`printed_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `vp_attachments`
--
ALTER TABLE `vp_attachments`
  ADD CONSTRAINT `vp_attachments_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `vp_attachments_vp_id_foreign` FOREIGN KEY (`vp_id`) REFERENCES `vp` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `vp_history`
--
ALTER TABLE `vp_history`
  ADD CONSTRAINT `vp_history_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `vp_history_vp_id_foreign` FOREIGN KEY (`vp_id`) REFERENCES `vp` (`id`);

--
-- Ketidakleluasaan untuk tabel `vp_lines`
--
ALTER TABLE `vp_lines`
  ADD CONSTRAINT `vp_lines_vendor_id_foreign` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`),
  ADD CONSTRAINT `vp_lines_vp_id_foreign` FOREIGN KEY (`vp_id`) REFERENCES `vp` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
