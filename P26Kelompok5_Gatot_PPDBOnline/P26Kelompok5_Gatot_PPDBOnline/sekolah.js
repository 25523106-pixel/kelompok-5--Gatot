const API_URL = 'http://localhost/P26Kelompok5_Gatot_PPDBOnline/api/sekolah.php';
let tokenAktif = '';

const tokenInput = document.getElementById('tokenInput');
const pakaiTokenBtn = document.getElementById('pakaiTokenBtn');
const formSekolah = document.getElementById('formSekolah');
const statusMsg = document.getElementById('statusMsg');
const tbody = document.getElementById('tabelSekolah');

function setStatus(teks) {
  statusMsg.textContent = teks;
}

function buatSel(teks) {
  const td = document.createElement('td');
  td.textContent = teks;
  return td;
}

async function muatSekolah() {
  const res = await fetch(API_URL, {
    headers: { Authorization: `Bearer ${tokenAktif}` }
  });
  const hasil = await res.json();

  if (!res.ok) {
    setStatus(`Gagal memuat: ${hasil.error || res.status}`);
    tbody.replaceChildren();
    return;
  }

  tbody.replaceChildren();
  for (const item of hasil.data || []) {
    const tr = document.createElement('tr');
    tr.appendChild(buatSel(String(item.sekolah_id)));
    tr.appendChild(buatSel(String(item.npsn)));
    tr.appendChild(buatSel(String(item.nama_sekolah)));
    tr.appendChild(buatSel(String(item.kapanewon)));
    tr.appendChild(buatSel(String(item.latitude)));
    tr.appendChild(buatSel(String(item.longitude)));
    tbody.appendChild(tr);
  }
  setStatus('Data dimuat');
}

pakaiTokenBtn.addEventListener('click', async () => {
  tokenAktif = tokenInput.value.trim();
  await muatSekolah();
});

formSekolah.addEventListener('submit', async (e) => {
  e.preventDefault();

  const payload = {
    npsn: document.getElementById('npsnInput').value.trim(),
    nama_sekolah: document.getElementById('namaInput').value.trim(),
    kapanewon: document.getElementById('kapanewonInput').value.trim(),
    latitude: document.getElementById('latInput').value.trim(),
    longitude: document.getElementById('lngInput').value.trim(),
  };

  const res = await fetch(API_URL, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Authorization: `Bearer ${tokenAktif}`,
    },
    body: JSON.stringify(payload),
  });

  const hasil = await res.json();
  if (!res.ok) {
    const detail = Array.isArray(hasil.rinci) ? hasil.rinci.join(', ') : (hasil.error || res.status);
    setStatus(`Gagal menyimpan (${res.status}): ${detail}`);
    return;
  }

  formSekolah.reset();
  await muatSekolah();
  setStatus('Data sekolah berhasil ditambahkan');
});