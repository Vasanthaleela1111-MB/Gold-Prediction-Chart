<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * OpenAI + simple logic helpers
 */
if (!function_exists('openai_chat')) {
    function openai_chat($system, $user, $model = null) {
        $CI =& get_instance();
        $CI->config->load('custom');
        $apiKey = $CI->config->item('OPENAI_API_KEY');
        $chatModel = $model ?: $CI->config->item('OPENAI_CHAT_MODEL');

        $payload = [
            'model' => $chatModel,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user',   'content' => $user]
            ],
            'temperature' => 0.2
        ];

        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json'
            ],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload)
        ]);
        $res = curl_exec($ch);
        if ($res === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new Exception('OpenAI chat error: ' . $err);
        }
        curl_close($ch);
        $data = json_decode($res, true);
        return $data['choices'][0]['message']['content'] ?? '';
    }
}

if (!function_exists('openai_embed')) {
    function openai_embed($text) {
        $CI =& get_instance();
        $CI->config->load('custom');
        $apiKey = $CI->config->item('OPENAI_API_KEY');
        $model  = $CI->config->item('OPENAI_EMB_MODEL');

        $payload = [
            'input' => $text,
            'model' => $model
        ];

        $ch = curl_init('https://api.openai.com/v1/embeddings');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json'
            ],
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload)
        ]);
        $res = curl_exec($ch);
        if ($res === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new Exception('OpenAI embed error: ' . $err);
        }
        curl_close($ch);
        $data = json_decode($res, true);
        return $data['data'][0]['embedding'] ?? [];
    }
}

/**
 * Intent detection: "lookup" (find restaurants) vs "knowledge" (ingredients, recipes).
 */
if (!function_exists('detect_intent')) {
    function detect_intent($query) {
        $system = "You classify user queries for a food domain chatbot as either 'lookup' (finding places listing-like: restaurants, cafes, delivery, best, near me) or 'knowledge' (ingredients, recipes, methods, nutrition). Reply with a single word: lookup or knowledge.";
        $out = trim(strtolower(openai_chat($system, $query)));
        return (strpos($out, 'lookup') !== false) ? 'lookup' : 'knowledge';
    }
}

/**
 * Parse filters from user text for lookup flow.
 * Return JSON with keys: city, cuisine, category, rating, delivery (0/1)
 */
if (!function_exists('parse_query')) {
    function parse_query($query) {
        $system = "Extract structured filters for restaurant search from the user query. Respond strictly in minified JSON with keys: city (string or null), cuisine (string or null), category (string or null), rating (number or null), delivery (0 or 1 or null). If unknown, use null. Do not add extra keys.";
        $json = openai_chat($system, $query);
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            // fallback simple guess
            $decoded = ['city'=>null,'cuisine'=>null,'category'=>null,'rating'=>null,'delivery'=>null];
        }
        // normalize types
        if (isset($decoded['delivery']) && $decoded['delivery'] !== null) {
            $decoded['delivery'] = (int)$decoded['delivery'] ? 1 : 0;
        }
        return $decoded;
    }
}

/**
 * Compose a friendly final answer using LLM and retrieved records.
 */
if (!function_exists('generate_llm_response')) {
    function generate_llm_response($userQuery, $contextItems, $mode = 'knowledge') {
        $system = "You are a helpful, factual assistant in the food domain. Use the provided context if available. If no context is provided, answer based on general knowledge. Keep answers concise and friendly.";

        $contextText = '';
        foreach ($contextItems as $i => $it) {
            $line = [];
            if (!empty($it['type'])) $line[] = "type={$it['type']}";
            if (!empty($it['name'])) $line[] = "name={$it['name']}";
            if (!empty($it['title'])) $line[] = "title={$it['title']}";
            if (!empty($it['cuisine'])) $line[] = "cuisine={$it['cuisine']}";
            if (!empty($it['city'])) $line[] = "city={$it['city']}";
            if (!empty($it['rating'])) $line[] = "rating={$it['rating']}";
            if (isset($it['delivery'])) $line[] = "delivery=" . ((int)$it['delivery'] ? 'yes' : 'no');
            if (!empty($it['snippet'])) $line[] = "snippet={$it['snippet']}";
            $contextText .= ($i+1) . ") " . implode(", ", $line) . "\n";
        }

        $user = "Mode: {$mode}\nUser query: {$userQuery}\nContext:\n{$contextText}";
        return openai_chat($system, $user);
    }
}