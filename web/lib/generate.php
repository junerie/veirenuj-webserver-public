<?php
/*****************************
 *
 * Author: Junerie N. Vicoy
 * 
 * WARNING: This system is protected.
 * Unauthorized modifications may break the entire system.
 * DO NOT EDIT unless you know what you're doing.
 *
 ******************************/
require_once __DIR__ . '/../api/routeros_api.class.php'; 
require_once __DIR__ . '/../config/config.php'; 

$API = new RouterosAPI();
$API->debug = false;

$srvlist = [];
$getprofile = [];

if ($API->connect(MT_SERVER, MT_USERNAME, MT_PASSWORD, MT_PORT)) {
    $srvlist = $API->comm("/ip/hotspot/print");
    $getprofile = $API->comm("/ip/hotspot/user/profile/print");
}
?>
<style>
#voucherContainer {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
  gap: 8px;
}
.voucher {
  position: relative;
  border: 1px solid #000;
  border-radius: 6px;
  min-width: 160px;
  height: 85px;
  padding: 4px;
  font-family: Arial, sans-serif;
  background: #fff;
  page-break-inside: avoid;
  box-sizing: border-box;
}
.voucher-price {
  position: absolute;
  right: 0;
  top: 0;
  width: 24px;
  height: 100%;
  background-color: var(--tag-color, #ffea8f);
  display: flex;
  align-items: center;
  justify-content: center;
  transform: rotate(-90deg);
  font-weight: bold;
  font-size: 13px;
  color: #000;
}
</style>

<div class="card shadow container my-3">
  <div class="card-body">
    <!-- IMPORTANT: direct POST to generator_process.php -->
    <form id="voucherForm" action="lib/generator_process.php" method="post" target="_blank">
      <!-- Vendo & Quantity -->
      <div class="row mb-3">
        <div class="col">
          <label class="form-label fw-bold">Vendo Name</label>
          <input type="text" name="vendo" class="form-control" required>
        </div>
        <div class="col">
          <label class="form-label fw-bold">Quantity</label>
          <input type="number" name="qty" class="form-control" min="1" value="1" required>
        </div>
      </div>

      <!-- Prefix, Length & Char, User Type -->
      <div class="row mb-3">
        <div class="col">
          <label class="form-label fw-bold">Prefix</label>
          <input type="text" name="prefix" class="form-control" maxlength="3">
        </div>
        <div class="col">
          <label class="form-label fw-bold">Length & Char</label>
          <div class="input-group">
            <select name="userl" class="form-select">
              <?php for($i=6;$i<=10;$i++): ?>
                <option value="<?= $i ?>"><?= $i ?></option>
              <?php endfor; ?>
            </select>
            <select name="char" class="form-select">
              <option value="1">Random A3B2C5</option>
              <option value="2">Random abcdef</option>
              <option value="3">Random 123456</option>
              <option value="4">Random ABCDEF</option>
              <option value="5">Random aBcDef</option>
              <option value="6">Random aBc234</option>
              <option value="7">Random @B$CDE%</option>
              <option value="8">Random @B1C%E3</option>
            </select>
          </div>
        </div>
        <div class="col">
          <label class="form-label fw-bold">User Type</label>
          <select name="user" class="form-select">
            <option value="vc">Voucher (User=Pass)</option>
            <option value="up">Username Only</option>
          </select>
        </div>
      </div>

      <!-- Price & Data Limit -->
      <div class="row mb-3">
        <div class="col">
          <label class="form-label fw-bold">Voucher Price</label>
          <input type="number" name="price" class="form-control" required>
        </div>
        <div class="col">
          <label class="form-label fw-bold">Data Limit</label>
          <div class="input-group">
            <input type="number" name="datalimit" class="form-control">
            <select name="mbgb" class="form-select">
              <option value="1048576">MB</option>
              <option value="1073741824">GB</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Duration + Validity in one row -->
<div class="row mb-3">
  <!-- Voucher Duration -->
  <div class="col">
    <label class="form-label fw-bold">Voucher Duration</label>
    <div class="d-flex gap-2">
      <input type="number" name="durD" class="form-control" placeholder="Days">
      <input type="number" name="durH" class="form-control" placeholder="Hours">
      <input type="number" name="durM" class="form-control" placeholder="Minutes">
    </div>
  </div>

  <!-- Validity Duration -->
  <div class="col">
    <label class="form-label fw-bold">Validity Duration</label>
    <div class="d-flex gap-2">
      <input type="number" name="valD" class="form-control" placeholder="Days">
      <input type="number" name="valH" class="form-control" placeholder="Hours">
      <input type="number" name="valM" class="form-control" placeholder="Minutes">
    </div>
  </div>
</div>


      <!-- Profile, Server, Tag Color -->
      <div class="row mb-3">
        <div class="col">
          <label class="form-label fw-bold">Profile</label>
          <select name="profile" class="form-select" required>
            <?php foreach($getprofile as $p): ?>
              <option value="<?= $p['name'] ?>"><?= $p['name'] ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col">
          <label class="form-label fw-bold">Server</label>
          <select name="server" class="form-select">
            <option value="all">all</option>
            <?php foreach($srvlist as $s): ?>
              <option value="<?= $s['name'] ?>"><?= $s['name'] ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col">
          <label class="form-label fw-bold">Tag Color</label>
          <input type="color" name="TagColor" class="form-control" value="#ffea8f">
        </div>
      </div>

      <div class="mb-3 d-grid">
        <button type="submit" class="btn btn-success">Generate</button>
      </div>
    </form>
  </div>
</div>
