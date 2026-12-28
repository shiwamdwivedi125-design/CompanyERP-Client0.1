<?php $isEdit = !empty($customer); ?>
<div class="page-header">
    <div>
        <h1 class="page-title"><?= $isEdit ? 'Edit Customer' : 'Add New Customer' ?></h1>
        <p class="page-subtitle">Maintain accurate billing, tax, and credit terms for this customer.</p>
    </div>
    <a href="/customers" class="btn btn-outline">&larr; Back to Customers</a>
</div>

<div class="card">
    <div class="card-body">
        <form method="post" action="<?= $isEdit ? '/customers/' . (int) $customer['id'] : '/customers' ?>">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="form-group">
                    <label>Customer / Contact Name *</label>
                    <input type="text" name="name" class="form-control" value="<?= e($customer['name'] ?? old('name')) ?>" required>
                </div>
                <div class="form-group">
                    <label>Company Name</label>
                    <input type="text" name="company_name" class="form-control" value="<?= e($customer['company_name'] ?? old('company_name')) ?>">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" class="form-control" value="<?= e($customer['email'] ?? old('email')) ?>">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($customer['phone'] ?? old('phone')) ?>">
                </div>
                <div class="form-group">
                    <label>GSTIN / Tax ID</label>
                    <input type="text" name="gstin" class="form-control mono" value="<?= e($customer['gstin'] ?? old('gstin')) ?>" placeholder="27AABCS1122K1Z4">
                </div>
                <div class="form-group">
                    <label>Additional Tax Number (PAN/TIN)</label>
                    <input type="text" name="tax_number" class="form-control mono" value="<?= e($customer['tax_number'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" class="form-control">
                        <?php foreach (['Standard', 'SME', 'Corporate', 'Enterprise', 'Government', 'Export'] as $cat): ?>
                            <option value="<?= $cat ?>" <?= ($customer['category'] ?? 'Standard') === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="active" <?= ($customer['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= ($customer['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Address Line 1</label>
                    <input type="text" name="address_line1" class="form-control" value="<?= e($customer['address_line1'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>City</label>
                    <input type="text" name="city" class="form-control" value="<?= e($customer['city'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>State</label>
                    <input type="text" name="state" class="form-control" value="<?= e($customer['state'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Postal Code</label>
                    <input type="text" name="postal_code" class="form-control" value="<?= e($customer['postal_code'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Credit Limit</label>
                    <input type="number" step="0.01" name="credit_limit" class="form-control" value="<?= e($customer['credit_limit'] ?? '0.00') ?>">
                </div>
                <div class="form-group">
                    <label>Payment Terms (Days)</label>
                    <input type="number" name="payment_terms_days" class="form-control" value="<?= e($customer['payment_terms_days'] ?? '30') ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Notes</label>
                <textarea name="notes" class="form-control"><?= e($customer['notes'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Create Customer' ?></button>
        </form>
    </div>
</div>
