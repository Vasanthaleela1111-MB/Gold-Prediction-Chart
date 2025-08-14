-- Food Chatbot Database Schema

-- Create database
CREATE DATABASE IF NOT EXISTS food_chatbot CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE food_chatbot;

-- Knowledge base table
CREATE TABLE IF NOT EXISTS knowledge_base (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(255) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  tags VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_title (title),
  INDEX idx_tags (tags),
  FULLTEXT(title, body, tags)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Businesses table
CREATE TABLE IF NOT EXISTS businesses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  category VARCHAR(100),
  cuisine VARCHAR(100),
  city VARCHAR(100),
  address VARCHAR(255),
  rating DECIMAL(2,1),
  open_days VARCHAR(100),
  delivery TINYINT(1) DEFAULT 0,
  description TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_name (name),
  INDEX idx_category (category),
  INDEX idx_cuisine (cuisine),
  INDEX idx_city (city),
  INDEX idx_rating (rating),
  INDEX idx_delivery (delivery),
  FULLTEXT(name, description, cuisine, category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Optional: Chat logs table for analytics
CREATE TABLE IF NOT EXISTS chat_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_message TEXT NOT NULL,
  bot_response TEXT,
  intent VARCHAR(50),
  context_count INT DEFAULT 0,
  response_time_ms INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_intent (intent),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert some sample data
INSERT INTO knowledge_base (title, body, tags) VALUES
('What is Pizza?', 'Pizza is a dish of Italian origin consisting of a usually round, flat base of leavened wheat-based dough topped with tomatoes, cheese, and often various other ingredients, which is then baked at a high temperature, traditionally in a wood-fired oven.', 'pizza, italian, food, history'),
('Indian Spices Benefits', 'Indian cuisine uses various spices with health benefits. Turmeric has anti-inflammatory properties, cumin aids digestion, coriander helps lower cholesterol, and cardamom aids digestion.', 'spices, indian, health, benefits'),
('Coffee Brewing Methods', 'Different brewing methods extract different flavors: espresso uses high pressure, French press uses immersion, pour-over allows precise control, and cold brew uses time instead of heat.', 'coffee, brewing, methods');

INSERT INTO businesses (name, category, cuisine, city, address, rating, open_days, delivery, description) VALUES
('Pizza Palace', 'Restaurant', 'Italian', 'Coimbatore', '123 RS Puram, Coimbatore', 4.5, 'Mon-Sun', 1, 'Best authentic Italian pizza in Coimbatore with wood-fired oven.'),
('Spice Garden', 'Restaurant', 'Indian', 'Coimbatore', '456 Gandhipuram, Coimbatore', 4.2, 'Mon-Sun', 1, 'Traditional South Indian cuisine with authentic spices and flavors.'),
('Green Leaf Cafe', 'Cafe', 'Continental', 'Coimbatore', '321 Peelamedu, Coimbatore', 4.3, 'Mon-Sat', 0, 'Cozy cafe with organic coffee and healthy options.');