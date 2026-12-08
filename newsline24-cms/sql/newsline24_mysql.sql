-- Newsline24 for MySQL 5.7+ / MariaDB 10.3+ -- import ONCE in phpMyAdmin (Import tab)
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS categories (
  id SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, slug VARCHAR(80) NOT NULL UNIQUE, name VARCHAR(100) NOT NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0, in_nav TINYINT(1) NOT NULL DEFAULT 1) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS sources (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(190) NOT NULL UNIQUE, url VARCHAR(500)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS articles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, category_id SMALLINT UNSIGNED NOT NULL, source_id INT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE, title VARCHAR(255) NOT NULL, summary TEXT NOT NULL, body MEDIUMTEXT NULL,
  author VARCHAR(150) NULL, image_url VARCHAR(500) NULL, source_url VARCHAR(1000) NULL,
  status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft', is_lead TINYINT(1) NOT NULL DEFAULT 0,
  view_count INT NOT NULL DEFAULT 0, external_id CHAR(32) NULL, published_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_external (source_id, external_id), KEY idx_status_pub (status, published_at), KEY idx_cat (category_id, status, published_at),
  FOREIGN KEY (category_id) REFERENCES categories(id), FOREIGN KEY (source_id) REFERENCES sources(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS article_views (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, article_id BIGINT UNSIGNED NOT NULL, viewed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_recent (viewed_at, article_id), FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(100) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS feeds (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(190) NOT NULL, feed_url VARCHAR(255) NOT NULL UNIQUE, source_id INT NOT NULL,
  category_id SMALLINT UNSIGNED NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1, last_fetched_at DATETIME NULL, last_error VARCHAR(255) NULL,
  FOREIGN KEY (source_id) REFERENCES sources(id), FOREIGN KEY (category_id) REFERENCES categories(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE OR REPLACE VIEW v_lead_story AS
  SELECT a.*, c.name AS category_name FROM articles a JOIN categories c ON c.id = a.category_id
  WHERE a.status = 'published' AND a.is_lead = 1 ORDER BY a.published_at DESC LIMIT 1;
CREATE OR REPLACE VIEW v_latest AS
  SELECT a.id, a.slug, a.title, a.summary, a.image_url, a.view_count, a.published_at, c.name AS category_name, c.slug AS category_slug, s.name AS source_name
  FROM articles a JOIN categories c ON c.id = a.category_id LEFT JOIN sources s ON s.id = a.source_id WHERE a.status = 'published';
CREATE OR REPLACE VIEW v_most_read AS
  SELECT a.id, a.slug, a.title, COUNT(v.id) AS views_7d FROM articles a
  JOIN article_views v ON v.article_id = a.id AND v.viewed_at > NOW() - INTERVAL 7 DAY
  WHERE a.status = 'published' GROUP BY a.id, a.slug, a.title;

INSERT IGNORE INTO categories (slug, name, sort_order) VALUES
 ('world','World News',1),('regional','Regional News',2),('ai','Artificial Intelligence',3),('business','Business',4),('politics','Politics',5),
 ('crime','Crime',6),('technology','Technology',7),('science','Science',8),('health','Health',9),('sports','Sports',10),
 ('entertainment','Entertainment',11),('americas','Americas',12),('europe','Europe',13),('middle-east','Middle East',14);
INSERT IGNORE INTO sources (name) VALUES ('Newsline24 Desk');
INSERT IGNORE INTO articles (category_id, source_id, slug, title, summary, body, author, status, is_lead, published_at)
 SELECT 1, 1, 'welcome-to-newsline24', 'Welcome to Newsline24', 'Your site is live. Delete this sample story from the dashboard and publish your own.', 'This is a sample story. Replace it with your own reporting.', 'Newsline24 Desk', 'published', 1, NOW();
