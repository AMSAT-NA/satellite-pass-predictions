<?php
header('Content-Type: text/plain; charset=utf-8');
echo <<<TXT
AMSAT satellite pass predictions API, v1

  passes.php?objects                              satellite names and NORAD numbers
  passes.php?object=ISS&location=FN42             next 10 passes over a Maidenhead grid square
  passes.php?object=ISS&lat=42.36&lon=-71.06      next 10 passes over a point (longitude east-positive)
      optional: &alt=<metres>  &count=1..50
  track.php?object=ISS                            ground track for the next 180 minutes
      optional: &minutes=1..1800
  health.php                                      engine and data status

Documentation: https://github.com/AMSAT-NA/satellite-pass-predictions/blob/main/docs/api.md
Suggestions to webmaster@amsat.org

TXT;
