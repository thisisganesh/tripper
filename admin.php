<?php
// Handle POST request to save JSON directly to root/json/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input || empty($input['id'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Trip ID is required.']);
        exit;
    }

    // Sanitize ID for filename
    $safeId = preg_replace('/[^a-z0-9_-]/', '', strtolower($input['id']));
    if (empty($safeId)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid Trip ID.']);
        exit;
    }

    $input['id'] = $safeId;
    $jsonDir = __DIR__ . '/json';

    if (!is_dir($jsonDir)) {
        mkdir($jsonDir, 0755, true);
    }

    $filename = $safeId . '.json';
    $filepath = $jsonDir . '/' . $filename;

    // 1. Save the individual trip JSON
    $saved = file_put_contents(
        $filepath,
        json_encode($input, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );

    if ($saved === false) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to write file. Check folder permissions on /json/.']);
        exit;
    }

    // 2. Update json/trips.json if not already listed
    $tripsFile = $jsonDir . '/trips.json';
    $tripsList = [];
    if (file_exists($tripsFile)) {
        $tripsList = json_decode(file_get_contents($tripsFile), true) ?: [];
    }

    if (!in_array($filename, $tripsList)) {
        $tripsList[] = $filename;
        file_put_contents(
            $tripsFile,
            json_encode($tripsList, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }

    echo json_encode(['status' => 'success', 'message' => "Saved json/{$filename} and updated json/trips.json"]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trip JSON Generator</title>
    <style>
        :root {
            --bg: #0f172a;
            --card: #1e293b;
            --border: #334155;
            --text: #f8fafc;
            --muted: #94a3b8;
            --accent: #38bdf8;
            --accent-hover: #0284c7;
            --danger: #ef4444;
            --success: #22c55e;
        }
        * { box-sizing: border-box; font-family: system-ui, -apple-system, sans-serif; }
        body { background: var(--bg); color: var(--text); margin: 0; padding: 2rem; line-height: 1.5; }
        .container { max-width: 1100px; margin: 0 auto; display: grid; grid-template-columns: 1.4fr 1fr; gap: 2rem; }
        @media (max-width: 900px) { .container { grid-template-columns: 1fr; } }
        h1, h2, h3 { margin-top: 0; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 10px; padding: 1.5rem; margin-bottom: 1.5rem; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; }
        .grid-4 { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 0.75rem; }
        label { display: block; font-size: 0.85rem; color: var(--muted); margin-bottom: 0.3rem; }
        input, select, textarea {
            width: 100%; background: var(--bg); border: 1px solid var(--border);
            color: var(--text); padding: 0.6rem; border-radius: 6px; font-size: 0.95rem;
        }
        input[type="color"] { padding: 0.2rem; height: 38px; cursor: pointer; }
        input[type="checkbox"] { width: auto; transform: scale(1.2); margin-right: 0.5rem; }
        textarea { resize: vertical; min-height: 60px; }
        .btn {
            background: var(--accent); color: #0f172a; border: none; padding: 0.6rem 1rem;
            border-radius: 6px; font-weight: 600; cursor: pointer; font-size: 0.9rem;
        }
        .btn:hover { background: var(--accent-hover); color: #fff; }
        .btn-sm { padding: 0.35rem 0.7rem; font-size: 0.8rem; }
        .btn-danger { background: var(--danger); color: #fff; }
        .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--text); }
        .repeater-item {
            background: rgba(15, 23, 42, 0.6); border: 1px solid var(--border);
            padding: 1rem; border-radius: 8px; margin-bottom: 1rem; position: relative;
        }
        .repeater-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; }
        .sticky-preview { position: sticky; top: 2rem; }
        pre {
            background: #090d16; border: 1px solid var(--border); padding: 1rem;
            border-radius: 8px; overflow-x: auto; max-height: 65vh; font-size: 0.82rem; color: #a5f3fc;
        }
        .actions { display: flex; gap: 0.75rem; flex-wrap: wrap; margin-bottom: 1rem; }
        #status-msg { padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem; display: none; font-weight: 500; }
        .status-ok { background: rgba(34, 197, 94, 0.15); border: 1px solid var(--success); color: var(--success); }
        .status-err { background: rgba(239, 68, 68, 0.15); border: 1px solid var(--danger); color: var(--danger); }
        .toolbar { display: flex; justify-content: space-between; align-items: center; max-width: 1100px; margin: 0 auto 1.5rem; }
    </style>
</head>
<body>

<div class="toolbar">
    <div>
        <h1>🏍️ Trip JSON Admin</h1>
        <p style="color: var(--muted); margin: 0;">Generates trip JSON and saves directly to <code>root/json/</code></p>
    </div>
    <div style="display: flex; gap: 0.5rem; align-items: center;">
        <select id="load-existing" style="width: 200px;">
            <option value="">Load existing JSON...</option>
            <option value="_template.json">_template.json</option>
        </select>
        <button class="btn btn-outline" onclick="loadSelectedJson()">Load</button>
    </div>
</div>

<div class="container">
    <!-- FORM COLUMN -->
    <div>
        <!-- 1. BASIC INFO -->
        <div class="card">
            <h2>1. Basic Details</h2>
            <div class="grid-3">
                <div>
                    <label>Trip ID (filename) *</label>
                    <input type="text" id="id" placeholder="e.g. spiti" oninput="updatePreview()">
                </div>
                <div>
                    <label>Emoji</label>
                    <input type="text" id="emoji" placeholder="🏔️" oninput="updatePreview()">
                </div>
                <div>
                    <label>Bike</label>
                    <input type="text" id="bike" placeholder="Gixxer 250" oninput="updatePreview()">
                </div>
            </div>
            <div class="grid-2" style="margin-top: 1rem;">
                <div>
                    <label>Title *</label>
                    <input type="text" id="title" placeholder="Kalyan to Spiti Valley" oninput="updatePreview()">
                </div>
                <div>
                    <label>Subtitle</label>
                    <input type="text" id="subtitle" placeholder="Shimla in, Manali out" oninput="updatePreview()">
                </div>
            </div>
            <div class="grid-2" style="margin-top: 1rem;">
                <div>
                    <label>Season</label>
                    <input type="text" id="season" placeholder="Best June to September" oninput="updatePreview()">
                </div>
                <div>
                    <label>Theme Colors (Primary, Secondary, Dark)</label>
                    <div class="grid-3">
                        <input type="color" id="color1" value="#4aa3df" oninput="updatePreview()">
                        <input type="color" id="color2" value="#2f6fb2" oninput="updatePreview()">
                        <input type="color" id="color3" value="#1b2a5c" oninput="updatePreview()">
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. MAP WAYPOINTS -->
        <div class="card">
            <div class="repeater-header">
                <h2>2. Map Waypoints</h2>
                <button class="btn btn-sm" onclick="addMapPoint()">+ Add Waypoint</button>
            </div>
            <div id="map-list"></div>
        </div>

        <!-- 3. ITINERARY DAYS -->
        <div class="card">
            <div class="repeater-header">
                <h2>3. Itinerary Days</h2>
                <button class="btn btn-sm" onclick="addDay()">+ Add Day</button>
            </div>
            <div id="days-list"></div>
        </div>

        <!-- 4. BUDGET -->
        <div class="card">
            <div class="repeater-header">
                <h2>4. Budget</h2>
                <button class="btn btn-sm" onclick="addBudget()">+ Add Category</button>
            </div>
            <div id="budget-list"></div>
            <div style="margin-top: 1rem;">
                <label>Budget Note</label>
                <input type="text" id="budget_note" placeholder="Estimates per rider." oninput="updatePreview()">
            </div>
        </div>

        <!-- 5. GEAR -->
        <div class="card">
            <div class="repeater-header">
                <h2>5. Gear & Packing</h2>
                <button class="btn btn-sm" onclick="addGear()">+ Add Gear Section</button>
            </div>
            <div id="gear-list"></div>
        </div>
    </div>

    <!-- PREVIEW & SAVE COLUMN -->
    <div>
        <div class="card sticky-preview">
            <h2>Live JSON & Save</h2>
            <div id="status-msg"></div>
            <div class="actions">
                <button class="btn" onclick="saveToServer()">💾 Save to root/json/</button>
                <button class="btn btn-outline" onclick="downloadJson()">⬇️ Download .json</button>
                <button class="btn btn-outline" onclick="copyJson()">📋 Copy</button>
            </div>
            <pre id="json-preview"></pre>
        </div>
    </div>
</div>

<script>
// Populate dropdown from json/trips.json
fetch('json/trips.json')
    .then(r => r.json())
    .then(files => {
        const sel = document.getElementById('load-existing');
        files.forEach(f => {
            const opt = document.createElement('option');
            opt.value = f;
            opt.textContent = f;
            sel.appendChild(opt);
        });
    }).catch(() => {});

function addMapPoint(data = {}) {
    const div = document.createElement('div');
    div.className = 'repeater-item map-item';
    div.innerHTML = `
        <div class="grid-4">
            <div><label>Place Name</label><input type="text" class="m-name" value="${data.name || ''}" placeholder="Kalyan" oninput="updatePreview()"></div>
            <div><label>Lat</label><input type="number" step="any" class="m-lat" value="${data.lat ?? ''}" placeholder="19.24" oninput="updatePreview()"></div>
            <div><label>Lng</label><input type="number" step="any" class="m-lng" value="${data.lng ?? ''}" placeholder="73.13" oninput="updatePreview()"></div>
            <div>
                <label>Leg</label>
                <select class="m-leg" onchange="updatePreview()">
                    <option value="out" ${data.leg === 'out' ? 'selected' : ''}>out</option>
                    <option value="back" ${data.leg === 'back' ? 'selected' : ''}>back</option>
                </select>
            </div>
        </div>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:0.6rem;">
            <label style="margin:0; cursor:pointer;">
                <input type="checkbox" class="m-minor" ${data.minor ? 'checked' : ''} onchange="updatePreview()"> Minor stop (smaller map dot)
            </label>
            <button class="btn btn-danger btn-sm" onclick="this.closest('.repeater-item').remove(); updatePreview();">Remove</button>
        </div>
    `;
    document.getElementById('map-list').appendChild(div);
    updatePreview();
}

function addDay(data = {}) {
    const div = document.createElement('div');
    div.className = 'repeater-item day-item';
    const dayNum = document.querySelectorAll('.day-item').length + 1;
    div.innerHTML = `
        <div class="repeater-header">
            <strong>Day ${dayNum}</strong>
            <button class="btn btn-danger btn-sm" onclick="this.closest('.repeater-item').remove(); updatePreview();">Remove Day</button>
        </div>
        <div class="grid-2">
            <div><label>Title</label><input type="text" class="d-title" value="${data.title || ''}" placeholder="Kalyan to Navsari" oninput="updatePreview()"></div>
            <div><label>Route</label><input type="text" class="d-route" value="${data.route || ''}" placeholder="NH 48 · Vapi · Navsari" oninput="updatePreview()"></div>
        </div>
        <div class="grid-4" style="margin-top:0.75rem;">
            <div><label>KM</label><input type="number" class="d-km" value="${data.km ?? ''}" oninput="updatePreview()"></div>
            <div><label>Hours</label><input type="number" step="any" class="d-hours" value="${data.hours ?? ''}" oninput="updatePreview()"></div>
            <div><label>Stay Cost (₹)</label><input type="number" class="d-stay_cost" value="${data.stay_cost ?? ''}" oninput="updatePreview()"></div>
            <div><label>Total Spend (₹ opt.)</label><input type="number" class="d-spend" value="${data.spend ?? ''}" oninput="updatePreview()"></div>
        </div>
        <div style="margin-top:0.75rem;">
            <label>Stay Location / Hotel</label>
            <input type="text" class="d-stay" value="${data.stay || ''}" placeholder="Budget hotel near station" oninput="updatePreview()">
        </div>
        <div class="grid-2" style="margin-top:0.75rem;">
            <div>
                <label>Tips (one per line)</label>
                <textarea class="d-tips" placeholder="Start early&#10;Fill fuel before ghat" oninput="updatePreview()">${(data.tips || []).join('\n')}</textarea>
            </div>
            <div>
                <label>Spots / Notes (one per line)</label>
                <textarea class="d-spots" placeholder="Sunset point&#10;Lake walk" oninput="updatePreview()">${(data.spots || []).join('\n')}</textarea>
            </div>
        </div>
    `;
    document.getElementById('days-list').appendChild(div);
    updatePreview();
}

function addBudget(data = {}) {
    const div = document.createElement('div');
    div.className = 'repeater-item budget-item';
    div.innerHTML = `
        <div class="grid-4" style="align-items:end;">
            <div><label>Category</label><input type="text" class="b-label" value="${data.label || ''}" placeholder="Fuel" oninput="updatePreview()"></div>
            <div><label>Min (₹)</label><input type="number" class="b-min" value="${data.min ?? ''}" oninput="updatePreview()"></div>
            <div><label>Max (₹)</label><input type="number" class="b-max" value="${data.max ?? ''}" oninput="updatePreview()"></div>
            <div><button class="btn btn-danger btn-sm" style="width:100%;" onclick="this.closest('.repeater-item').remove(); updatePreview();">Remove</button></div>
        </div>
    `;
    document.getElementById('budget-list').appendChild(div);
    updatePreview();
}

function addGear(data = {}) {
    const div = document.createElement('div');
    div.className = 'repeater-item gear-item';
    div.innerHTML = `
        <div class="repeater-header">
            <input type="text" class="g-title" value="${data.title || ''}" placeholder="📄 Documents" style="width:70%;" oninput="updatePreview()">
            <button class="btn btn-danger btn-sm" onclick="this.closest('.repeater-item').remove(); updatePreview();">Remove</button>
        </div>
        <label>Items (one per line)</label>
        <textarea class="g-items" placeholder="Driving licence&#10;RC&#10;Insurance" oninput="updatePreview()">${(data.items || []).join('\n')}</textarea>
    `;
    document.getElementById('gear-list').appendChild(div);
    updatePreview();
}

function buildJsonObject() {
    const obj = {
        id: document.getElementById('id').value.trim().toLowerCase().replace(/[^a-z0-9_-]/g, ''),
        title: document.getElementById('title').value.trim(),
        subtitle: document.getElementById('subtitle').value.trim(),
        emoji: document.getElementById('emoji').value.trim(),
        colors: [
            document.getElementById('color1').value,
            document.getElementById('color2').value,
            document.getElementById('color3').value
        ],
        season: document.getElementById('season').value.trim(),
        bike: document.getElementById('bike').value.trim(),
        map: [],
        days: [],
        budget: [],
        budget_note: document.getElementById('budget_note').value.trim(),
        gear: []
    };

    document.querySelectorAll('.map-item').forEach(el => {
        const point = {
            name: el.querySelector('.m-name').value.trim(),
            lat: parseFloat(el.querySelector('.m-lat').value) || 0,
            lng: parseFloat(el.querySelector('.m-lng').value) || 0,
            leg: el.querySelector('.m-leg').value
        };
        if (el.querySelector('.m-minor').checked) point.minor = true;
        if (point.name) obj.map.push(point);
    });

    document.querySelectorAll('.day-item').forEach(el => {
        const day = {
            title: el.querySelector('.d-title').value.trim(),
            route: el.querySelector('.d-route').value.trim(),
            km: parseFloat(el.querySelector('.d-km').value) || 0,
            hours: parseFloat(el.querySelector('.d-hours').value) || 0
        };
        const stayCost = el.querySelector('.d-stay_cost').value;
        const stay = el.querySelector('.d-stay').value.trim();
        const spend = el.querySelector('.d-spend').value;

        if (stayCost !== '') day.stay_cost = parseFloat(stayCost);
        if (stay !== '') day.stay = stay;
        if (spend !== '') day.spend = parseFloat(spend);

        day.tips = el.querySelector('.d-tips').value.split('\n').map(s => s.trim()).filter(Boolean);
        day.spots = el.querySelector('.d-spots').value.split('\n').map(s => s.trim()).filter(Boolean);
        obj.days.push(day);
    });

    document.querySelectorAll('.budget-item').forEach(el => {
        const label = el.querySelector('.b-label').value.trim();
        if (label) {
            obj.budget.push({
                label,
                min: parseFloat(el.querySelector('.b-min').value) || 0,
                max: parseFloat(el.querySelector('.b-max').value) || 0
            });
        }
    });

    document.querySelectorAll('.gear-item').forEach(el => {
        const title = el.querySelector('.g-title').value.trim();
        const items = el.querySelector('.g-items').value.split('\n').map(s => s.trim()).filter(Boolean);
        if (title) obj.gear.push({ title, items });
    });

    return obj;
}

function updatePreview() {
    const jsonStr = JSON.stringify(buildJsonObject(), null, 2);
    document.getElementById('json-preview').textContent = jsonStr;
}

function showStatus(msg, isError = false) {
    const el = document.getElementById('status-msg');
    el.textContent = msg;
    el.className = isError ? 'status-err' : 'status-ok';
    el.style.display = 'block';
}

async function saveToServer() {
    const payload = buildJsonObject();
    if (!payload.id) {
        showStatus('Please enter a Trip ID before saving.', true);
        return;
    }

    try {
        const res = await fetch('admin.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json();
        if (res.ok && data.status === 'success') {
            showStatus('✅ ' + data.message, false);
        } else {
            showStatus('❌ ' + (data.message || 'Server error'), true);
        }
    } catch (e) {
        showStatus('❌ Could not reach PHP backend. Use Download .json if running without PHP.', true);
    }
}

function downloadJson() {
    const payload = buildJsonObject();
    const filename = (payload.id || 'trip') + '.json';
    const blob = new Blob([JSON.stringify(payload, null, 2)], { type: 'application/json' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = filename;
    a.click();
}

function copyJson() {
    navigator.clipboard.writeText(document.getElementById('json-preview').textContent);
    showStatus('📋 Copied JSON to clipboard!', false);
}

async function loadSelectedJson() {
    const file = document.getElementById('load-existing').value;
    if (!file) return;
    try {
        const res = await fetch('json/' + file);
        const data = await res.json();

        document.getElementById('id').value = data.id || '';
        document.getElementById('title').value = data.title || '';
        document.getElementById('subtitle').value = data.subtitle || '';
        document.getElementById('emoji').value = data.emoji || '';
        document.getElementById('season').value = data.season || '';
        document.getElementById('bike').value = data.bike || '';
        document.getElementById('budget_note').value = data.budget_note || '';
        if (data.colors) {
            document.getElementById('color1').value = data.colors[0] || '#4aa3df';
            document.getElementById('color2').value = data.colors[1] || '#2f6fb2';
            document.getElementById('color3').value = data.colors[2] || '#1b2a5c';
        }

        document.getElementById('map-list').innerHTML = '';
        (data.map || []).forEach(addMapPoint);

        document.getElementById('days-list').innerHTML = '';
        (data.days || []).forEach(addDay);

        document.getElementById('budget-list').innerHTML = '';
        (data.budget || []).forEach(addBudget);

        document.getElementById('gear-list').innerHTML = '';
        (data.gear || []).forEach(addGear);

        updatePreview();
        showStatus(`Loaded json/${file}`, false);
    } catch (e) {
        showStatus(`Failed to load json/${file}`, true);
    }
}

// Initialize with one blank entry in each section
addMapPoint({ leg: 'out' });
addDay();
addBudget({ label: 'Fuel' });
addGear({ title: '📄 Documents' });
</script>
</body>
</html>