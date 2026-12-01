<?php
// auth/_register_tabs.php — "Buyer | Seller" switch shown on top of both register pages.
// Expects $activeTab = 'buyer' or 'seller'.
?>
<ul class="nav nav-pills nav-fill mb-4 border rounded p-1 bg-light">
  <li class="nav-item">
    <a class="nav-link<?= $activeTab === 'buyer' ? ' active' : '' ?>" href="register.php">I want to buy</a>
  </li>
  <li class="nav-item">
    <a class="nav-link<?= $activeTab === 'seller' ? ' active' : '' ?>" href="register_seller.php">I want to sell</a>
  </li>
</ul>
