<?php
// auth/_shop_fields.php — shop fields shared by register_seller.php (new account)
// and become-seller.php (existing buyer). Expects $old and $errors.
?>
<?php [$c, $m] = field_err($errors, 'shop_name'); ?>
<div class="mb-3">
  <label class="form-label" for="shop_name">Shop name</label>
  <input class="form-control<?= $c ?>" id="shop_name" name="shop_name" required minlength="3" maxlength="100"
         placeholder="e.g. Kek Lapis Mak Nab" value="<?= e($old['shop_name'] ?? '') ?>"><?= $m ?>
</div>

<?php if (!empty($askTown)): /* become-seller only; register_seller asks for Town in the account part */ ?>
<?php [$c, $m] = field_err($errors, 'shop_town'); ?>
<div class="mb-3">
  <label class="form-label" for="shop_town">Town</label>
  <input class="form-control<?= $c ?>" id="shop_town" name="shop_town" required minlength="2" maxlength="60"
         list="sarawak_towns" autocomplete="off" placeholder="e.g. Kuching"
         value="<?= e($old['shop_town'] ?? '') ?>"><?= $m ?>
  <?php if (!$c): ?><div class="form-text">The town your shop is based in.</div><?php endif; ?>
  <datalist id="sarawak_towns">
    <?php foreach (['Kuching', 'Kota Samarahan', 'Serian', 'Bau', 'Lundu', 'Sri Aman', 'Betong', 'Sarikei',
                    'Sibu', 'Mukah', 'Kapit', 'Bintulu', 'Miri', 'Marudi', 'Limbang', 'Lawas'] as $town): ?>
      <option value="<?= e($town) ?>">
    <?php endforeach; ?>
  </datalist>
</div>
<?php endif; ?>

<?php [$c, $m] = field_err($errors, 'shop_description'); ?>
<div class="mb-3">
  <label class="form-label" for="shop_description">Shop description</label>
  <textarea class="form-control<?= $c ?>" id="shop_description" name="shop_description" rows="3" required
            minlength="20" maxlength="1000" aria-describedby="desc_hint"
            placeholder="What do you sell? Where in Sarawak is it made?"><?= e($old['shop_description'] ?? '') ?></textarea><?= $m ?>
  <!-- Hint shown before typing + live character count -->
  <div class="form-text d-flex justify-content-between" id="desc_hint">
    <span>Minimum 20 characters.</span>
    <span id="desc_count">0 / 1000</span>
  </div>
</div>

<script>
// Live counter: grey while under 20 characters, green once it's long enough
(function () {
  const box = document.getElementById('shop_description');
  const count = document.getElementById('desc_count');
  function update() {
    const n = box.value.trim().length;
    count.textContent = n + ' / 1000';
    count.className = n >= 20 ? 'text-success fw-semibold' : '';
  }
  box.addEventListener('input', update);
  update();
})();
</script>

<div class="alert alert-light border small">
  New shops are reviewed by our admin before you can list products. You can check your application status any time after you submit.
</div>

<?php [$c, $m] = field_err($errors, 'agree_terms'); ?>
<div class="form-check mb-3">
  <input class="form-check-input<?= $c ?>" type="checkbox" id="agree_terms" name="agree_terms" value="1"
         <?= !empty($old['agree_terms']) ? 'checked' : '' ?>>
  <label class="form-check-label" for="agree_terms">
    I confirm my products are genuine Sarawak products and I agree to the seller terms.
  </label><?= $m ?>
</div>

