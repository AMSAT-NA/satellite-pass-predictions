// Tracking map: draws the ground track, the observer (QTH) and the
// satellite's current position on the 720 x 360 map (2 px per degree).
// Data comes from SPP_TRACK, written by satloc.php:
//   points: [{t: unix seconds, x, y}], qth: {x, y} or null, serverTime: ms
(function () {
	var d = window.SPP_TRACK;
	if (!d || !d.points || !d.points.length) return;
	var map = document.getElementById('map');
	// Clock offset to the server, so a wrong PC clock doesn't move the satellite (KB5MU, 2010).
	var offset = Date.now() - d.serverTime;

	function mark(cls, x, y, html) {
		var el = document.createElement('div');
		el.className = cls;
		el.style.left = x + 'px';
		el.style.top = y + 'px';
		el.innerHTML = html;
		map.appendChild(el);
		return el;
	}

	for (var i = 0; i < d.points.length; i += 10)
		mark('dot', d.points[i].x, d.points[i].y, '&#x2022;');

	if (d.qth)
		mark('qth', d.qth.x, d.qth.y, '<span class="sym">&#x25D8;</span><span class="label">QTH</span>');

	var sat = mark('sat', d.points[0].x, d.points[0].y, '');
	sat.textContent = d.satellite;

	function hemi(v, pos, neg) { return Math.abs(v).toFixed(1) + '°' + (v < 0 ? neg : pos); }

	function tick() {
		var now = Date.now() - offset;
		var last = d.points[d.points.length - 1];
		if (now > last.t * 1000) { location.reload(); return; }	// track used up: fetch the next 3 hours
		var p = d.points[0];
		for (var i = 0; i < d.points.length && d.points[i].t * 1000 <= now; i++) p = d.points[i];
		sat.style.left = p.x + 'px';
		sat.style.top = p.y + 'px';
		document.getElementById('curTime').textContent = new Date(now).toUTCString();
		document.getElementById('pos').textContent =
			hemi((181 - p.y) / 2, 'N', 'S') + ' ' + hemi((p.x - 361) / 2, 'E', 'W');
	}
	tick();
	setInterval(tick, 1000);
})();
