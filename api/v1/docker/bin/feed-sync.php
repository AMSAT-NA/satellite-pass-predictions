<?php
// Scheduled sync of the satellite list and Keplerian elements from the AMSAT
// GP feed (GPDATA_FEED_URL). Run at container start and by supercronic (see
// ../crontab); also by hand:
//
//   docker compose exec api php /opt/satellite-pass-predictions/bin/feed-sync.php
//
// Lives outside the web root. Prints one JSON line for `docker logs`.
// Exit codes: 0 ok, 2 aborted (feed unusable; current files kept).

if (PHP_SAPI !== 'cli') {
	http_response_code(404);
	exit;
}

// In the repo this is api/v1/docker/bin/; in the image the job is in /opt
// and the API in the web root.
$lib = is_dir(__DIR__ . '/../../lib') ? __DIR__ . '/../../lib' : '/var/www/html/api/v1/lib';
require_once $lib . '/gpfeed.php';

$result = spp_feed_sync();
echo json_encode(array('feed_sync' => $result), JSON_UNESCAPED_SLASHES), "\n";
exit($result['status'] === 'ok' ? 0 : 2);
