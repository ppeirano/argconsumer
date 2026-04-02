-- =============================================================
-- ArgConsumer Intelligence - Esquema de Base de Datos
-- Herramienta de inteligencia de mercado para Mercado Libre AR
-- =============================================================

CREATE DATABASE IF NOT EXISTS argconsumer
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE argconsumer;

-- Tabla principal de consultas realizadas
CREATE TABLE IF NOT EXISTS consultas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  categoria_id VARCHAR(20) NOT NULL,
  categoria_nombre VARCHAR(255) NOT NULL,
  INDEX idx_categoria (categoria_id),
  INDEX idx_fecha (fecha)
) ENGINE=InnoDB;

-- Resultados agregados de cada consulta
CREATE TABLE IF NOT EXISTS resultados (
  id INT AUTO_INCREMENT PRIMARY KEY,
  consulta_id INT NOT NULL,
  total_pubs INT NOT NULL DEFAULT 0,
  precio_avg DECIMAL(12,2) DEFAULT 0,
  precio_min DECIMAL(12,2) DEFAULT 0,
  precio_max DECIMAL(12,2) DEFAULT 0,
  ratio_nuevos DECIMAL(5,2) DEFAULT 0,
  ratio_usados DECIMAL(5,2) DEFAULT 0,
  temp_mercado VARCHAR(20) NOT NULL DEFAULT 'templado',
  FOREIGN KEY (consulta_id) REFERENCES consultas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Keywords trending extraídas de títulos de publicaciones
CREATE TABLE IF NOT EXISTS keywords (
  id INT AUTO_INCREMENT PRIMARY KEY,
  consulta_id INT NOT NULL,
  keyword VARCHAR(100) NOT NULL,
  frecuencia INT NOT NULL DEFAULT 1,
  posicion INT NOT NULL,
  FOREIGN KEY (consulta_id) REFERENCES consultas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Vendedores más activos en la categoría
CREATE TABLE IF NOT EXISTS vendedores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  consulta_id INT NOT NULL,
  vendedor_id BIGINT NOT NULL,
  nickname VARCHAR(100) NOT NULL,
  total_items INT NOT NULL DEFAULT 0,
  FOREIGN KEY (consulta_id) REFERENCES consultas(id) ON DELETE CASCADE
) ENGINE=InnoDB;
