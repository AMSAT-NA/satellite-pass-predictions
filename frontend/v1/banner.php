<?php
// Site banner: renders content/banner.md (Markdown and raw HTML) as a small
// HTML document. The pages embed it in an <iframe>, so whatever the banner
// contains can't break or reach into the page around it.
//
// banner.md is edited directly on the server and never committed (see
// content/banner.md.example). Raw HTML is allowed because only server
// admins can write the file; don't reuse this for anything users submit.
// Links always open in a new tab.

require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/Parsedown.php';

function spp_banner_document($body)
{
	$doc = "<!DOCTYPE html>\n<html><head><meta charset=\"utf-8\"><style>"
		// Same look as satellite-status's banner: plain text on white, no box.
		. 'body{margin:8px 12px;font-family:"Helvetica Neue",Helvetica,Arial,sans-serif;font-size:14px;line-height:1.42857143;color:#333;background:#fff}'
		. 'a{color:#648fff}'
		. '</style></head><body>' . $body
		. '<script>function h(){parent.postMessage({source:"spp-banner",height:document.documentElement.scrollHeight},location.origin)}'
		. 'addEventListener("DOMContentLoaded",h);addEventListener("load",h);</script>'
		. '</body></html>';

	// Balance tags (so an unclosed tag can't swallow the banner) and force
	// every link to open in a new tab.
	libxml_use_internal_errors(true);
	$dom = new DOMDocument();
	$dom->loadHTML('<?xml encoding="utf-8">' . $doc);
	libxml_clear_errors();
	foreach (iterator_to_array($dom->childNodes) as $node)
		if ($node->nodeType === XML_PI_NODE) $dom->removeChild($node);
	foreach ($dom->getElementsByTagName('a') as $a) {
		$a->setAttribute('target', '_blank');
		$rel = array_filter(explode(' ', (string)$a->getAttribute('rel')));
		if (!in_array('noopener', $rel, true)) $rel[] = 'noopener';
		$a->setAttribute('rel', implode(' ', $rel));
	}
	$out = $dom->saveHTML();
	return $out === false ? '' : $out;
}

header('Content-Type: text/html; charset=utf-8');
$empty = "<!DOCTYPE html>\n<html><head><meta charset=\"utf-8\"></head><body></body></html>";
try {
	$md = spp_banner_text();
	if ($md === null) { echo $empty; exit; }
	$html = spp_banner_document((new Parsedown())->text($md));
	echo $html !== '' ? $html : $empty;
} catch (Throwable $e) {
	error_log('banner.php: ' . $e->getMessage());	// never an error on the page
	echo $empty;
}
