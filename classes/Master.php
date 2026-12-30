<?php
declare(strict_types=1);

require_once '../config.php';

class Master extends DBConnection
{
    private SystemSettings $settings;

    public function __construct()
    {
        global $_settings;
        $this->settings = $_settings;
        parent::__construct();
    }

    /**
     * Parse comma-separated positive integer IDs safely.
     *
     * @return array<int, int>
     */
    private function parseIdList(?string $csv): array
    {
        if ($csv === null || trim($csv) === '') {
            return [];
        }
        $ids = [];
        foreach (explode(',', $csv) as $part) {
            $val = (int)trim($part);
            if ($val > 0) {
                $ids[] = $val;
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * Delete stock_list rows matching the given ID list safely.
     *
     * @param array<int, int> $ids
     */
    private function deleteStockByIds(array $ids): void
    {
        if (empty($ids)) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $this->conn->query("DELETE FROM stock_list WHERE id IN ({$placeholders})", $ids);
    }

    /**
     * Generate next sequential code like PO-0001, BO-0001, R-0001, SALE-0001.
     */
    private function nextCode(string $table, string $column, string $prefix): string
    {
        $rows = $this->conn->fetchAll("SELECT {$column} AS code FROM {$table}");
        $existing = [];
        foreach ($rows as $r) {
            $existing[(string)$r['code']] = true;
        }
        $num = 1;
        while (true) {
            $candidate = $prefix . '-' . sprintf('%04d', $num);
            if (!isset($existing[$candidate])) {
                return $candidate;
            }
            $num++;
        }
    }

    public function save_supplier(): string
    {
        require_admin(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        $name = trim((string)($_POST['name'] ?? ''));
        $address = trim((string)($_POST['address'] ?? ''));
        $cperson = trim((string)($_POST['cperson'] ?? ''));
        $contact = trim((string)($_POST['contact'] ?? ''));
        $status = isset($_POST['status']) && (int)$_POST['status'] === 0 ? 0 : 1;

        if ($name === '' || $address === '' || $cperson === '' || $contact === '') {
            return json_encode(['status' => 'failed', 'msg' => 'All supplier fields are required.']);
        }

        if ($id > 0) {
            $dup = $this->conn->fetchOne('SELECT id FROM supplier_list WHERE name = ? AND id != ? LIMIT 1', [$name, $id]);
        } else {
            $dup = $this->conn->fetchOne('SELECT id FROM supplier_list WHERE name = ? LIMIT 1', [$name]);
        }
        if ($dup !== null) {
            return json_encode(['status' => 'failed', 'msg' => 'Supplier Name already exists.']);
        }

        if ($id === 0) {
            $ok = $this->conn->query(
                "INSERT INTO supplier_list (name, address, cperson, contact, status, date_created, date_updated) VALUES (?, ?, ?, ?, ?, datetime('now'), datetime('now'))",
                [$name, $address, $cperson, $contact, $status]
            );
            $msg = 'New Supplier successfully saved.';
        } else {
            $ok = $this->conn->query(
                "UPDATE supplier_list SET name = ?, address = ?, cperson = ?, contact = ?, status = ?, date_updated = datetime('now') WHERE id = ?",
                [$name, $address, $cperson, $contact, $status, $id]
            );
            $msg = 'Supplier successfully updated.';
        }

        if ($ok) {
            $this->settings->set_flashdata('success', $msg);
            return json_encode(['status' => 'success']);
        }

        return json_encode(['status' => 'failed', 'msg' => 'Database error while saving supplier.']);
    }

    public function delete_supplier(): string
    {
        require_admin(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid supplier ID.']);
        }

        $ok = $this->conn->query('DELETE FROM supplier_list WHERE id = ?', [$id]);
        if ($ok) {
            $this->settings->set_flashdata('success', 'Supplier successfully deleted.');
            return json_encode(['status' => 'success']);
        }
        return json_encode(['status' => 'failed', 'error' => $this->conn->error]);
    }

    public function save_item(): string
    {
        require_admin(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        $name = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $supplierId = (int)($_POST['supplier_id'] ?? 0);
        $cost = isset($_POST['cost']) && is_numeric($_POST['cost']) ? (float)$_POST['cost'] : -1.0;
        $status = isset($_POST['status']) && (int)$_POST['status'] === 0 ? 0 : 1;

        if ($name === '' || $supplierId <= 0 || $cost < 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Name, valid Supplier, and non-negative Cost are required.']);
        }

        if ($id > 0) {
            $dup = $this->conn->fetchOne(
                'SELECT id FROM item_list WHERE name = ? AND supplier_id = ? AND id != ? LIMIT 1',
                [$name, $supplierId, $id]
            );
        } else {
            $dup = $this->conn->fetchOne(
                'SELECT id FROM item_list WHERE name = ? AND supplier_id = ? LIMIT 1',
                [$name, $supplierId]
            );
        }
        if ($dup !== null) {
            return json_encode(['status' => 'failed', 'msg' => 'Item already exists under selected supplier.']);
        }

        if ($id === 0) {
            $ok = $this->conn->query(
                "INSERT INTO item_list (name, description, supplier_id, cost, status, date_created, date_updated) VALUES (?, ?, ?, ?, ?, datetime('now'), datetime('now'))",
                [$name, $description, $supplierId, $cost, $status]
            );
            $msg = 'New Item successfully saved.';
        } else {
            $ok = $this->conn->query(
                "UPDATE item_list SET name = ?, description = ?, supplier_id = ?, cost = ?, status = ?, date_updated = datetime('now') WHERE id = ?",
                [$name, $description, $supplierId, $cost, $status, $id]
            );
            $msg = 'Item successfully updated.';
        }

        if ($ok) {
            $this->settings->set_flashdata('success', $msg);
            return json_encode(['status' => 'success']);
        }

        return json_encode(['status' => 'failed', 'msg' => 'Database error while saving item.']);
    }

    public function delete_item(): string
    {
        require_admin(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid item ID.']);
        }

        $ok = $this->conn->query('DELETE FROM item_list WHERE id = ?', [$id]);
        if ($ok) {
            $this->settings->set_flashdata('success', 'Item successfully deleted.');
            return json_encode(['status' => 'success']);
        }
        return json_encode(['status' => 'failed', 'error' => $this->conn->error]);
    }

    public function save_po(): string
    {
        require_login(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        $supplierId = (int)($_POST['supplier_id'] ?? 0);
        $discountPerc = max(0.0, min(100.0, (float)($_POST['discount_perc'] ?? 0)));
        $taxPerc = max(0.0, min(100.0, (float)($_POST['tax_perc'] ?? 0)));
        $remarks = trim((string)($_POST['remarks'] ?? ''));

        $itemIds = $_POST['item_id'] ?? [];
        $qtys = $_POST['qty'] ?? [];
        $prices = $_POST['price'] ?? [];
        $units = $_POST['unit'] ?? [];

        if ($supplierId <= 0 || !is_array($itemIds) || count($itemIds) === 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Please select a supplier and add at least one item.']);
        }

        $subTotal = 0.0;
        $lineItems = [];
        foreach ($itemIds as $k => $rawItemId) {
            $itemId = (int)$rawItemId;
            $qty = (float)($qtys[$k] ?? 0);
            $price = (float)($prices[$k] ?? 0);
            $unit = trim((string)($units[$k] ?? 'pcs'));
            if ($itemId <= 0 || $qty <= 0 || $price < 0) {
                return json_encode(['status' => 'failed', 'msg' => 'All line items must have valid positive quantities.']);
            }
            $lineTotal = $qty * $price;
            $subTotal += $lineTotal;
            $lineItems[] = [$itemId, $qty, $price, $unit !== '' ? $unit : 'pcs', $lineTotal];
        }

        $discount = $subTotal * ($discountPerc / 100.0);
        $afterDiscount = $subTotal - $discount;
        $tax = $afterDiscount * ($taxPerc / 100.0);
        $amount = $afterDiscount + $tax;

        if ($id === 0) {
            $poCode = $this->nextCode('purchase_order_list', 'po_code', 'PO');
            $ok = $this->conn->query(
                "INSERT INTO purchase_order_list (po_code, supplier_id, amount, discount_perc, discount, tax_perc, tax, remarks, status, date_created, date_updated) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, datetime('now'), datetime('now'))",
                [$poCode, $supplierId, $amount, $discountPerc, $discount, $taxPerc, $tax, $remarks]
            );
            if (!$ok) {
                return json_encode(['status' => 'failed', 'msg' => 'Failed to create Purchase Order.']);
            }
            $poId = $this->conn->insert_id;
        } else {
            $ok = $this->conn->query(
                "UPDATE purchase_order_list SET supplier_id = ?, amount = ?, discount_perc = ?, discount = ?, tax_perc = ?, tax = ?, remarks = ?, date_updated = datetime('now') WHERE id = ?",
                [$supplierId, $amount, $discountPerc, $discount, $taxPerc, $tax, $remarks, $id]
            );
            if (!$ok) {
                return json_encode(['status' => 'failed', 'msg' => 'Failed to update Purchase Order.']);
            }
            $poId = $id;
        }

        $stmts = [['sql' => 'DELETE FROM po_items WHERE po_id = ?', 'params' => [$poId]]];
        foreach ($lineItems as $li) {
            $stmts[] = [
                'sql' => 'INSERT INTO po_items (po_id, item_id, quantity, price, unit, total) VALUES (?, ?, ?, ?, ?, ?)',
                'params' => [$poId, $li[0], $li[1], $li[2], $li[3], $li[4]],
            ];
        }
        $batchOk = $this->conn->batch($stmts);
        if ($batchOk === false) {
            if ($id === 0) {
                $this->conn->query('DELETE FROM purchase_order_list WHERE id = ?', [$poId]);
            }
            return json_encode(['status' => 'failed', 'msg' => 'PO failed to save line items.']);
        }

        $msg = $id === 0
            ? 'New Purchase Order was successfully created.'
            : "Purchase Order's Details successfully updated.";
        $this->settings->set_flashdata('success', $msg);

        return json_encode(['status' => 'success', 'id' => $poId]);
    }

    public function delete_po(): string
    {
        require_login(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid PO ID.']);
        }

        $boRows = $this->conn->fetchAll('SELECT id, receiving_id FROM back_order_list WHERE po_id = ?', [$id]);
        $rIds = [];
        $boIds = [];
        foreach ($boRows as $b) {
            if ((int)$b['receiving_id'] > 0) {
                $rIds[] = (int)$b['receiving_id'];
            }
            if ((int)$b['id'] > 0) {
                $boIds[] = (int)$b['id'];
            }
        }

        // Collect all receiving records tied to this PO or its back orders
        $recRows = $this->conn->fetchAll('SELECT id, stock_ids FROM receiving_list WHERE form_id = ? AND from_order = 1', [$id]);
        if (!empty($rIds)) {
            $ph = implode(',', array_fill(0, count($rIds), '?'));
            $recRows = array_merge($recRows, $this->conn->fetchAll("SELECT id, stock_ids FROM receiving_list WHERE id IN ({$ph})", $rIds));
        }
        if (!empty($boIds)) {
            $ph = implode(',', array_fill(0, count($boIds), '?'));
            $recRows = array_merge($recRows, $this->conn->fetchAll("SELECT id, stock_ids FROM receiving_list WHERE form_id IN ({$ph}) AND from_order = 2", $boIds));
        }

        $allRecIds = [];
        $allStockIds = [];
        foreach ($recRows as $r) {
            $allRecIds[] = (int)$r['id'];
            $allStockIds = array_merge($allStockIds, $this->parseIdList($r['stock_ids'] ?? ''));
        }

        $ok = $this->conn->query('DELETE FROM purchase_order_list WHERE id = ?', [$id]);
        if ($ok) {
            $this->deleteStockByIds(array_values(array_unique($allStockIds)));
            $allRecIds = array_values(array_unique($allRecIds));
            if (!empty($allRecIds)) {
                $ph = implode(',', array_fill(0, count($allRecIds), '?'));
                $this->conn->query("DELETE FROM receiving_list WHERE id IN ({$ph})", $allRecIds);
            }
            $this->settings->set_flashdata('success', "Purchase Order's details successfully deleted.");
            return json_encode(['status' => 'success']);
        }

        return json_encode(['status' => 'failed', 'error' => $this->conn->error]);
    }

    public function save_receiving(): string
    {
        require_login(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        $fromOrder = isset($_POST['from_order']) && (int)$_POST['from_order'] === 2 ? 2 : 1;
        $formId = (int)($_POST['form_id'] ?? 0);
        $poId = (int)($_POST['po_id'] ?? 0);
        $supplierId = (int)($_POST['supplier_id'] ?? 0);
        $discountPerc = max(0.0, min(100.0, (float)($_POST['discount_perc'] ?? 0)));
        $taxPerc = max(0.0, min(100.0, (float)($_POST['tax_perc'] ?? 0)));
        $remarks = trim((string)($_POST['remarks'] ?? ''));

        $itemIds = $_POST['item_id'] ?? [];
        $qtys = $_POST['qty'] ?? [];
        $oqtys = $_POST['oqty'] ?? [];
        $prices = $_POST['price'] ?? [];
        $units = $_POST['unit'] ?? [];

        if ($formId <= 0 || $poId <= 0 || $supplierId <= 0 || !is_array($itemIds) || count($itemIds) === 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Invalid receiving payload.']);
        }

        $subTotal = 0.0;
        $receivedItems = [];
        $boItems = [];
        $boSubTotal = 0.0;

        foreach ($itemIds as $k => $rawItemId) {
            $itemId = (int)$rawItemId;
            $qty = (float)($qtys[$k] ?? 0);
            $oqty = (float)($oqtys[$k] ?? 0);
            $price = (float)($prices[$k] ?? 0);
            $unit = trim((string)($units[$k] ?? 'pcs'));
            if ($itemId <= 0 || $qty < 0 || $oqty <= 0 || $qty > $oqty) {
                return json_encode(['status' => 'failed', 'msg' => 'Invalid received quantity for item.']);
            }
            if ($qty > 0) {
                $lineTotal = $qty * $price;
                $subTotal += $lineTotal;
                $receivedItems[] = [$itemId, $qty, $price, $unit !== '' ? $unit : 'pcs', $lineTotal];
            }
            if ($qty < $oqty) {
                $remQty = $oqty - $qty;
                $remTotal = $remQty * $price;
                $boSubTotal += $remTotal;
                $boItems[] = [$itemId, $remQty, $price, $unit !== '' ? $unit : 'pcs', $remTotal];
            }
        }

        if (empty($receivedItems)) {
            return json_encode(['status' => 'failed', 'msg' => 'Please enter at least one item with quantity > 0.']);
        }

        $discount = $subTotal * ($discountPerc / 100.0);
        $afterDiscount = $subTotal - $discount;
        $tax = $afterDiscount * ($taxPerc / 100.0);
        $amount = $afterDiscount + $tax;

        $existingBo = null;
        if ($id > 0) {
            $prevRec = $this->conn->fetchOne('SELECT stock_ids FROM receiving_list WHERE id = ? LIMIT 1', [$id]);
            if ($prevRec !== null) {
                $this->deleteStockByIds($this->parseIdList($prevRec['stock_ids'] ?? ''));
            }
            $existingBo = $this->conn->fetchOne('SELECT id, bo_code FROM back_order_list WHERE receiving_id = ? LIMIT 1', [$id]);

            $ok = $this->conn->query(
                "UPDATE receiving_list SET form_id = ?, from_order = ?, amount = ?, discount_perc = ?, discount = ?, tax_perc = ?, tax = ?, remarks = ?, date_updated = datetime('now') WHERE id = ?",
                [$formId, $fromOrder, $amount, $discountPerc, $discount, $taxPerc, $tax, $remarks, $id]
            );
            $rId = $id;
        } else {
            $ok = $this->conn->query(
                "INSERT INTO receiving_list (form_id, from_order, amount, discount_perc, discount, tax_perc, tax, stock_ids, remarks, date_created, date_updated) VALUES (?, ?, ?, ?, ?, ?, ?, '', ?, datetime('now'), datetime('now'))",
                [$formId, $fromOrder, $amount, $discountPerc, $discount, $taxPerc, $tax, $remarks]
            );
            $rId = $this->conn->insert_id;
        }

        if (!$ok || $rId <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'An error occurred while saving receiving record.']);
        }

        $stockStmts = [];
        foreach ($receivedItems as $ri) {
            $stockStmts[] = [
                'sql' => "INSERT INTO stock_list (item_id, quantity, price, unit, total, type, date_created) VALUES (?, ?, ?, ?, ?, 1, datetime('now'))",
                'params' => [$ri[0], $ri[1], $ri[2], $ri[3], $ri[4]],
            ];
        }
        $stockRes = $this->conn->batch($stockStmts);
        if ($stockRes === false) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to record received stock entries.']);
        }

        $stockIds = [];
        foreach ($stockRes as $sr) {
            if (!empty($sr['last_row_id'])) {
                $stockIds[] = (int)$sr['last_row_id'];
            }
        }
        $stockIdsCsv = implode(',', $stockIds);
        $this->conn->query('UPDATE receiving_list SET stock_ids = ? WHERE id = ?', [$stockIdsCsv, $rId]);

        if (!empty($boItems)) {
            $this->conn->query("UPDATE purchase_order_list SET status = 1, date_updated = datetime('now') WHERE id = ?", [$poId]);
            if ($fromOrder === 2) {
                $this->conn->query("UPDATE back_order_list SET status = 1, date_updated = datetime('now') WHERE id = ?", [$formId]);
            }

            $boDiscount = $boSubTotal * ($discountPerc / 100.0);
            $boAfterDiscount = $boSubTotal - $boDiscount;
            $boTax = $boAfterDiscount * ($taxPerc / 100.0);
            $boAmount = $boAfterDiscount + $boTax;

            if ($existingBo !== null) {
                $boId = (int)$existingBo['id'];
                $this->conn->query(
                    "UPDATE back_order_list SET receiving_id = ?, po_id = ?, supplier_id = ?, amount = ?, discount_perc = ?, discount = ?, tax_perc = ?, tax = ?, date_updated = datetime('now') WHERE id = ?",
                    [$rId, $poId, $supplierId, $boAmount, $discountPerc, $boDiscount, $taxPerc, $boTax, $boId]
                );
            } else {
                $boCode = $this->nextCode('back_order_list', 'bo_code', 'BO');
                $this->conn->query(
                    "INSERT INTO back_order_list (bo_code, receiving_id, po_id, supplier_id, amount, discount_perc, discount, tax_perc, tax, remarks, status, date_created, date_updated) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, '', 0, datetime('now'), datetime('now'))",
                    [$boCode, $rId, $poId, $supplierId, $boAmount, $discountPerc, $boDiscount, $taxPerc, $boTax]
                );
                $boId = $this->conn->insert_id;
            }

            $boStmts = [['sql' => 'DELETE FROM bo_items WHERE bo_id = ?', 'params' => [$boId]]];
            foreach ($boItems as $bi) {
                $boStmts[] = [
                    'sql' => 'INSERT INTO bo_items (bo_id, item_id, quantity, price, unit, total) VALUES (?, ?, ?, ?, ?, ?)',
                    'params' => [$boId, $bi[0], $bi[1], $bi[2], $bi[3], $bi[4]],
                ];
            }
            $this->conn->batch($boStmts);
        } else {
            if ($existingBo !== null) {
                $this->conn->query('DELETE FROM back_order_list WHERE id = ?', [(int)$existingBo['id']]);
            }
            $this->conn->query("UPDATE purchase_order_list SET status = 2, date_updated = datetime('now') WHERE id = ?", [$poId]);
            if ($fromOrder === 2) {
                $this->conn->query("UPDATE back_order_list SET status = 2, date_updated = datetime('now') WHERE id = ?", [$formId]);
            }
        }

        $msg = $id === 0
            ? 'New Stock was successfully received.'
            : "Received Stock's details successfully updated.";
        $this->settings->set_flashdata('success', $msg);

        return json_encode(['status' => 'success', 'id' => $rId]);
    }

    public function delete_receiving(): string
    {
        require_login(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid receiving ID.']);
        }

        $res = $this->conn->fetchOne('SELECT * FROM receiving_list WHERE id = ? LIMIT 1', [$id]);
        if ($res !== null) {
            $this->deleteStockByIds($this->parseIdList($res['stock_ids'] ?? ''));
        }

        $del = $this->conn->query('DELETE FROM receiving_list WHERE id = ?', [$id]);
        if ($del) {
            $this->settings->set_flashdata('success', "Received Order's details successfully deleted.");
            if ($res !== null) {
                if ((int)$res['from_order'] === 1) {
                    $this->conn->query("UPDATE purchase_order_list SET status = 0, date_updated = datetime('now') WHERE id = ?", [(int)$res['form_id']]);
                } else {
                    $this->conn->query("UPDATE back_order_list SET status = 0, date_updated = datetime('now') WHERE id = ?", [(int)$res['form_id']]);
                }
            }
            return json_encode(['status' => 'success']);
        }

        return json_encode(['status' => 'failed', 'error' => $this->conn->error]);
    }

    public function delete_bo(): string
    {
        require_login(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid BO ID.']);
        }

        $boRes = $this->conn->fetchOne('SELECT * FROM back_order_list WHERE id = ? LIMIT 1', [$id]);
        $del = $this->conn->query('DELETE FROM back_order_list WHERE id = ?', [$id]);
        if ($del) {
            $this->settings->set_flashdata('success', "Back Order's details successfully deleted.");
            $rec = $this->conn->fetchOne('SELECT id, stock_ids FROM receiving_list WHERE form_id = ? AND from_order = 2 LIMIT 1', [$id]);
            if ($rec !== null) {
                $this->deleteStockByIds($this->parseIdList($rec['stock_ids'] ?? ''));
                $this->conn->query('DELETE FROM receiving_list WHERE id = ?', [(int)$rec['id']]);
            }
            if ($boRes !== null) {
                $check = $this->conn->fetchOne('SELECT id FROM receiving_list WHERE from_order = 1 AND form_id = ? LIMIT 1', [(int)$boRes['po_id']]);
                $newStatus = $check !== null ? 1 : 0;
                $this->conn->query("UPDATE purchase_order_list SET status = ?, date_updated = datetime('now') WHERE id = ?", [$newStatus, (int)$boRes['po_id']]);
            }
            return json_encode(['status' => 'success']);
        }

        return json_encode(['status' => 'failed', 'error' => $this->conn->error]);
    }

    public function save_return(): string
    {
        require_login(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        $supplierId = (int)($_POST['supplier_id'] ?? 0);
        $remarks = trim((string)($_POST['remarks'] ?? ''));

        $itemIds = $_POST['item_id'] ?? [];
        $qtys = $_POST['qty'] ?? [];
        $prices = $_POST['price'] ?? [];
        $units = $_POST['unit'] ?? [];

        if ($supplierId <= 0 || !is_array($itemIds) || count($itemIds) === 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Please select a supplier and add at least one item.']);
        }

        $totalAmount = 0.0;
        $lineItems = [];
        foreach ($itemIds as $k => $rawItemId) {
            $itemId = (int)$rawItemId;
            $qty = (float)($qtys[$k] ?? 0);
            $price = (float)($prices[$k] ?? 0);
            $unit = trim((string)($units[$k] ?? 'pcs'));
            if ($itemId <= 0 || $qty <= 0 || $price < 0) {
                return json_encode(['status' => 'failed', 'msg' => 'All return items must have valid positive quantities.']);
            }
            $lineTotal = $qty * $price;
            $totalAmount += $lineTotal;
            $lineItems[] = [$itemId, $qty, $price, $unit !== '' ? $unit : 'pcs', $lineTotal];
        }

        if ($id === 0) {
            $returnCode = $this->nextCode('return_list', 'return_code', 'R');
            $ok = $this->conn->query(
                "INSERT INTO return_list (return_code, supplier_id, amount, remarks, stock_ids, date_created, date_updated) VALUES (?, ?, ?, ?, '', datetime('now'), datetime('now'))",
                [$returnCode, $supplierId, $totalAmount, $remarks]
            );
            $returnId = $this->conn->insert_id;
        } else {
            $prev = $this->conn->fetchOne('SELECT stock_ids FROM return_list WHERE id = ? LIMIT 1', [$id]);
            if ($prev !== null) {
                $this->deleteStockByIds($this->parseIdList($prev['stock_ids'] ?? ''));
            }
            $ok = $this->conn->query(
                "UPDATE return_list SET supplier_id = ?, amount = ?, remarks = ?, date_updated = datetime('now') WHERE id = ?",
                [$supplierId, $totalAmount, $remarks, $id]
            );
            $returnId = $id;
        }

        if (!$ok || $returnId <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to save return record.']);
        }

        $stockStmts = [];
        foreach ($lineItems as $li) {
            $stockStmts[] = [
                'sql' => "INSERT INTO stock_list (item_id, quantity, unit, price, total, type, date_created) VALUES (?, ?, ?, ?, ?, 2, datetime('now'))",
                'params' => [$li[0], $li[1], $li[3], $li[2], $li[4]],
            ];
        }
        $stockRes = $this->conn->batch($stockStmts);
        if ($stockRes === false) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to record return stock entries.']);
        }

        $sids = [];
        foreach ($stockRes as $sr) {
            if (!empty($sr['last_row_id'])) {
                $sids[] = (int)$sr['last_row_id'];
            }
        }
        $this->conn->query('UPDATE return_list SET stock_ids = ? WHERE id = ?', [implode(',', $sids), $returnId]);

        $msg = $id === 0
            ? 'New Returned Item Record was successfully created.'
            : 'Returned Item Record successfully updated.';
        $this->settings->set_flashdata('success', $msg);

        return json_encode(['status' => 'success', 'id' => $returnId]);
    }

    public function delete_return(): string
    {
        require_login(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid return ID.']);
        }

        $res = $this->conn->fetchOne('SELECT stock_ids FROM return_list WHERE id = ? LIMIT 1', [$id]);
        $del = $this->conn->query('DELETE FROM return_list WHERE id = ?', [$id]);
        if ($del) {
            if ($res !== null) {
                $this->deleteStockByIds($this->parseIdList($res['stock_ids'] ?? ''));
            }
            $this->settings->set_flashdata('success', 'Returned Item Record successfully deleted.');
            return json_encode(['status' => 'success']);
        }
        return json_encode(['status' => 'failed', 'error' => $this->conn->error]);
    }

    public function save_sale(): string
    {
        require_login(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : 0;
        $client = trim((string)($_POST['client'] ?? 'Guest'));
        if ($client === '') {
            $client = 'Guest';
        }
        $remarks = trim((string)($_POST['remarks'] ?? ''));

        $itemIds = $_POST['item_id'] ?? [];
        $qtys = $_POST['qty'] ?? [];
        $prices = $_POST['price'] ?? [];
        $units = $_POST['unit'] ?? [];

        if (!is_array($itemIds) || count($itemIds) === 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Please add at least one item to the sale.']);
        }

        $prevStockIds = [];
        if ($id > 0) {
            $prev = $this->conn->fetchOne('SELECT stock_ids FROM sales_list WHERE id = ? LIMIT 1', [$id]);
            if ($prev !== null) {
                $prevStockIds = $this->parseIdList($prev['stock_ids'] ?? '');
            }
        }

        $totalAmount = 0.0;
        $lineItems = [];
        foreach ($itemIds as $k => $rawItemId) {
            $itemId = (int)$rawItemId;
            $qty = (float)($qtys[$k] ?? 0);
            $price = (float)($prices[$k] ?? 0);
            $unit = trim((string)($units[$k] ?? 'pcs'));
            if ($itemId <= 0 || $qty <= 0 || $price < 0) {
                return json_encode(['status' => 'failed', 'msg' => 'All sale items must have valid positive quantities.']);
            }

            // Check available stock (excluding any previous stock lines belonging to this sale on edit)
            $inRow = $this->conn->fetchOne('SELECT COALESCE(SUM(quantity), 0) AS total FROM stock_list WHERE item_id = ? AND type = 1', [$itemId]);
            $outQuery = 'SELECT COALESCE(SUM(quantity), 0) AS total FROM stock_list WHERE item_id = ? AND type = 2';
            $outParams = [$itemId];
            if (!empty($prevStockIds)) {
                $ph = implode(',', array_fill(0, count($prevStockIds), '?'));
                $outQuery .= " AND id NOT IN ({$ph})";
                $outParams = array_merge($outParams, $prevStockIds);
            }
            $outRow = $this->conn->fetchOne($outQuery, $outParams);
            $available = (float)($inRow['total'] ?? 0) - (float)($outRow['total'] ?? 0);
            if ($qty > $available) {
                $itemInfo = $this->conn->fetchOne('SELECT name FROM item_list WHERE id = ? LIMIT 1', [$itemId]);
                $itemName = $itemInfo['name'] ?? ('Item #' . $itemId);
                return json_encode([
                    'status' => 'failed',
                    'msg' => sprintf('Insufficient stock for %s. Available: %s, requested: %s.', $itemName, number_format($available, 2), number_format($qty, 2)),
                ]);
            }

            $lineTotal = $qty * $price;
            $totalAmount += $lineTotal;
            $lineItems[] = [$itemId, $qty, $price, $unit !== '' ? $unit : 'pcs', $lineTotal];
        }

        if ($id === 0) {
            $salesCode = $this->nextCode('sales_list', 'sales_code', 'SALE');
            $ok = $this->conn->query(
                "INSERT INTO sales_list (sales_code, client, amount, remarks, stock_ids, date_created, date_updated) VALUES (?, ?, ?, ?, '', datetime('now'), datetime('now'))",
                [$salesCode, $client, $totalAmount, $remarks]
            );
            $saleId = $this->conn->insert_id;
        } else {
            if (!empty($prevStockIds)) {
                $this->deleteStockByIds($prevStockIds);
            }
            $ok = $this->conn->query(
                "UPDATE sales_list SET client = ?, amount = ?, remarks = ?, date_updated = datetime('now') WHERE id = ?",
                [$client, $totalAmount, $remarks, $id]
            );
            $saleId = $id;
        }

        if (!$ok || $saleId <= 0) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to save sales record.']);
        }

        $stockStmts = [];
        foreach ($lineItems as $li) {
            $stockStmts[] = [
                'sql' => "INSERT INTO stock_list (item_id, quantity, unit, price, total, type, date_created) VALUES (?, ?, ?, ?, ?, 2, datetime('now'))",
                'params' => [$li[0], $li[1], $li[3], $li[2], $li[4]],
            ];
        }
        $stockRes = $this->conn->batch($stockStmts);
        if ($stockRes === false) {
            return json_encode(['status' => 'failed', 'msg' => 'Failed to record sale stock entries.']);
        }

        $sids = [];
        foreach ($stockRes as $sr) {
            if (!empty($sr['last_row_id'])) {
                $sids[] = (int)$sr['last_row_id'];
            }
        }
        $this->conn->query('UPDATE sales_list SET stock_ids = ? WHERE id = ?', [implode(',', $sids), $saleId]);

        $msg = $id === 0
            ? 'New Sales Record was successfully created.'
            : 'Sales Record successfully updated.';
        $this->settings->set_flashdata('success', $msg);

        return json_encode(['status' => 'success', 'id' => $saleId]);
    }

    public function delete_sale(): string
    {
        require_login(true);
        require_csrf_or_abort();

        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) {
            return json_encode(['status' => 'failed', 'error' => 'Invalid sale ID.']);
        }

        $res = $this->conn->fetchOne('SELECT stock_ids FROM sales_list WHERE id = ? LIMIT 1', [$id]);
        $del = $this->conn->query('DELETE FROM sales_list WHERE id = ?', [$id]);
        if ($del) {
            if ($res !== null) {
                $this->deleteStockByIds($this->parseIdList($res['stock_ids'] ?? ''));
            }
            $this->settings->set_flashdata('success', 'Sales Record successfully deleted.');
            return json_encode(['status' => 'success']);
        }
        return json_encode(['status' => 'failed', 'error' => $this->conn->error]);
    }
}

$Master = new Master();
$action = !isset($_GET['f']) ? 'none' : strtolower((string)$_GET['f']);
header('Content-Type: application/json; charset=utf-8');
switch ($action) {
    case 'save_supplier':
        echo $Master->save_supplier();
        break;
    case 'delete_supplier':
        echo $Master->delete_supplier();
        break;
    case 'save_item':
        echo $Master->save_item();
        break;
    case 'delete_item':
        echo $Master->delete_item();
        break;
    case 'save_po':
        echo $Master->save_po();
        break;
    case 'delete_po':
        echo $Master->delete_po();
        break;
    case 'save_receiving':
        echo $Master->save_receiving();
        break;
    case 'delete_receiving':
        echo $Master->delete_receiving();
        break;
    case 'delete_bo':
        echo $Master->delete_bo();
        break;
    case 'save_return':
        echo $Master->save_return();
        break;
    case 'delete_return':
        echo $Master->delete_return();
        break;
    case 'save_sale':
        echo $Master->save_sale();
        break;
    case 'delete_sale':
        echo $Master->delete_sale();
        break;
    default:
        http_response_code(404);
        echo json_encode(['status' => 'failed', 'msg' => 'Unknown action.']);
        break;
}
