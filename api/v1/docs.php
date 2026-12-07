<?php
// GET /api/v1/docs.php
// Swagger UI for openapi.php, loaded from the swagger-ui-dist package on
// unpkg (Apache-2.0; not copied into this repository).
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>AMSAT Satellite Pass Predictions API: Swagger UI</title>
<link rel="icon" href="/favicon.ico">
<link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5/swagger-ui.css">
<style>
	body { margin: 0; }
	.topbar { display: none; }
	nav.links { padding: 10px 20px; border-bottom: 1px solid #ccc; background: #eef; font: 14px Verdana, Arial, sans-serif; }
	nav.links a { color: #191970; margin-right: 18px; }
</style>
</head>
<body>
<nav class="links">
	<a href="./overview.php">API overview</a>
	<a href="./overview.php#usage">Usage guidelines</a>
	<a href="/">Pass predictions</a>
	<a href="https://github.com/AMSAT-NA/satellite-pass-predictions/blob/main/ACKNOWLEDGMENTS.md">Acknowledgments</a>
</nav>
<div id="swagger-ui"></div>
<script src="https://unpkg.com/swagger-ui-dist@5/swagger-ui-bundle.js"></script>
<script>
window.addEventListener('load', function () {
	SwaggerUIBundle({
		url: './openapi.php',
		dom_id: '#swagger-ui',
		deepLinking: true,
		docExpansion: 'list',
		defaultModelsExpandDepth: 1,
		supportedSubmitMethods: ['get']
	});
});
</script>
</body>
</html>
