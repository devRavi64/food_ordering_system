CREATE DATABASE IF NOT EXISTS food_ordering_system;
USE food_ordering_system;

-- 1. admin table (as requested: id, username, password, email)
CREATE TABLE IF NOT EXISTS `admin` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. users table (as requested: id, username, email, password, phone, created_at)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. menu table (as requested: id, item_name, price, category, image_url, description)
CREATE TABLE IF NOT EXISTS `menu` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `item_name` VARCHAR(255) NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `image_url` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. orders table (as requested: id, user_id, total_price, status ['Pending', 'Processing', 'Completed', 'Cancelled'], created_at)
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `total_price` DECIMAL(10,2) NOT NULL,
  `status` ENUM('Pending', 'Processing', 'Completed', 'Cancelled') DEFAULT 'Pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. order_items table (as requested: id, order_id, menu_id, quantity, price)
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `menu_id` INT NOT NULL,
  `quantity` INT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`menu_id`) REFERENCES `menu`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin account (Username: admin, Password: admin123)
INSERT INTO `admin` (`username`, `password`, `email`) 
VALUES ('admin', '$2y$10$kLcayJA69GmDJZgwGSksjupifflWym3Xj/N5QdEFpc4qY7wOO67j2', 'admin@cravebites.com')
ON DUPLICATE KEY UPDATE `username`=`username`;

-- Insert default user account for testing (Username: customer, Password: customer123)
INSERT INTO `users` (`username`, `email`, `password`, `phone`)
VALUES ('customer', 'customer@cravebites.com', '$2y$10$ozBoqdTC5FxKTEGOYiTSPuMYqi2ZQwCs3rWoqnHqTVO0haRdbdBpq', '123-456-7890')
ON DUPLICATE KEY UPDATE `username`=`username`;

-- Seed menu table with food items
INSERT INTO `menu` (`item_name`, `price`, `category`, `image_url`, `description`) VALUES
('Fluffy Blueberry Pancakes', 8.99, 'Breakfast', 'https://images.unsplash.com/photo-1528207776546-365bb710ee93?auto=format&fit=crop&w=600&q=80', 'Fluffy golden pancakes stuffed with fresh blueberries, served with butter and pure maple syrup.'),
('Classic Eggs Benedict', 11.50, 'Breakfast', 'https://images.unsplash.com/photo-1608039829572-78524f79c4c7?auto=format&fit=crop&w=600&q=80', 'Poached eggs, toasted English muffin, Canadian bacon, and rich hollandaise sauce.'),
('Avocado Sourdough Toast', 9.99, 'Breakfast', 'https://images.unsplash.com/photo-1541532713592-79a0317b6b77?auto=format&fit=crop&w=600&q=80', 'Smashed avocado, cherry tomatoes, feta cheese, and a drizzle of balsamic glaze on sourdough.'),
('Premium Double Cheeseburger', 12.99, 'Lunch', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=600&q=80', 'Two flame-grilled beef patties, melted cheddar, crisp lettuce, tomato, onions, and house sauce.'),
('Gourmet Wood-Fired Pizza', 14.50, 'Lunch', 'https://images.unsplash.com/photo-1513104890138-7c749659a591?auto=format&fit=crop&w=600&q=80', 'Authentic thin-crust pizza topped with spicy pepperoni, fresh mozzarella, and aromatic basil.'),
('Grilled Salmon Caesar Salad', 15.99, 'Lunch', 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=600&q=80', 'Crisp romaine lettuce tossed in Caesar dressing, topped with grilled salmon and parmesan.'),
('Decadent Chocolate Lava Cake', 7.50, 'Desserts', 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=600&q=80', 'Warm chocolate cake with a molten liquid chocolate center, served with vanilla ice cream.'),
('New York Style Cheesecake', 6.99, 'Desserts', 'https://images.unsplash.com/photo-1533134242443-d4fd215305ad?auto=format&fit=crop&w=600&q=80', 'Rich and creamy cheesecake on a buttery graham cracker crust, topped with strawberry compote.'),
('Classic Tiramisu', 7.99, 'Desserts', 'https://images.unsplash.com/photo-1571877227200-a0d98ea607e9?auto=format&fit=crop&w=600&q=80', 'Espresso-soaked ladyfingers layered with cocoa powder and whipped mascarpone cream.');
