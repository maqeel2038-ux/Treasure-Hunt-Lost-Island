-- ==========================================================
-- TREASURE HUNT: THE LOST ISLAND
-- Database schema for player accounts, progress, attempts and hints.
-- Import this file using phpMyAdmin or the MySQL command line.
-- ==========================================================

CREATE DATABASE IF NOT EXISTS treasure_hunt CHARACTER SET utf8mb4;
USE treasure_hunt;
CREATE TABLE users(
 id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(24) NOT NULL UNIQUE, email VARCHAR(120) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL, totp_secret VARCHAR(32) NULL, totp_enabled TINYINT(1) NOT NULL DEFAULT 0,
 score INT NOT NULL DEFAULT 0, coins INT NOT NULL DEFAULT 0, energy INT NOT NULL DEFAULT 100, energy_ts INT NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE solved(
 user_id INT NOT NULL, challenge_id VARCHAR(12) NOT NULL, points INT NOT NULL, coins INT NOT NULL,
 solved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(user_id,challenge_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
CREATE TABLE attempts(
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, challenge_id VARCHAR(12) NOT NULL, correct TINYINT(1) NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX(user_id), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
CREATE TABLE hints(
 user_id INT NOT NULL, challenge_id VARCHAR(12) NOT NULL, unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(user_id,challenge_id), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE);
