
const fs = require("fs");
const path = require("path");

const BASE_URL = "https://thisisganesh.github.io/tripper";
const ROOT = path.join(__dirname, "..");

const tripFiles = JSON.parse(
  fs.readFileSync(path.join(ROOT, "trips/trips.json"), "utf8")
);

const outputDir = path.join(ROOT, "share");

fs.mkdirSync(outputDir, { recursive: true });

function escapeHtml(value = "") {
  return String(value).replace(/[&<>"']/g, c => ({
    "&": "&amp;",
    "<": "&lt;",
    ">": "&gt;",
    '"': "&quot;",
    "'": "&#39;"
  })[c]);
}

for (const file of tripFiles) {
  const trip = JSON.parse(
    fs.readFileSync(path.join(ROOT, "trips", file), "utf8")
  );

  const id = trip.id;
  if (!id) continue;

  const title = trip.title || "Road trip";
  const description = [
    trip.subtitle,
    `${(trip.days || []).length} day road trip`,
    trip.bike
  ].filter(Boolean).join(" · ");

  const image = trip.image
    ? `${BASE_URL}/${trip.image.replace(/^\/+/, "")}`
    : `${BASE_URL}/images/up.png`;

  const shareUrl = `${BASE_URL}/share/${encodeURIComponent(id)}/`;
  const appUrl = `${BASE_URL}/#${encodeURIComponent(id)}`;

  const html = `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>${escapeHtml(title)} | Tripper</title>

<meta name="description" content="${escapeHtml(description)}">

<meta property="og:type" content="website">
<meta property="og:site_name" content="Tripper">
<meta property="og:title" content="${escapeHtml(title)}">
<meta property="og:description" content="${escapeHtml(description)}">
<meta property="og:image" content="${escapeHtml(image)}">
<meta property="og:image:alt" content="${escapeHtml(title)}">
<meta property="og:url" content="${escapeHtml(shareUrl)}">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="${escapeHtml(title)}">
<meta name="twitter:description" content="${escapeHtml(description)}">
<meta name="twitter:image" content="${escapeHtml(image)}">

<link rel="canonical" href="${escapeHtml(shareUrl)}">

<meta http-equiv="refresh" content="0;url=${escapeHtml(appUrl)}">
<script>
  window.location.replace(${JSON.stringify(appUrl)});
</script>
</head>
<body>
  <p>Opening <a href="${escapeHtml(appUrl)}">${escapeHtml(title)}</a>...</p>
</body>
</html>`;

  const dir = path.join(outputDir, id);
  fs.mkdirSync(dir, { recursive: true });

  fs.writeFileSync(path.join(dir, "index.html"), html);

  console.log("Generated:", `share/${id}/`);
}

console.log("All share pages generated.");
