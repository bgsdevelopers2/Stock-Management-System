-- Stock Management System - Cloudflare D1 (SQLite) Schema
-- Compatible with Cloudflare D1 (no explicit BEGIN TRANSACTION / COMMIT)

CREATE TABLE IF NOT EXISTS supplier_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  address TEXT NOT NULL,
  cperson TEXT NOT NULL,
  contact TEXT NOT NULL,
  status INTEGER NOT NULL DEFAULT 1 CHECK (status IN (0, 1)),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS item_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  description TEXT NOT NULL,
  supplier_id INTEGER NOT NULL,
  cost REAL NOT NULL DEFAULT 0 CHECK (cost >= 0),
  status INTEGER NOT NULL DEFAULT 1 CHECK (status IN (0, 1)),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (supplier_id) REFERENCES supplier_list(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS purchase_order_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  po_code TEXT NOT NULL UNIQUE,
  supplier_id INTEGER NOT NULL,
  amount REAL NOT NULL DEFAULT 0 CHECK (amount >= 0),
  discount_perc REAL NOT NULL DEFAULT 0 CHECK (discount_perc >= 0 AND discount_perc <= 100),
  discount REAL NOT NULL DEFAULT 0 CHECK (discount >= 0),
  tax_perc REAL NOT NULL DEFAULT 0 CHECK (tax_perc >= 0 AND tax_perc <= 100),
  tax REAL NOT NULL DEFAULT 0 CHECK (tax >= 0),
  remarks TEXT NOT NULL DEFAULT '',
  status INTEGER NOT NULL DEFAULT 0 CHECK (status IN (0, 1, 2)),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (supplier_id) REFERENCES supplier_list(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS po_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  po_id INTEGER NOT NULL,
  item_id INTEGER NOT NULL,
  quantity REAL NOT NULL CHECK (quantity > 0),
  price REAL NOT NULL DEFAULT 0 CHECK (price >= 0),
  unit TEXT NOT NULL,
  total REAL NOT NULL DEFAULT 0 CHECK (total >= 0),
  FOREIGN KEY (po_id) REFERENCES purchase_order_list(id) ON DELETE CASCADE,
  FOREIGN KEY (item_id) REFERENCES item_list(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS receiving_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  form_id INTEGER NOT NULL,
  from_order INTEGER NOT NULL DEFAULT 1 CHECK (from_order IN (1, 2)),
  amount REAL NOT NULL DEFAULT 0 CHECK (amount >= 0),
  discount_perc REAL NOT NULL DEFAULT 0 CHECK (discount_perc >= 0 AND discount_perc <= 100),
  discount REAL NOT NULL DEFAULT 0 CHECK (discount >= 0),
  tax_perc REAL NOT NULL DEFAULT 0 CHECK (tax_perc >= 0 AND tax_perc <= 100),
  tax REAL NOT NULL DEFAULT 0 CHECK (tax >= 0),
  stock_ids TEXT DEFAULT '',
  remarks TEXT DEFAULT '',
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS back_order_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  receiving_id INTEGER NOT NULL,
  po_id INTEGER NOT NULL,
  bo_code TEXT NOT NULL UNIQUE,
  supplier_id INTEGER NOT NULL,
  amount REAL NOT NULL DEFAULT 0 CHECK (amount >= 0),
  discount_perc REAL NOT NULL DEFAULT 0 CHECK (discount_perc >= 0 AND discount_perc <= 100),
  discount REAL NOT NULL DEFAULT 0 CHECK (discount >= 0),
  tax_perc REAL NOT NULL DEFAULT 0 CHECK (tax_perc >= 0 AND tax_perc <= 100),
  tax REAL NOT NULL DEFAULT 0 CHECK (tax >= 0),
  remarks TEXT DEFAULT '',
  status INTEGER NOT NULL DEFAULT 0 CHECK (status IN (0, 1, 2)),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (supplier_id) REFERENCES supplier_list(id) ON DELETE CASCADE,
  FOREIGN KEY (po_id) REFERENCES purchase_order_list(id) ON DELETE CASCADE,
  FOREIGN KEY (receiving_id) REFERENCES receiving_list(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS bo_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  bo_id INTEGER NOT NULL,
  item_id INTEGER NOT NULL,
  quantity REAL NOT NULL CHECK (quantity > 0),
  price REAL NOT NULL DEFAULT 0 CHECK (price >= 0),
  unit TEXT NOT NULL,
  total REAL NOT NULL DEFAULT 0 CHECK (total >= 0),
  FOREIGN KEY (item_id) REFERENCES item_list(id) ON DELETE CASCADE,
  FOREIGN KEY (bo_id) REFERENCES back_order_list(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS return_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  return_code TEXT NOT NULL UNIQUE,
  supplier_id INTEGER NOT NULL,
  amount REAL NOT NULL DEFAULT 0 CHECK (amount >= 0),
  remarks TEXT DEFAULT '',
  stock_ids TEXT NOT NULL DEFAULT '',
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (supplier_id) REFERENCES supplier_list(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS sales_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  sales_code TEXT NOT NULL UNIQUE,
  client TEXT DEFAULT 'Guest',
  amount REAL NOT NULL DEFAULT 0 CHECK (amount >= 0),
  remarks TEXT DEFAULT '',
  stock_ids TEXT NOT NULL DEFAULT '',
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE IF NOT EXISTS stock_list (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  item_id INTEGER NOT NULL,
  quantity REAL NOT NULL CHECK (quantity > 0),
  unit TEXT DEFAULT '',
  price REAL NOT NULL DEFAULT 0 CHECK (price >= 0),
  total REAL NOT NULL DEFAULT 0 CHECK (total >= 0),
  type INTEGER NOT NULL DEFAULT 1 CHECK (type IN (1, 2)),
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (item_id) REFERENCES item_list(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS system_info (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  meta_field TEXT NOT NULL UNIQUE,
  meta_value TEXT NOT NULL DEFAULT ''
);

CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  firstname TEXT NOT NULL,
  middlename TEXT DEFAULT NULL,
  lastname TEXT NOT NULL,
  username TEXT NOT NULL UNIQUE,
  password TEXT NOT NULL,
  avatar TEXT DEFAULT NULL,
  last_login TEXT DEFAULT NULL,
  type INTEGER NOT NULL DEFAULT 2 CHECK (type IN (1, 2)),
  date_added TEXT NOT NULL DEFAULT (datetime('now')),
  date_updated TEXT DEFAULT NULL
);

CREATE TABLE IF NOT EXISTS user_meta (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL,
  meta_field TEXT NOT NULL,
  meta_value TEXT NOT NULL DEFAULT '',
  date_created TEXT NOT NULL DEFAULT (datetime('now')),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Indexes
CREATE INDEX IF NOT EXISTS idx_item_supplier ON item_list (supplier_id);
CREATE INDEX IF NOT EXISTS idx_po_supplier ON purchase_order_list (supplier_id);
CREATE INDEX IF NOT EXISTS idx_po_status ON purchase_order_list (status);
CREATE INDEX IF NOT EXISTS idx_po_items_po ON po_items (po_id);
CREATE INDEX IF NOT EXISTS idx_po_items_item ON po_items (item_id);
CREATE INDEX IF NOT EXISTS idx_receiving_form ON receiving_list (from_order, form_id);
CREATE INDEX IF NOT EXISTS idx_bo_supplier ON back_order_list (supplier_id);
CREATE INDEX IF NOT EXISTS idx_bo_po ON back_order_list (po_id);
CREATE INDEX IF NOT EXISTS idx_bo_receiving ON back_order_list (receiving_id);
CREATE INDEX IF NOT EXISTS idx_bo_items_bo ON bo_items (bo_id);
CREATE INDEX IF NOT EXISTS idx_bo_items_item ON bo_items (item_id);
CREATE INDEX IF NOT EXISTS idx_return_supplier ON return_list (supplier_id);
CREATE INDEX IF NOT EXISTS idx_stock_item_type ON stock_list (item_id, type);
CREATE INDEX IF NOT EXISTS idx_user_meta_user ON user_meta (user_id);

-- Seed Data (Current / Future Dates in 2026-2027)
INSERT OR IGNORE INTO system_info (id, meta_field, meta_value) VALUES
  (1, 'name', 'Stock Management System'),
  (2, 'short_name', 'SMS'),
  (3, 'logo', 'uploads/logo-1635816671.png'),
  (4, 'user_avatar', 'uploads/avatar-1.png'),
  (5, 'cover', 'uploads/cover-1635816671.png');

INSERT OR IGNORE INTO users (id, firstname, middlename, lastname, username, password, avatar, last_login, type, date_added, date_updated) VALUES
  (1, 'Administrator', NULL, 'Admin', 'admin', '$2y$10$br0Pe1eytwMWiFUNDkjnm.Ct4Tf1z/lTT5a8Vt.bWELbCw9hwQqlm', 'uploads/avatar-1.png', NULL, 1, '2026-12-01 09:00:00', '2026-12-30 09:00:00'),
  (2, 'Claire', NULL, 'Blake', 'cblake', '$2y$10$yq9RphoAZDBosMfuXQLIB.qUb0jpDdNbbfngkvyek5Wnwe3bHxC6m', 'uploads/avatar-11.png', NULL, 1, '2026-12-05 10:15:00', '2026-12-30 09:00:00'),
  (3, 'John', NULL, 'Smith', 'jsmith', '$2y$10$li9T6.6dGTArKAoocDwE9e/nXLTxA0S7hHvCpe.SDMkjgq7dlQukC', 'uploads/avatar-10.png', NULL, 2, '2026-12-10 11:30:00', '2026-12-30 09:00:00');

INSERT OR IGNORE INTO supplier_list (id, name, address, cperson, contact, status, date_created, date_updated) VALUES
  (1, 'Apex Industrial Supply Co.', '420 Commerce Way, Suite 200', 'Elena Vance', '+1-555-0142', 1, '2026-12-12 09:30:00', '2026-12-12 09:30:00'),
  (2, 'Northstar Packaging Ltd.', '88 Harbor Blvd, Warehouse 4', 'Marcus Reed', '+1-555-0198', 1, '2026-12-14 10:15:00', '2026-12-14 10:15:00');

INSERT OR IGNORE INTO item_list (id, name, description, supplier_id, cost, status, date_created, date_updated) VALUES
  (1, 'Thermal Shipping Labels (4x6)', 'Roll of 500 direct thermal barcode labels', 1, 150.00, 1, '2026-12-15 10:00:00', '2026-12-15 10:00:00'),
  (2, 'Heavy-Duty Corrugated Boxes', 'Double-wall 18x14x12 shipping cartons', 2, 200.00, 1, '2026-12-15 10:10:00', '2026-12-15 10:10:00'),
  (3, 'Industrial Stretch Wrap', '18-inch x 1500ft clear pallet wrap', 1, 185.00, 1, '2026-12-15 10:20:00', '2026-12-15 10:20:00'),
  (4, 'Bubble Cushioning Roll', 'Perforated protective wrap 24-inch x 100ft', 2, 205.00, 1, '2026-12-15 10:30:00', '2026-12-15 10:30:00');

INSERT OR IGNORE INTO purchase_order_list (id, po_code, supplier_id, amount, discount_perc, discount, tax_perc, tax, remarks, status, date_created, date_updated) VALUES
  (1, 'PO-0001', 1, 81480.00, 3, 2250.00, 12, 8730.00, 'Initial Q4 warehouse label restock', 2, '2026-12-18 11:20:00', '2026-12-22 14:10:00'),
  (2, 'PO-0002', 2, 107464.00, 5, 5050.00, 12, 11514.00, 'Packaging supplies replenishment', 2, '2026-12-20 11:50:00', '2026-12-26 16:00:00'),
  (3, 'PO-0003', 1, 18500.00, 0, 0.00, 0, 0.00, 'Scheduled January 2027 pallet wrap order', 0, '2026-12-30 10:00:00', '2026-12-30 10:00:00');

INSERT OR IGNORE INTO po_items (id, po_id, item_id, quantity, price, unit, total) VALUES
  (1, 1, 1, 500, 150.00, 'pcs', 75000.00),
  (2, 2, 2, 300, 200.00, 'Boxes', 60000.00),
  (3, 2, 4, 200, 205.00, 'pcs', 41000.00),
  (4, 3, 3, 100, 185.00, 'rolls', 18500.00);

INSERT OR IGNORE INTO receiving_list (id, form_id, from_order, amount, discount_perc, discount, tax_perc, tax, stock_ids, remarks, date_created, date_updated) VALUES
  (1, 1, 1, 40740.00, 3, 1125.00, 12, 4365.00, '1', 'Partial batch 1 received', '2026-12-19 11:20:00', '2026-12-19 11:20:00'),
  (2, 1, 2, 20370.00, 3, 562.50, 12, 2182.50, '2', 'Back order batch 1 received', '2026-12-21 11:20:00', '2026-12-21 11:20:00'),
  (3, 2, 2, 20370.00, 3, 562.50, 12, 2182.50, '3', 'Remaining back order completed', '2026-12-22 14:10:00', '2026-12-22 14:10:00'),
  (4, 2, 1, 64638.00, 5, 3037.50, 12, 6925.50, '4,5', 'Initial carton & cushion delivery', '2026-12-23 11:51:00', '2026-12-23 11:51:00'),
  (5, 3, 2, 32186.00, 5, 1512.50, 12, 3448.50, '6,7', 'Partial BO delivery', '2026-12-25 11:52:00', '2026-12-25 11:52:00'),
  (6, 4, 2, 10640.00, 5, 500.00, 12, 1140.00, '8', 'Final BO delivery complete', '2026-12-26 16:00:00', '2026-12-26 16:00:00');

INSERT OR IGNORE INTO back_order_list (id, receiving_id, po_id, bo_code, supplier_id, amount, discount_perc, discount, tax_perc, tax, remarks, status, date_created, date_updated) VALUES
  (1, 1, 1, 'BO-0001', 1, 40740.00, 3, 1125.00, 12, 4365.00, '', 1, '2026-12-19 11:20:00', '2026-12-21 11:20:00'),
  (2, 2, 1, 'BO-0002', 1, 20370.00, 3, 562.50, 12, 2182.50, '', 2, '2026-12-21 11:20:00', '2026-12-22 14:10:00'),
  (3, 4, 2, 'BO-0003', 2, 42826.00, 5, 2012.50, 12, 4588.50, '', 1, '2026-12-23 11:51:00', '2026-12-25 11:52:00'),
  (4, 5, 2, 'BO-0004', 2, 10640.00, 5, 500.00, 12, 1140.00, '', 2, '2026-12-25 11:52:00', '2026-12-26 16:00:00');

INSERT OR IGNORE INTO bo_items (id, bo_id, item_id, quantity, price, unit, total) VALUES
  (1, 1, 1, 250, 150.00, 'pcs', 37500.00),
  (2, 2, 1, 125, 150.00, 'pcs', 18750.00),
  (3, 3, 2, 150, 200.00, 'Boxes', 30000.00),
  (4, 3, 4, 50, 205.00, 'pcs', 10250.00),
  (5, 4, 2, 50, 200.00, 'Boxes', 10000.00);

INSERT OR IGNORE INTO stock_list (id, item_id, quantity, unit, price, total, type, date_created) VALUES
  (1, 1, 250, 'pcs', 150.00, 37500.00, 1, '2026-12-19 11:20:00'),
  (2, 1, 125, 'pcs', 150.00, 18750.00, 1, '2026-12-21 11:20:00'),
  (3, 1, 125, 'pcs', 150.00, 18750.00, 1, '2026-12-22 14:10:00'),
  (4, 2, 150, 'Boxes', 200.00, 30000.00, 1, '2026-12-23 11:51:00'),
  (5, 4, 150, 'pcs', 205.00, 30750.00, 1, '2026-12-23 11:51:00'),
  (6, 2, 100, 'Boxes', 200.00, 20000.00, 1, '2026-12-25 11:52:00'),
  (7, 4, 50, 'pcs', 205.00, 10250.00, 1, '2026-12-25 11:52:00'),
  (8, 2, 50, 'Boxes', 200.00, 10000.00, 1, '2026-12-26 16:00:00'),
  (9, 2, 10, 'pcs', 200.00, 2000.00, 2, '2026-12-27 13:45:00'),
  (10, 4, 5, 'boxes', 205.00, 1025.00, 2, '2026-12-27 13:45:00'),
  (11, 1, 10, 'pcs', 150.00, 1500.00, 2, '2026-12-28 14:08:00'),
  (12, 2, 5, 'pcs', 200.00, 1000.00, 2, '2026-12-28 14:08:00'),
  (13, 4, 25, 'boxes', 205.00, 5125.00, 2, '2026-12-28 14:08:00');

INSERT OR IGNORE INTO return_list (id, return_code, supplier_id, amount, remarks, stock_ids, date_created, date_updated) VALUES
  (1, 'R-0001', 2, 3025.00, 'Damaged outer carton batch returned', '9,10', '2026-12-27 13:45:00', '2026-12-27 13:45:00');

INSERT OR IGNORE INTO sales_list (id, sales_code, client, amount, remarks, stock_ids, date_created, date_updated) VALUES
  (1, 'SALE-0001', 'Apex Fulfillment Hub', 7625.00, 'Fulfillment dispatch order', '11,12,13', '2026-12-28 14:08:00', '2026-12-28 14:08:00');
