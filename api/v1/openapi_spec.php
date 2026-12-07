<?php
// Source of the OpenAPI document. Never served (see docker/apache.conf).
//
// api/v1/openapi.json is generated from this file by swagger-php and
// committed; openapi.php serves it, docs.php shows it in Swagger UI, and
// index.php lists its endpoints. Don't edit openapi.json by hand: change
// this file and run `composer openapi`. CI fails if the two differ. Why:
// docs/agents/api-docs-convention.md.

declare(strict_types=1);

use OpenApi\Attributes as OA;

require_once __DIR__ . '/lib/version.php';

#[OA\OpenApi(
	info: new OA\Info(
		title: 'AMSAT Satellite Pass Predictions API',
		description: 'Public API for amateur satellite pass predictions and ground tracks, computed by KD2BD\'s PREDICT '
			. 'from AMSAT\'s orbital elements (refreshed twice a day). Predictions are for planning contacts, not precise '
			. 'scientific analysis. Before building on it, read the usage guidelines (linked as Terms of Service): identify '
			. 'your client with a descriptive User-Agent, and cache results rather than polling.',
		termsOfService: 'https://predict.amsat.org/api/v1/overview.php#usage',
		contact: new OA\Contact(
			name: 'AMSAT IT',
			url: 'https://github.com/AMSAT-NA/satellite-pass-predictions/issues',
			email: 'webmaster@amsat.org'
		),
		license: new OA\License(
			name: 'GPL-2.0-or-later',
			url: 'https://github.com/AMSAT-NA/satellite-pass-predictions/blob/main/LICENSE'
		),
		version: API_VERSION
	),
	servers: [
		new OA\Server(url: '/api/v1', description: 'Current host'),
	],
	tags: [
		new OA\Tag(name: 'Predictions', description: 'Satellite list, pass predictions and ground tracks'),
		new OA\Tag(name: 'Metadata', description: 'API metadata and health endpoints'),
	]
)]
#[OA\Schema(
	schema: 'SatelliteList',
	description: 'Satellite name to NORAD catalog number. Use the names as `object`.',
	type: 'object',
	additionalProperties: new OA\AdditionalProperties(type: 'integer'),
	example: ['ISS' => 25544, 'SO-50' => 27607]
)]
#[OA\Schema(
	schema: 'Pass',
	required: ['AOS_time', 'pass_duration', 'AOS_azimuth', 'max_elevation', 'max_elev_azimuth', 'LOS_azimuth', 'LOS_time'],
	properties: [
		new OA\Property(property: 'AOS_time', description: 'Acquisition of signal: the satellite rises above the horizon (UTC).', type: 'string', format: 'date-time', example: '2026-11-29T14:05:00Z'),
		new OA\Property(property: 'pass_duration', description: 'ISO 8601 duration from AOS to LOS.', type: 'string', example: 'PT00H10M24S'),
		new OA\Property(property: 'AOS_azimuth', description: 'Azimuth at AOS, degrees.', type: 'integer', example: 212),
		new OA\Property(property: 'max_elevation', description: 'Highest elevation during the pass, degrees.', type: 'integer', example: 38),
		new OA\Property(property: 'max_elev_azimuth', description: 'Azimuth at the highest elevation, degrees.', type: 'integer', example: 140),
		new OA\Property(property: 'LOS_azimuth', description: 'Azimuth at loss of signal, degrees.', type: 'integer', example: 61),
		new OA\Property(property: 'LOS_time', description: 'Loss of signal: the satellite sets (UTC). Added in 2026; equals AOS_time + pass_duration.', type: 'string', format: 'date-time', example: '2026-11-29T14:15:24Z'),
	],
	type: 'object'
)]
#[OA\Schema(
	schema: 'Track',
	required: ['object', 'norad', 'points'],
	properties: [
		new OA\Property(property: 'object', type: 'string', example: 'ISS'),
		new OA\Property(property: 'norad', type: 'integer', example: 25544),
		new OA\Property(property: 'points', type: 'array', items: new OA\Items(ref: '#/components/schemas/TrackPoint')),
	],
	type: 'object'
)]
#[OA\Schema(
	schema: 'TrackPoint',
	required: ['time', 'timestamp', 'lat', 'lon'],
	properties: [
		new OA\Property(property: 'time', type: 'string', format: 'date-time', example: '2026-11-29T14:00:00Z'),
		new OA\Property(property: 'timestamp', description: 'Unix seconds.', type: 'integer', example: 1795960800),
		new OA\Property(property: 'lat', description: 'Latitude, north positive, whole degrees.', type: 'integer', example: 41),
		new OA\Property(property: 'lon', description: 'Longitude, east positive, whole degrees.', type: 'integer', example: -64),
	],
	type: 'object'
)]
#[OA\Schema(
	schema: 'Health',
	required: ['status', 'predict', 'tle', 'satellites', 'feed_sync', 'version'],
	properties: [
		new OA\Property(property: 'status', type: 'string', enum: ['ok', 'stale', 'down']),
		new OA\Property(property: 'predict', description: 'The engine is installed and executable.', type: 'boolean'),
		new OA\Property(property: 'tle', properties: [
			new OA\Property(property: 'readable', type: 'boolean'),
			new OA\Property(property: 'updated', description: 'When the elements file was last written.', type: 'string', format: 'date-time', nullable: true),
			new OA\Property(property: 'age_hours', type: 'number', nullable: true, example: 1.7),
		], type: 'object'),
		new OA\Property(property: 'satellites', description: 'Satellites in the list.', type: 'integer', example: 90),
		new OA\Property(property: 'feed_sync', ref: '#/components/schemas/FeedSync'),
		new OA\Property(property: 'version', description: 'The deployed git commit (`dev` when running locally).', type: 'string', example: 'c9c055fc'),
	],
	type: 'object'
)]
#[OA\Schema(
	schema: 'FeedSync',
	description: 'The last refresh of the satellite list and elements from the AMSAT GP feed. `null` before the first run. An aborted run keeps the previous files.',
	properties: [
		new OA\Property(property: 'status', type: 'string', enum: ['ok', 'aborted']),
		new OA\Property(property: 'time', type: 'string', format: 'date-time', example: '2026-11-29T12:41:02Z'),
		new OA\Property(property: 'satellites', type: 'integer', example: 90),
		new OA\Property(property: 'skipped', description: 'Feed records that couldn\'t be used.', type: 'integer', example: 5),
		new OA\Property(
			property: 'skipped_records',
			description: 'The records skipped (up to 50), each as `[name, reason]`.',
			type: 'array',
			items: new OA\Items(type: 'array', items: new OA\Items(type: 'string'), maxItems: 2, minItems: 2, example: ['LILIUM-4', 'no NORAD_CAT_ID'])
		),
		new OA\Property(property: 'message', description: 'Why the run aborted; empty when ok.', type: 'string'),
	],
	type: 'object',
	nullable: true
)]
#[OA\Schema(
	schema: 'Error',
	required: ['error'],
	properties: [
		new OA\Property(property: 'error', type: 'string', example: 'unknown or missing object; see passes.php?objects for names'),
	],
	type: 'object'
)]
#[OA\Schema(
	schema: 'EmptyList',
	description: 'Always `[]`.',
	type: 'array',
	items: new OA\Items(type: 'object'),
	maxItems: 0,
	example: []
)]
final class ApiV1OpenApiSpec
{
	#[OA\Get(
		path: '/passes.php',
		operationId: 'getPasses',
		description: "Two uses, from the original API:\n\n"
			. "* **`?objects`** (no value) returns an object mapping each satellite name to its NORAD catalog number. It takes precedence over every other parameter.\n"
			. "* **`?object=…` with `location`, or `lat` and `lon`,** returns the next passes over that location, earliest first. "
			. "Passes whose maximum elevation is 0° are skipped. When both `location` and `lat`/`lon` are given, `location` is used.\n\n"
			. 'Errors return the body `[]`, as the original API did; use the status code to tell them apart.',
		summary: 'List satellites, or predict upcoming passes over a location',
		tags: ['Predictions'],
		parameters: [
			new OA\Parameter(name: 'objects', in: 'query', description: 'List the satellites instead of predicting passes. Needs no value.', allowEmptyValue: true, schema: new OA\Schema(type: 'boolean')),
			new OA\Parameter(name: 'object', in: 'query', description: 'Satellite name, exactly as listed by `passes.php?objects` (case-sensitive).', schema: new OA\Schema(type: 'string', example: 'ISS')),
			new OA\Parameter(name: 'location', in: 'query', description: 'Maidenhead locator, 2, 4 or 6 characters. The south-west corner of the square is used.', schema: new OA\Schema(type: 'string', pattern: '^[A-Ra-r]{2}([0-9]{2}([A-Xa-x]{2})?)?$', example: 'FN42')),
			new OA\Parameter(name: 'lat', in: 'query', description: 'Latitude in degrees, north positive. Use with `lon` instead of `location`.', schema: new OA\Schema(type: 'number', maximum: 90, minimum: -90, example: 42.36)),
			new OA\Parameter(name: 'lon', in: 'query', description: 'Longitude in degrees, **east positive** (Boston is -71.06).', schema: new OA\Schema(type: 'number', maximum: 180, minimum: -180, example: -71.06)),
			new OA\Parameter(name: 'alt', in: 'query', description: 'Observer altitude in metres.', schema: new OA\Schema(type: 'number', default: 0, maximum: 9000, minimum: -500)),
			new OA\Parameter(name: 'count', in: 'query', description: 'Number of passes. Values outside 1 to 50 fall back to the default.', schema: new OA\Schema(type: 'integer', default: 10, maximum: 50, minimum: 1)),
		],
		responses: [
			new OA\Response(
				response: 200,
				description: 'With `?objects`, the satellite list. Otherwise the upcoming passes, earliest first (`[]` if none were predicted).',
				content: new OA\JsonContent(
					examples: [
						new OA\Examples(example: 'objects', summary: 'passes.php?objects', value: ['AO-07' => 7530, 'UO-11' => 14781, 'ISS' => 25544, 'SO-50' => 27607, 'AO-91' => 43017]),
						new OA\Examples(example: 'passes', summary: 'passes.php?object=ISS&location=FN42', value: [[
							'AOS_time' => '2026-11-29T14:05:00Z', 'pass_duration' => 'PT00H10M24S', 'AOS_azimuth' => 212, 'max_elevation' => 38,
							'max_elev_azimuth' => 140, 'LOS_azimuth' => 61, 'LOS_time' => '2026-11-29T14:15:24Z',
						]]),
					],
					oneOf: [
						new OA\Schema(ref: '#/components/schemas/SatelliteList'),
						new OA\Schema(type: 'array', items: new OA\Items(ref: '#/components/schemas/Pass')),
					]
				)
			),
			new OA\Response(response: 400, description: 'Missing or invalid parameter: unknown `object`, bad locator, `lat`, `lon` or `alt` out of range, or no location. Body `[]`.', content: new OA\JsonContent(ref: '#/components/schemas/EmptyList')),
			new OA\Response(response: 503, description: 'The satellite list is unavailable. Body `[]`.', content: new OA\JsonContent(ref: '#/components/schemas/EmptyList')),
		]
	)]
	public function passes(): void
	{
	}

	#[OA\Get(
		path: '/track.php',
		operationId: 'getTrack',
		description: 'The point on Earth directly below the satellite, once a minute from now until `minutes` from now '
			. '(inclusive, so 181 points for the default). Positions are in whole degrees, predict\'s precision for tracks.',
		summary: 'Ground track: the sub-satellite point once a minute',
		tags: ['Predictions'],
		parameters: [
			new OA\Parameter(name: 'object', in: 'query', description: 'Satellite name, exactly as listed by `passes.php?objects` (case-sensitive).', required: true, schema: new OA\Schema(type: 'string', example: 'ISS')),
			new OA\Parameter(name: 'minutes', in: 'query', description: 'How far ahead, in minutes. Values outside 1 to 1800 fall back to the default.', schema: new OA\Schema(type: 'integer', default: 180, maximum: 1800, minimum: 1)),
		],
		responses: [
			new OA\Response(response: 200, description: 'The ground track.', content: new OA\JsonContent(ref: '#/components/schemas/Track')),
			new OA\Response(response: 400, description: 'Unknown or missing `object`.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
			new OA\Response(response: 503, description: 'The engine returned no data, or the satellite list is unavailable.', content: new OA\JsonContent(ref: '#/components/schemas/Error')),
		]
	)]
	public function track(): void
	{
	}

	#[OA\Get(
		path: '/health.php',
		operationId: 'getHealth',
		description: '`ok`: the engine, elements and satellite list are all available. `stale` (still 200): working, but the '
			. 'elements are older than the configured limit (default 72 hours). `down` (503): the engine, the elements file '
			. 'or the satellite list is missing.',
		summary: 'Engine and data status',
		tags: ['Metadata'],
		responses: [
			new OA\Response(response: 200, description: 'Status `ok` or `stale`.', content: new OA\JsonContent(ref: '#/components/schemas/Health')),
			new OA\Response(response: 503, description: 'Status `down`.', content: new OA\JsonContent(ref: '#/components/schemas/Health')),
		]
	)]
	public function health(): void
	{
	}

	#[OA\Get(
		path: '/openapi.php',
		operationId: 'getOpenApi',
		summary: 'This OpenAPI document',
		tags: ['Metadata'],
		responses: [
			new OA\Response(response: 200, description: 'The OpenAPI 3.0 document, generated from openapi_spec.php.', content: new OA\JsonContent(type: 'object')),
		]
	)]
	public function openapi(): void
	{
	}
}
