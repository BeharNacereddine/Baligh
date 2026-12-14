
SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;

/*CREATE DATABASE IF NOT EXISTS balligh_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE balligh_db;
*/

-- ── USERS ─────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
  id         VARCHAR(36)  NOT NULL PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  email      VARCHAR(150) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,
  role       ENUM('citizen','admin') NOT NULL DEFAULT 'citizen',
  banned     TINYINT(1)   NOT NULL DEFAULT 0,
  joined     DATE         NOT NULL DEFAULT (CURDATE()),
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email (email),
  INDEX idx_role  (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── REPORTS ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS reports (
  id          VARCHAR(36)   NOT NULL PRIMARY KEY,
  user_id     VARCHAR(36)   NOT NULL,
  ref_num     VARCHAR(30)   DEFAULT NULL,
  title       VARCHAR(255)  NOT NULL,
  description TEXT          NOT NULL,
  category    ENUM('road','lighting','waste','water','other') NOT NULL DEFAULT 'other',
  wilaya      VARCHAR(100)  NOT NULL,
  commune     VARCHAR(100)  NOT NULL,
  status      ENUM('pending','processing','resolved') NOT NULL DEFAULT 'pending',
  priority    ENUM('urgent','normal','low')           NOT NULL DEFAULT 'normal',
  lat         DECIMAL(10,7) DEFAULT NULL,
  lng         DECIMAL(10,7) DEFAULT NULL,
  votes       INT           NOT NULL DEFAULT 0,
  is_anonymous TINYINT(1)   NOT NULL DEFAULT 0,
  created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_status   (status),
  INDEX idx_category (category),
  INDEX idx_wilaya   (wilaya),
  INDEX idx_user     (user_id),
  INDEX idx_created  (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── REPORT IMAGES ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS report_images (
  id         INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  report_id  VARCHAR(36)  NOT NULL,
  filename   VARCHAR(255) NOT NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  INDEX idx_report (report_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── REPORT VOTES ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS report_votes (
  report_id  VARCHAR(36) NOT NULL,
  user_id    VARCHAR(36) NOT NULL,
  created_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (report_id, user_id),
  FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── REPORT HISTORY ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS report_history (
  id           INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  report_id    VARCHAR(36)  NOT NULL,
  from_status  VARCHAR(20)  DEFAULT NULL,
  to_status    VARCHAR(20)  NOT NULL,
  changed_by   VARCHAR(36)  DEFAULT NULL,
  changed_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  INDEX idx_report (report_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── COMMENTS ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS comments (
  id           INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  report_id    VARCHAR(36)  NOT NULL,
  user_id      VARCHAR(36)  DEFAULT NULL,
  is_admin     TINYINT(1)   NOT NULL DEFAULT 0,
  author_name  VARCHAR(100) NOT NULL,
  text         TEXT         NOT NULL,
  created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  INDEX idx_report (report_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── NOTIFICATIONS ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS notifications (
  id         INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
  target     VARCHAR(36)  NOT NULL,
  type       VARCHAR(30)  NOT NULL,
  title      VARCHAR(255) NOT NULL,
  body       TEXT         NOT NULL,
  report_id  VARCHAR(36)  DEFAULT NULL,
  is_read    TINYINT(1)   NOT NULL DEFAULT 0,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_target (target),
  INDEX idx_read   (is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


INSERT INTO users (id, name, email, password, role, joined)
SELECT UUID(), 'Administrateur Balligh+', 'admin@balligh.dz',

  '$2y$12$2EDEQROsYC.K1htGK2G/G.KQUpZR0dlyAht0ZhOw3qcoKRke01UVy',
  'admin', CURDATE()
WHERE NOT EXISTS (SELECT 1 FROM users WHERE role='admin');


SET foreign_key_checks = 1;
