<?php
// auth/_account_fields.php — account fields shared by register.php (buyer) and register_seller.php.
// Expects $old (array) and $errors (array) to exist.
?>
<?php [$c, $m] = field_err($errors, 'name'); ?>
<div class="mb-3">
  <label class="form-label" for="name">Full name</label>
  <input class="form-control<?= $c ?>" id="name" name="name" required minlength="2" maxlength="100"
         placeholder="e.g. Ahmad bin Ali" value="<?= e($old['name'] ?? '') ?>"><?= $m ?>
</div>

<?php [$c, $m] = field_err($errors, 'email'); ?>
<div class="mb-3">
  <label class="form-label" for="email">Email</label>
  <input class="form-control<?= $c ?>" type="email" id="email" name="email" required maxlength="120"
         autocomplete="email" value="<?= e($old['email'] ?? '') ?>"><?= $m ?>
</div>

<?php [$c, $m] = field_err($errors, 'phone'); ?>
<div class="mb-3">
  <label class="form-label" for="phone">Phone</label>
  <input class="form-control<?= $c ?>" type="tel" id="phone" name="phone" required
         placeholder="012-3456789" value="<?= e($old['phone'] ?? '') ?>"><?= $m ?>
</div>

<?php [$c, $m] = field_err($errors, 'address'); ?>
<div class="mb-3">
  <label class="form-label" for="address"><?= e($addressLabel ?? 'Address') ?></label>
  <textarea class="form-control<?= $c ?>" id="address" name="address" rows="2" required
            minlength="10" maxlength="255"><?= e($old['address'] ?? '') ?></textarea><?= $m ?>
</div>

<div class="row">
  <?php [$c, $m] = field_err($errors, 'postcode'); ?>
  <div class="col-sm-3 mb-3">
    <label class="form-label" for="postcode">Postcode</label>
    <input class="form-control<?= $c ?>" id="postcode" name="postcode" required inputmode="numeric"
           pattern="\d{5}" maxlength="5" value="<?= e($old['postcode'] ?? '') ?>"><?= $m ?>
  </div>
  <?php [$c, $m] = field_err($errors, 'city'); ?>
  <div class="col-sm-4 mb-3">
    <label class="form-label" for="city">City</label>
    <input class="form-control<?= $c ?>" id="city" name="city" required minlength="2" maxlength="60"
           placeholder="Kuching" value="<?= e($old['city'] ?? '') ?>"><?= $m ?>
  </div>
  <?php [$c, $m] = field_err($errors, 'state'); ?>
  <div class="col-sm-5 mb-3">
    <label class="form-label" for="state">State</label>
    <select class="form-select<?= $c ?>" id="state" name="state" required>
      <option value="">-- Choose --</option>
      <?php foreach (MY_STATES as $s): ?>
        <option <?= ($old['state'] ?? 'Sarawak') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
      <?php endforeach; ?>
    </select><?= $m ?>
  </div>
</div>

<?php [$c, $m] = field_err($errors, 'password'); ?>
<div class="mb-3">
  <label class="form-label" for="password">Password</label>
  <input class="form-control<?= $c ?>" type="password" id="password" name="password" required
         minlength="8" maxlength="72" autocomplete="new-password"><?= $m ?>
  <?php if (!isset($errors['password'])): ?>
    <div class="form-text">At least 8 characters with uppercase, lowercase, a number and a symbol.</div>
  <?php endif; ?>
</div>

<?php [$c, $m] = field_err($errors, 'confirm_password'); ?>
<div class="mb-3">
  <label class="form-label" for="confirm_password">Confirm password</label>
  <input class="form-control<?= $c ?>" type="password" id="confirm_password" name="confirm_password"
         required autocomplete="new-password"><?= $m ?>
</div>
