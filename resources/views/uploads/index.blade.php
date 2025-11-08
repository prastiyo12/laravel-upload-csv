<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Upload CSV</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <style>
    body { font-family: system-ui, sans-serif; margin:24px; }
    .dropzone { border:2px dashed #bbb; padding:24px; border-radius:8px;
                display:flex; justify-content:space-between; align-items:center; }
    button { padding:10px 14px; border-radius:6px; border:1px solid #aaa; cursor:pointer; }
    table { width:100%; border-collapse:collapse; margin-top:16px; }
    th, td { padding:10px; border-bottom:1px solid #eee; text-align:left; }
    .status-pending{color:#946200}
    .status-processing{color:#0b5cab}
    .status-completed{color:#177d3e}
    .status-failed{color:#b00020}
  </style>
</head>
<body>
  <h2>Upload CSV</h2>

  <div class="dropzone" id="dz">
    <div>Select file / Drag & Drop</div>
    <div>
      <input type="file" id="file" accept=".csv,text/csv" />
      <button id="uploadBtn">Upload File</button>
    </div>
  </div>

  <table>
    <thead>
      <tr>
        <th>Time</th>
        <th>File Name</th>
        <th>Status</th>
        <th>Processed</th>
        <th>Failed</th>
      </tr>
    </thead>
    <tbody id="rows"></tbody>
  </table>

<script>
const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
const rows = document.getElementById('rows');
const fileInput = document.getElementById('file');
const uploadBtn = document.getElementById('uploadBtn');
const dz = document.getElementById('dz');

function fmt(row){
  return `
    <tr>
      <td title="${row.created_at}">${row.created_at_human}</td>
      <td>${row.file_name}</td>
      <td class="status-${row.status}">${row.status}</td>
      <td>${row.processed_rows}</td>
      <td>${row.failed_rows}</td>
    </tr>`;
}

async function refresh(){
  const res = await fetch('/api/uploads');
  const data = await res.json();
  rows.innerHTML = data.data.map(fmt).join('');
}

async function upload(file){
  const fd = new FormData();
  fd.append('file', file);
  await fetch('http://localhost:8000/api/uploads', {
    method: 'POST',
    body: fd
  });
}

uploadBtn.onclick = () => {
  if (fileInput.files.length) upload(fileInput.files[0]);
};

dz.addEventListener('dragover', e => { e.preventDefault(); dz.style.borderColor='#555'; });
dz.addEventListener('dragleave', e => { dz.style.borderColor='#bbb'; });
dz.addEventListener('drop', e => {
  e.preventDefault(); dz.style.borderColor='#bbb';
  if (e.dataTransfer.files.length) upload(e.dataTransfer.files[0]);
});

refresh(); setInterval(refresh, 2000);
</script>
</body>
</html>
