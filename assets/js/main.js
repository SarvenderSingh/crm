/**
 * main.js — Safari CRM v4
 * Fixed: sidebar px values, crmFetch FormData, modal wiring
 */

// Sidebar pixel constants (must match CSS)
var SB_OPEN = 260;
var SB_COLL = 72;

// ── Sidebar ─────────────────────────────────────────────────────────
function toggleSidebar() {
  var sb  = document.getElementById('sidebar');
  var mc  = document.getElementById('mainContent');
  var tb  = document.getElementById('topbar');
  var ov  = document.getElementById('mobileOverlay');
  if (!sb) return;

  if (window.innerWidth <= 768) {
    var isOpen = sb.classList.toggle('mobile-open');
    if (ov) { ov.style.display = isOpen ? 'block' : 'none'; }
  } else {
    var isCollapsed = sb.classList.toggle('collapsed');
    var w = (isCollapsed ? SB_COLL : SB_OPEN) + 'px';
    if (mc) mc.style.marginLeft = w;
    if (tb) tb.style.left = w;
    try { localStorage.setItem('sbCol', isCollapsed ? '1' : '0'); } catch(e) {}
  }
}

function closeMobileSidebar() {
  var sb = document.getElementById('sidebar');
  var ov = document.getElementById('mobileOverlay');
  if (sb) sb.classList.remove('mobile-open');
  if (ov) ov.style.display = 'none';
}

document.addEventListener('DOMContentLoaded', function() {
  // Wire toggle button
  var btn = document.getElementById('sidebarToggle');
  if (btn) btn.addEventListener('click', toggleSidebar);

  // Restore collapsed state on desktop
  try {
    if (window.innerWidth > 768 && localStorage.getItem('sbCol') === '1') {
      var sb = document.getElementById('sidebar');
      var mc = document.getElementById('mainContent');
      var tb = document.getElementById('topbar');
      if (sb) sb.classList.add('collapsed');
      if (mc) mc.style.marginLeft = SB_COLL + 'px';
      if (tb) tb.style.left = SB_COLL + 'px';
    }
  } catch(e) {}
});

// ── Modal ────────────────────────────────────────────────────────────
function openModal(id) {
  var el = document.getElementById(id);
  if (el) { el.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
}
function closeModal(id) {
  var el = document.getElementById(id);
  if (el) { el.style.display = 'none'; document.body.style.overflow = ''; }
}
// Close on backdrop click
document.addEventListener('click', function(e) {
  if (e.target && e.target.classList && e.target.classList.contains('modal-backdrop-crm')) {
    e.target.style.display = 'none';
    document.body.style.overflow = '';
  }
});

// ── Toast ────────────────────────────────────────────────────────────
function showToast(msg, type, dur) {
  type = type || 'info';
  dur  = dur  || 3500;
  var c = document.getElementById('toastContainer');
  if (!c) return;
  var icons = { success:'fa-check-circle', danger:'fa-exclamation-circle', info:'fa-info-circle' };
  var t = document.createElement('div');
  t.className = 'crm-toast ' + type;
  t.innerHTML = '<i class="fas ' + (icons[type]||'fa-info-circle') + '"></i><span>' + msg + '</span>';
  c.appendChild(t);
  setTimeout(function() {
    t.style.cssText += 'opacity:0;transform:translateX(20px);transition:all .3s';
    setTimeout(function() { if (t.parentNode) t.parentNode.removeChild(t); }, 320);
  }, dur);
}

// ── AJAX helper ──────────────────────────────────────────────────────
// Works correctly with both FormData and URLSearchParams
async function crmFetch(url, opts) {
  opts = opts || {};
  var headers = { 'X-Requested-With': 'XMLHttpRequest' };
  // DO NOT set Content-Type for FormData — browser sets it with boundary
  if (opts.body && typeof opts.body === 'string') {
    headers['Content-Type'] = 'application/x-www-form-urlencoded';
  }
  var req = { method: 'POST', headers: headers, body: opts.body || null };
  try {
    var r    = await fetch(url, req);
    var text = await r.text();
    // Strip any PHP warnings/notices before JSON
    var start = text.indexOf('{');
    if (start > 0) text = text.slice(start);
    try {
      return JSON.parse(text);
    } catch(pe) {
      console.error('Non-JSON from ' + url + ':', text.substring(0, 500));
      return { success: false, message: 'Server error — check PHP error log' };
    }
  } catch(ne) {
    console.error('Network error calling ' + url, ne);
    showToast('Network error. Is the server running?', 'danger');
    return { success: false, message: String(ne) };
  }
}

// ── Utilities ────────────────────────────────────────────────────────
function crmConfirm(msg) { return window.confirm(msg); }

function esc(s) {
  return String(s == null ? '' : s)
    .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function statusBadge(status) {
  var map = {
    'Generated':'badge-generated','Contacted':'badge-contacted','Interested':'badge-interested',
    'Not Interested':'badge-not-interested','Converted':'badge-converted','Duplicate':'badge-duplicate',
    'Query':'badge-query','Confirmed':'badge-confirmed','Pending':'badge-pending',
    'Cancelled':'badge-cancelled','Active':'badge-active','Inactive':'badge-inactive'
  };
  return '<span class="badge-crm ' + (map[status]||'badge-generated') + '">' + esc(status) + '</span>';
}

function timeAgo(ds) {
  if (!ds) return '—';
  var sec = Math.floor((Date.now() - new Date(ds).getTime()) / 1000);
  if (sec < 60)     return 'Just now';
  if (sec < 3600)   return Math.floor(sec/60)   + 'm ago';
  if (sec < 86400)  return Math.floor(sec/3600)  + 'h ago';
  if (sec < 604800) return Math.floor(sec/86400) + 'd ago';
  return new Date(ds).toLocaleDateString('en-IN', {day:'numeric',month:'short',year:'numeric'});
}

function downloadBlob(content, filename, type) {
  var blob = new Blob([content], { type: type });
  var url  = URL.createObjectURL(blob);
  var a    = document.createElement('a');
  a.href = url; a.download = filename;
  document.body.appendChild(a); a.click();
  setTimeout(function() { document.body.removeChild(a); URL.revokeObjectURL(url); }, 150);
}

function exportTableCSV(tableId, filename) {
  var tbl = document.getElementById(tableId);
  if (!tbl) { showToast('Table not found', 'danger'); return; }
  var csv = '';
  tbl.querySelectorAll('tr').forEach(function(row) {
    var cells = Array.from(row.querySelectorAll('th,td')).map(function(c) {
      return '"' + c.innerText.replace(/"/g,'""').replace(/\n/g,' ') + '"';
    });
    csv += cells.join(',') + '\r\n';
  });
  downloadBlob('\uFEFF' + csv, filename || 'export.csv', 'text/csv;charset=utf-8;');
  showToast('Exported!', 'success');
}

function previewCSV(inputId, previewId) {
  var inp = document.getElementById(inputId);
  if (!inp || !inp.files[0]) return;
  var reader = new FileReader();
  reader.onload = function(e) {
    var lines = e.target.result.split('\n').filter(function(l){return l.trim();}).slice(0,6);
    var prev  = document.getElementById(previewId);
    if (!prev) return;
    prev.innerHTML = '<p style="font-size:12px;color:#888;margin-bottom:8px;">Preview (first 5 rows):</p>'
      + '<div class="crm-table-wrap"><table class="crm-table">'
      + lines.map(function(l,i){
          return '<tr>'+l.split(',').map(function(c){
            return i===0?'<th>'+c.trim()+'</th>':'<td>'+c.trim()+'</td>';
          }).join('')+'</tr>';
        }).join('')
      + '</table></div>';
  };
  reader.readAsText(inp.files[0]);
}

function toggleFilters(panelId) {
  var p = document.getElementById(panelId || 'filtersPanel');
  if (p) p.classList.toggle('open');
}




// ── Avatar Helper ────────────────────────────────────────────────────
function avatarHtml(name, size) {
  size = size || 30;
  if (!name || typeof name !== 'string') return '';
  
  // Get initials
  var initials = name
    .split(' ')
    .map(function(n) { return n[0]; })
    .join('')
    .toUpperCase()
    .slice(0, 2);
  
  // Color palette
  var colors = ['#FF6B6B', '#4ECDC4', '#45B7D1', '#96CEB4', '#FFEAA7', '#DDA15E', '#C9ADA7'];
  
  // Consistent color based on name hash
  var hash = 0;
  for (var i = 0; i < name.length; i++) {
    hash = name.charCodeAt(i) + ((hash << 5) - hash);
  }
  var bgColor = colors[Math.abs(hash) % colors.length];
  
  return '<div style="width:' + size + 'px;height:' + size + 'px;border-radius:50%;background:' + bgColor + ';color:white;display:flex;align-items:center;justify-content:center;font-weight:bold;font-size:' + (size / 2.5) + 'px;flex-shrink:0;">' + initials + '</div>';
}