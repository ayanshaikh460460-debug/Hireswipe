<?php
// Post job and company setup use a map. Without a key the free OpenStreetMap map is used.
// To use Google Maps instead, create a key at https://console.cloud.google.com/google/maps-apis
// (enable "Maps JavaScript API" and "Places API"), then paste it here or set GOOGLE_MAPS_API_KEY.
if (!defined('GOOGLE_MAPS_API_KEY')) define('GOOGLE_MAPS_API_KEY', getenv('GOOGLE_MAPS_API_KEY') ?: '');
