-- =====================================================================
-- TAMBAHAN: berkas persyaratan per lowongan (1 kolom PDF per persyaratan)
-- Untuk database yang SUDAH berisi data. Tidak menghapus data apa pun.
-- Jalankan SEKALI: phpMyAdmin > pilih database monitoring_pdlk > tab SQL,
-- tempel seluruh isi file ini > Go.
-- Lowongan lama tanpa persyaratan tetap memakai 1 file PDF gabungan.
-- =====================================================================

CREATE TABLE IF NOT EXISTS `vacancy_documents` (
    `id` BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `vacancy_id` BIGINT,
    `name` VARCHAR(255) COMMENT 'Nama berkas persyaratan, mis. KTM, CV, Transkrip nilai',
    `is_required` BOOLEAN DEFAULT FALSE,
    `display_order` INTEGER,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `created_by` BIGINT,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_by` BIGINT,
    `is_active` BOOLEAN DEFAULT TRUE,
    CONSTRAINT vacancy_documents_vacancy_id_fkey FOREIGN KEY (vacancy_id) REFERENCES vacancies(id) ON DELETE CASCADE,
    CONSTRAINT vacancy_documents_created_by_fkey FOREIGN KEY (created_by) REFERENCES users(id),
    CONSTRAINT vacancy_documents_updated_by_fkey FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `application_documents` (
    `id` BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `application_id` BIGINT,
    `vacancy_document_id` BIGINT,
    `document_name` VARCHAR(255) COMMENT 'Salinan nama persyaratan saat mendaftar',
    `file_path` VARCHAR(255),
    `original_name` VARCHAR(255),
    `file_size` BIGINT,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `created_by` BIGINT,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_by` BIGINT,
    `is_active` BOOLEAN DEFAULT TRUE,
    CONSTRAINT application_documents_application_id_fkey FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    CONSTRAINT application_documents_vacancy_document_id_fkey FOREIGN KEY (vacancy_document_id) REFERENCES vacancy_documents(id),
    CONSTRAINT application_documents_created_by_fkey FOREIGN KEY (created_by) REFERENCES users(id),
    CONSTRAINT application_documents_updated_by_fkey FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cek: hasilnya harus 2
SELECT COUNT(*) AS tabel_baru FROM information_schema.tables
WHERE table_schema = DATABASE() AND table_name IN ('vacancy_documents', 'application_documents');
