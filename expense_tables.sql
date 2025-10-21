-- Expense Management System Tables for POS Bike
-- Add these tables to your existing pos_bike database

-- Table for expense categories
CREATE TABLE `expense_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default expense categories
INSERT INTO `expense_categories` (`name`, `description`) VALUES
('ຄ່າໄຟຟ້າ', 'ຄ່າໄຟຟ້າປະຈຳເດືອນ'),
('ຄ່ານ້ຳ', 'ຄ່ານ້ຳປະຈຳເດືອນ'),
('ຄ່າເຊົ່າຮ້ານ', 'ຄ່າເຊົ່າຮ້ານຄ້າ'),
('ຄ່າເດີນທາງ', 'ຄ່າເດີນທາງສຳລັບການຈັດສົ່ງ'),
('ຄ່າຈ້າງພະນັກງານ', 'ເງິນເດືອນພະນັກງານ'),
('ຄ່າຊື້ສິນຄ້າ', 'ຄ່າຊື້ສິນຄ້າຈາກຜູ້ສະໜອງ'),
('ຄ່າບຳລຸງຮັກສາ', 'ຄ່າບຳລຸງຮັກສາອຸປະກອນ'),
('ຄ່າປະກັນໄພ', 'ຄ່າປະກັນໄພຮ້ານຄ້າ'),
('ຄ່າອາກອນ', 'ຄ່າອາກອນຕ່າງໆ'),
('ຄ່າການໂຄສະນາ', 'ຄ່າການໂຄສະນາແລະການຕະຫຼາດ'),
('ຄ່າອື່ນໆ', 'ຄ່າໃຊ້ຈ່າຍອື່ນໆ');

-- Table for expenses
CREATE TABLE `expenses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category` int(11) NOT NULL,
  `description` varchar(255) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `expense_date` date NOT NULL,
  `payment_method` enum('cash','bank_transfer','credit_card','other') NOT NULL DEFAULT 'cash',
  `receipt_number` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `category` (`category`),
  KEY `expense_date` (`expense_date`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`category`) REFERENCES `expense_categories` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `expenses_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add expense management to navigation menu (if you have a menu table)
-- This is optional and depends on your existing navigation structure

-- Sample expense data for testing
INSERT INTO `expenses` (`category`, `description`, `amount`, `expense_date`, `payment_method`, `receipt_number`, `notes`, `created_by`) VALUES
(1, 'ຄ່າໄຟຟ້າມັງກອນ 2025', 150000.00, '2025-01-15', 'bank_transfer', 'ELEC001', 'ຄ່າໄຟຟ້າຮ້ານຄ້າ', 1),
(2, 'ຄ່ານ້ຳມັງກອນ 2025', 25000.00, '2025-01-20', 'cash', 'WATER001', 'ຄ່ານ້ຳປະຈຳເດືອນ', 1),
(3, 'ຄ່າເຊົ່າຮ້ານມັງກອນ', 800000.00, '2025-01-01', 'bank_transfer', 'RENT001', 'ຄ່າເຊົ່າຮ້ານຄ້າ', 1),
(4, 'ຄ່າເດີນທາງຈັດສົ່ງ', 50000.00, '2025-01-10', 'cash', 'TRANS001', 'ຄ່າເດີນທາງສຳລັບການຈັດສົ່ງສິນຄ້າ', 1),
(5, 'ເງິນເດືອນພະນັກງານມັງກອນ', 1200000.00, '2025-01-31', 'bank_transfer', 'SALARY001', 'ເງິນເດືອນພະນັກງານ 2 ຄົນ', 1),
(6, 'ຊື້ສິນຄ້າຈາກຜູ້ສະໜອງ', 2500000.00, '2025-01-05', 'bank_transfer', 'PURCHASE001', 'ຊື້ລົດຈັກໄຟຟ້າ 5 ຄັນ', 1),
(7, 'ບຳລຸງຮັກສາຄອມພິວເຕີ', 150000.00, '2025-01-12', 'cash', 'MAINT001', 'ບຳລຸງຮັກສາຄອມພິວເຕີຮ້ານຄ້າ', 1),
(8, 'ຄ່າປະກັນໄພຮ້ານຄ້າ', 300000.00, '2025-01-01', 'bank_transfer', 'INSURANCE001', 'ຄ່າປະກັນໄພຮ້ານຄ້າປີ 2025', 1),
(9, 'ຄ່າອາກອນການຄ້າ', 180000.00, '2025-01-25', 'bank_transfer', 'TAX001', 'ຄ່າອາກອນການຄ້າປະຈຳເດືອນ', 1),
(10, 'ຄ່າການໂຄສະນາ Facebook', 200000.00, '2025-01-08', 'credit_card', 'AD001', 'ຄ່າການໂຄສະນາ Facebook Ads', 1); 