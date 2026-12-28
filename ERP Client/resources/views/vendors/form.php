<?php $isEdit = !empty($vendor); ?>
<div class="page-header">
    <div><h1 class="page-title"><?= $isEdit ? 'Edit Vendor' : 'Add Vendor' ?></h1></div>
    <a href="/vendors" class="btn btn-outline">&larr; Back</a>
</div>
<div class="card"><div class="card-body">
    <form method="post" action="<?= $isEdit ? '/vendors/' . (int) $vendor['id'] : '/vendors' ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group"><label>Vendor Contact Name *</label><input type="text" name="name" class="form-control" value="<?= e($vendor['name'] ?? '') ?>" required></div>
            <div class="form-group"><label>Company Name</label><input type="text" name="company_name" class="form-control" value="<?= e($vendor['company_name'] ?? '') ?>"></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control" value="<?= e($vendor['email'] ?? '') ?>"></div>
            <div class="form-group"><label>Phone</label><input type="text" name="phone" class="form-control" value="<?= e($vendor['phone'] ?? '') ?>"></div>
            <div class="form-group"><label>GSTIN</label><input type="text" name="gstin" class="form-control mono" value="<?= e($vendor['gstin'] ?? '') ?>"></div>
            <div class="form-group"><label>Category</label><input type="text" name="category" class="form-control" value="<?= e($vendor['category'] ?? 'Supplier') ?>"></div>
            <div class="form-group"><label>Address</label><input type="text" name="address_line1" class="form-control" value="<?= e($vendor['address_line1'] ?? '') ?>"></div>
            <div class="form-group"><label>City</label><input type="text" name="city" class="form-control" value="<?= e($vendor['city'] ?? '') ?>"></div>
            <div class="form-group"><label>State</label><input type="text" name="state" class="form-control" value="<?= e($vendor['state'] ?? '') ?>"></div>
            <div class="form-group"><label>Payment Terms (Days)</label><input type="number" name="payment_terms_days" class="form-control" value="<?= e($vendor['payment_terms_days'] ?? '30') ?>"></div>
        </div>
        <div class="form-group"><label>Notes</label><textarea name="notes" class="form-control"><?= e($vendor['notes'] ?? '') ?></textarea></div>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Vendor' : 'Create Vendor' ?></button>
    </form>
</div></div>
