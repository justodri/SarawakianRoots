<?php
// auth/_account_fields.php
// The account fields used by both register pages (buyer and seller).
// The page that includes this file must already have $old (what the user typed) and $errors.
// Layout: 1 column on phone, 2 columns on tablet/PC.
?>
<div class="row g-3">
  <?php [$c, $m] = field_err($errors, 'name'); ?>
  <div class="col-12">
    <label class="form-label" for="name">Full name</label>
    <input class="form-control<?= $c ?>" id="name" name="name" required minlength="3" maxlength="100"
           autocomplete="name" placeholder="e.g. Ahmad bin Ali" value="<?= e($old['name'] ?? '') ?>"><?= $m ?>
  </div>

  <?php [$c, $m] = field_err($errors, 'email'); ?>
  <div class="col-12 col-md-6">
    <label class="form-label" for="email">Email</label>
    <input class="form-control<?= $c ?>" type="email" id="email" name="email" required maxlength="120"
           autocomplete="email" placeholder="you@example.com" value="<?= e($old['email'] ?? '') ?>"><?= $m ?>
  </div>

  <?php [$c, $m] = field_err($errors, 'phone'); ?>
  <div class="col-12 col-md-6">
    <label class="form-label" for="phone">Phone</label>
    <input class="form-control<?= $c ?>" type="tel" id="phone" name="phone" required autocomplete="tel"
           inputmode="tel" placeholder="e.g. 012-345 6789" value="<?= e($old['phone'] ?? '') ?>"><?= $m ?>
    <?php if (!$c): ?><div class="form-text">Malaysian mobile number.</div><?php endif; ?>
  </div>

  <?php [$c, $m] = field_err($errors, 'address'); ?>
  <div class="col-12">
    <label class="form-label" for="address"><?= e($addressLabel ?? 'Address') ?></label>
    <textarea class="form-control<?= $c ?>" id="address" name="address" rows="2" required autocomplete="street-address"
              minlength="10" maxlength="200" placeholder="No., street, taman"><?= e($old['address'] ?? '') ?></textarea><?= $m ?>
  </div>

  <?php [$c, $m] = field_err($errors, 'postcode'); ?>
  <div class="col-5 col-md-3">
    <label class="form-label" for="postcode">Postcode</label>
    <input class="form-control<?= $c ?>" id="postcode" name="postcode" required inputmode="numeric"
           autocomplete="postal-code" pattern="\d{5}" maxlength="5" placeholder="93350"
           value="<?= e($old['postcode'] ?? '') ?>"><?= $m ?>
  </div>

  <?php [$c, $m] = field_err($errors, 'city'); ?>
  <div class="col-7 col-md-4">
    <label class="form-label" for="city"><?= e($cityLabel ?? 'City') ?></label>
    <input class="form-control<?= $c ?>" id="city" name="city" required minlength="2" maxlength="60"
           autocomplete="address-level2" placeholder="Kuching" value="<?= e($old['city'] ?? '') ?>"><?= $m ?>
  </div>

  <?php [$c, $m] = field_err($errors, 'state'); ?>
  <div class="col-12 col-md-5">
    <label class="form-label" for="state">State</label>
    <select class="form-select<?= $c ?>" id="state" name="state" required autocomplete="address-level1">
      <option value="">-- Choose --</option>
      <?php foreach (MY_STATES as $s): ?>
        <option <?= ($old['state'] ?? 'Sarawak') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
      <?php endforeach; ?>
    </select><?= $m ?>
  </div>

  <?php [$c, $m] = field_err($errors, 'password'); ?>
  <div class="col-12 col-md-6">
    <label class="form-label" for="password">Password</label>
    <input class="form-control<?= $c ?>" type="password" id="password" name="password" required
           minlength="10" maxlength="64" autocomplete="new-password"><?= $m ?>
  </div>

  <?php [$c, $m] = field_err($errors, 'confirm_password'); ?>
  <div class="col-12 col-md-6">
    <label class="form-label" for="confirm_password">Confirm password</label>
    <input class="form-control<?= $c ?>" type="password" id="confirm_password" name="confirm_password"
           required autocomplete="new-password"><?= $m ?>
  </div>

  <?php if (!isset($errors['password'])): ?>
    <!-- Password hint, hidden when there's a password error so it isn't said twice -->
    <div class="col-12 mt-1">
      <div class="form-text mt-0">Password: 10–64 characters with an uppercase letter, a lowercase letter, a number and a symbol.</div>
    </div>
  <?php endif; ?>
</div>