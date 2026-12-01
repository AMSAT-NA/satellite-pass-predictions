// Pass prediction form: grid square to latitude/longitude, and input checks.
// The form uses magnitudes plus North/South and West/East selectors
// (" " = North / West, "-" = South / East).

// Centre of a Maidenhead square (2, 4 or 6 characters).
function gridToLatLon(grid) {
	grid = (grid || '').trim().toUpperCase();
	if (!/^[A-R]{2}(\d{2}([A-X]{2})?)?$/.test(grid)) return null;
	var lon = -180 + (grid.charCodeAt(0) - 65) * 20, lat = -90 + (grid.charCodeAt(1) - 65) * 10;
	var w = 20, h = 10;
	if (grid.length >= 4) { lon += +grid[2] * 2; lat += +grid[3]; w = 2; h = 1; }
	if (grid.length >= 6) { lon += (grid.charCodeAt(4) - 65) * 5 / 60; lat += (grid.charCodeAt(5) - 65) * 2.5 / 60; w = 5 / 60; h = 2.5 / 60; }
	return { lat: lat + h / 2, lon: lon + w / 2 };
}

function loc2deg(oF) {
	var p = gridToLatLon(oF.loc.value);
	if (!p) { alert(SPP_MSG.posBad); return false; }
	oF.lat.value = Math.abs(p.lat).toFixed(4);
	oF.latdir.value = p.lat < 0 ? '-' : ' ';
	oF.lng.value = Math.abs(p.lon).toFixed(4);
	oF.longdir.value = p.lon > 0 ? '-' : ' ';	// east is "-"
	return true;
}

function checkLatLon(oF) {
	if (oF.ele.value === '') oF.ele.value = 0;
	var lat = parseFloat(oF.lat.value), lng = parseFloat(oF.lng.value);
	if (oF.loc.value !== '' && (!lat || !lng)) {
		alert(SPP_MSG.posInvalid);
		if (!loc2deg(oF)) return false;
	}
	var bad = !/^[+-]?\d+(\.\d+)?$/.test(oF.lat.value) || !/^[+-]?\d+(\.\d+)?$/.test(oF.lng.value);
	if (bad) { alert(SPP_MSG.posBad); return false; }
	var ele = parseInt(oF.ele.value, 10);
	if (isNaN(ele) || ele > 8840 || ele < -396) { alert(SPP_MSG.badEle); return false; }
	return true;
}
