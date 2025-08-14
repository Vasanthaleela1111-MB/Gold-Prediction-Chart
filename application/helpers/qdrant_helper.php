<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Qdrant REST client helpers
 */
if (!function_exists('qdrant_create_collection')) {
    function qdrant_create_collection($collection, $dim) {
        $CI =& get_instance(); $CI->config->load('custom');
        $url = rtrim($CI->config->item('QDRANT_URL'), '/') . '/collections/' . urlencode($collection);

        // Create (idempotent): use PUT with vector size + cosine
        $payload = [
            'vectors' => ['size' => $dim, 'distance' => 'Cosine']
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => (int)$CI->config->item('QDRANT_TIMEOUT')
        ]);
        $res = curl_exec($ch);
        if ($res === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new Exception('Qdrant create collection error: ' . $err);
        }
        curl_close($ch);
        return json_decode($res, true);
    }
}

if (!function_exists('qdrant_upsert_points')) {
    function qdrant_upsert_points($collection, $points) {
        // $points: array of [ 'id'=>str|int, 'vector'=>[], 'payload'=>[] ]
        $CI =& get_instance(); $CI->config->load('custom');
        $url = rtrim($CI->config->item('QDRANT_URL'), '/') . '/collections/' . urlencode($collection) . '/points?wait=true';

        $payload = ['points' => $points];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => (int)$CI->config->item('QDRANT_TIMEOUT')
        ]);
        $res = curl_exec($ch);
        if ($res === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new Exception('Qdrant upsert error: ' . $err);
        }
        curl_close($ch);
        return json_decode($res, true);
    }
}

if (!function_exists('qdrant_search')) {
    function qdrant_search($collection, $queryVector, $limit = 5, $filterMust = []) {
        $CI =& get_instance(); $CI->config->load('custom');
        $url = rtrim($CI->config->item('QDRANT_URL'), '/') . '/collections/' . urlencode($collection) . '/points/search';

        $payload = [
            'vector' => $queryVector,
            'limit' => $limit
        ];
        if (!empty($filterMust)) {
            $payload['filter'] = ['must' => $filterMust];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_TIMEOUT => (int)$CI->config->item('QDRANT_TIMEOUT')
        ]);
        $res = curl_exec($ch);
        if ($res === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new Exception('Qdrant search error: ' . $err);
        }
        curl_close($ch);
        $data = json_decode($res, true);
        return $data['result'] ?? [];
    }
}