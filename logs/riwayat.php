<?php
date_default_timezone_set("Asia/Jakarta");

$file = __DIR__ . "/transfer_log.json";

// load data
$json = @file_get_contents($file);
$data = json_decode($json, true);
$data = is_array($data) ? $data : [];

// helper format tanggal
function formatTanggal($datetime) {
    if (!$datetime) return "-";
    return date("d M Y H:i", strtotime($datetime));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Riwayat Transfer</title>
  <style>
    :root{
      --bg:#0f1724;
      --card:#0b1220;
      --muted:#9aa4b2;
      --accent:#06b6d4;
      --glass: rgba(255,255,255,0.03);
      --radius:12px;
      font-family: Inter, ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial;
    }
    body{margin:0;min-height:100vh;background:linear-gradient(180deg,#071025 0%, #081328 60%, #041017 100%);color:#e6eef6}
    .container{max-width:1100px;margin:36px auto;padding:28px}
    h1{margin:0 0 20px}
    .card{background:var(--card);padding:20px;border-radius:var(--radius);box-shadow:0 6px 24px rgba(0,0,0,0.4);}
    table{width:100%;border-collapse:collapse;font-size:14px}
    thead{background:#111a2e}
    thead th{padding:10px;text-align:left;color:var(--accent)}
    tbody td{padding:10px;border-bottom:1px solid rgba(255,255,255,0.06)}
    tbody tr:hover{background:rgba(255,255,255,0.04)}
    .badge{padding:4px 8px;border-radius:6px;font-size:12px}
    .success{background:#198754;color:#fff}
    .failed{background:#dc3545;color:#fff}
    .btn{padding:6px 10px;font-size:12px;border:none;border-radius:6px;cursor:pointer;text-decoration:none}
    .btn-detail{background:var(--accent);color:#021024}
    .btn-detail:hover{background:#0891b2;color:#fff}
    .search-box{margin-bottom:12px;padding:8px;border-radius:8px;border:1px solid rgba(255,255,255,0.1);background:#0f1a2f;color:#e6eef6;width:100%}
    #pagination{margin-top:16px;text-align:center;display:flex;justify-content:center;align-items:center;gap:6px;flex-wrap:wrap}
    .page-btn{padding:6px 12px;border:none;border-radius:6px;background:var(--accent);color:#021024;cursor:pointer}
    .page-btn.active{background:#0891b2;color:#fff}
    .page-btn:hover{background:#06b6d4;color:#fff}
    .page-info{margin:0 8px;color:var(--muted);font-size:13px}
  </style>
</head>
<body>
<div class="container">
  <h1>Riwayat Transfer</h1>
  <div class="card">
    <?php if (empty($data)): ?>
      <div style="padding:12px;background:#2c2c2c;border-radius:8px;color:var(--muted)">Belum ada data transfer.</div>
    <?php else: ?>
      <input type="text" id="searchInput" class="search-box" placeholder="?? Cari nama penerima / rekening / bank...">

      <div style="overflow-x:auto">
        <table id="transferTable">
          <thead>
            <tr>
              <th>Waktu</th>
              <th>Nama Penerima</th>
              <th>No. Rekening</th>
              <th>Bank</th>
              <th>Nominal</th>
              <th>Status</th>
              <th>Partner Ref</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($data as $trx): ?>
              <?php
                $resp = $trx['response'] ?? [];
                $status = $resp['responseMessage'] ?? '-';
                $success = ($resp['responseCode'] ?? '') === '2001800';
                $ref = $resp['partnerReferenceNo'] ?? '';
              ?>
              <tr>
                <td><?= formatTanggal($trx['loggedAt'] ?? '') ?></td>
                <td><?= htmlspecialchars($resp['additionalInfo']['beneficiaryAccountName'] ?? $trx['request']['beneficiaryAccountName'] ?? '-') ?></td>
                <td><?= htmlspecialchars($resp['beneficiaryAccountNo'] ?? $trx['request']['beneficiaryAccountNo'] ?? '-') ?></td>
                <td><?= htmlspecialchars($resp['beneficiaryBankCode'] ?? $trx['request']['beneficiaryBankCode'] ?? '-') ?></td>
                <td><b>Rp <?= number_format((float)($resp['amount']['value'] ?? $trx['request']['amount']['value'] ?? 0), 0, ',', '.') ?></b></td>
                <td>
                  <?php if ($success): ?>
                    <span class="badge success"><?= htmlspecialchars($status) ?></span>
                  <?php else: ?>
                    <span class="badge failed"><?= htmlspecialchars($status) ?></span>
                  <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($ref ?: '-') ?></td>
                <td>
                  <?php if ($ref): ?>
                    <a href="http://192.168.17.12:8001/status_bifast.php?ref=<?= urlencode($ref) ?>" target="_blank" class="btn btn-detail">Detail</a>
                  <?php else: ?>
                    <span style="color:var(--muted)">-</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div id="pagination"></div>
    <?php endif; ?>
  </div>
</div>

<script>
const rowsPerPage = 10;
let currentPage = 1;

function renderTable() {
  let rows = document.querySelectorAll("#transferTable tbody tr");
  let filter = document.getElementById("searchInput").value.toLowerCase();
  let filteredRows = Array.from(rows).filter(row => row.innerText.toLowerCase().includes(filter));
  
  let totalRows = filteredRows.length;
  let totalPages = Math.ceil(totalRows / rowsPerPage);

  rows.forEach(row => row.style.display = "none");
  filteredRows.forEach((row, index) => {
    if (index >= (currentPage - 1) * rowsPerPage && index < currentPage * rowsPerPage) {
      row.style.display = "";
    }
  });

  const pagination = document.getElementById("pagination");
  pagination.innerHTML = "";

  if (totalPages > 1) {
    // tombol prev
    let prevBtn = document.createElement("button");
    prevBtn.innerText = "Prev";
    prevBtn.className = "page-btn";
    prevBtn.disabled = currentPage === 1;
    prevBtn.addEventListener("click", () => {
      if (currentPage > 1) {
        currentPage--;
        renderTable();
      }
    });
    pagination.appendChild(prevBtn);

    // info halaman
    let info = document.createElement("span");
    info.className = "page-info";
    info.innerText = `Halaman ${currentPage} dari ${totalPages}`;
    pagination.appendChild(info);

    // tombol next
    let nextBtn = document.createElement("button");
    nextBtn.innerText = "Next";
    nextBtn.className = "page-btn";
    nextBtn.disabled = currentPage === totalPages;
    nextBtn.addEventListener("click", () => {
      if (currentPage < totalPages) {
        currentPage++;
        renderTable();
      }
    });
    pagination.appendChild(nextBtn);
  }
}

document.getElementById("searchInput")?.addEventListener("keyup", function() {
  currentPage = 1;
  renderTable();
});

renderTable();
</script>
</body>
</html>