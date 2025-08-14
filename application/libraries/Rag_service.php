<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Rag_service {
    
    private $CI;
    
    public function __construct() {
        $this->CI =& get_instance();
        $this->CI->config->load('custom');
        $this->CI->load->helper(['qdrant', 'llm']);
        $this->CI->load->model(['Business_model', 'Knowledge_model']);
    }
    
    /**
     * Initialize Qdrant collections
     */
    public function init_collections() {
        $dim = $this->CI->config->item('EMBEDDING_DIMENSIONS');
        $knowledge_collection = $this->CI->config->item('QDRANT_COLLECTION_KNOWLEDGE');
        $business_collection = $this->CI->config->item('QDRANT_COLLECTION_BUSINESSES');
        
        try {
            // Create knowledge collection
            qdrant_create_collection($knowledge_collection, $dim);
            log_message('info', "Created Qdrant collection: {$knowledge_collection}");
            
            // Create business collection
            qdrant_create_collection($business_collection, $dim);
            log_message('info', "Created Qdrant collection: {$business_collection}");
            
            return ['success' => true, 'message' => 'Collections initialized successfully'];
        } catch (Exception $e) {
            log_message('error', 'Qdrant collection creation error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Index knowledge base entries into Qdrant
     */
    public function index_knowledge_base() {
        $collection = $this->CI->config->item('QDRANT_COLLECTION_KNOWLEDGE');
        $knowledge_entries = $this->CI->Knowledge_model->get_knowledge_for_embedding();
        
        if (empty($knowledge_entries)) {
            return ['success' => false, 'message' => 'No knowledge entries found'];
        }
        
        $points = [];
        $batch_size = 10; // Process in batches to avoid memory issues
        $total_processed = 0;
        
        try {
            foreach (array_chunk($knowledge_entries, $batch_size) as $batch) {
                $batch_points = [];
                
                foreach ($batch as $entry) {
                    // Create text content for embedding
                    $text_content = $entry['title'] . "\n" . $entry['body'];
                    if (!empty($entry['tags'])) {
                        $text_content .= "\nTags: " . $entry['tags'];
                    }
                    
                    // Get embedding
                    $embedding = openai_embed($text_content);
                    
                    if (!empty($embedding)) {
                        $batch_points[] = [
                            'id' => 'knowledge_' . $entry['id'],
                            'vector' => $embedding,
                            'payload' => [
                                'type' => 'knowledge',
                                'id' => $entry['id'],
                                'title' => $entry['title'],
                                'snippet' => substr($entry['body'], 0, 200),
                                'tags' => $entry['tags']
                            ]
                        ];
                    }
                }
                
                if (!empty($batch_points)) {
                    qdrant_upsert_points($collection, $batch_points);
                    $total_processed += count($batch_points);
                    log_message('info', "Indexed {$total_processed} knowledge entries");
                }
            }
            
            return ['success' => true, 'message' => "Indexed {$total_processed} knowledge entries"];
        } catch (Exception $e) {
            log_message('error', 'Knowledge indexing error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Index business entries into Qdrant
     */
    public function index_businesses() {
        $collection = $this->CI->config->item('QDRANT_COLLECTION_BUSINESSES');
        $businesses = $this->CI->Business_model->get_businesses_for_embedding();
        
        if (empty($businesses)) {
            return ['success' => false, 'message' => 'No businesses found'];
        }
        
        $batch_size = 10;
        $total_processed = 0;
        
        try {
            foreach (array_chunk($businesses, $batch_size) as $batch) {
                $batch_points = [];
                
                foreach ($batch as $business) {
                    // Create text content for embedding
                    $text_content = $business['name'] . "\n";
                    $text_content .= "Category: " . $business['category'] . "\n";
                    $text_content .= "Cuisine: " . $business['cuisine'] . "\n";
                    $text_content .= "City: " . $business['city'] . "\n";
                    $text_content .= "Address: " . $business['address'] . "\n";
                    $text_content .= "Rating: " . $business['rating'] . "\n";
                    $text_content .= "Delivery: " . ($business['delivery'] ? 'Yes' : 'No') . "\n";
                    if (!empty($business['description'])) {
                        $text_content .= "Description: " . $business['description'];
                    }
                    
                    // Get embedding
                    $embedding = openai_embed($text_content);
                    
                    if (!empty($embedding)) {
                        $batch_points[] = [
                            'id' => 'business_' . $business['id'],
                            'vector' => $embedding,
                            'payload' => [
                                'type' => 'business',
                                'id' => $business['id'],
                                'name' => $business['name'],
                                'category' => $business['category'],
                                'cuisine' => $business['cuisine'],
                                'city' => $business['city'],
                                'rating' => $business['rating'],
                                'delivery' => $business['delivery'],
                                'snippet' => !empty($business['description']) ? 
                                    substr($business['description'], 0, 200) : 
                                    "{$business['category']} in {$business['city']}"
                            ]
                        ];
                    }
                }
                
                if (!empty($batch_points)) {
                    qdrant_upsert_points($collection, $batch_points);
                    $total_processed += count($batch_points);
                    log_message('info', "Indexed {$total_processed} businesses");
                }
            }
            
            return ['success' => true, 'message' => "Indexed {$total_processed} businesses"];
        } catch (Exception $e) {
            log_message('error', 'Business indexing error: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Search for relevant context using vector similarity
     */
    public function search_context($query, $intent = 'knowledge', $filters = []) {
        $top_k = $this->CI->config->item('RAG_TOP_K_RESULTS');
        
        try {
            // Get query embedding
            $query_embedding = openai_embed($query);
            
            if (empty($query_embedding)) {
                throw new Exception('Failed to generate query embedding');
            }
            
            $results = [];
            
            if ($intent === 'lookup') {
                // Search businesses
                $collection = $this->CI->config->item('QDRANT_COLLECTION_BUSINESSES');
                $filter_must = $this->_build_qdrant_filters($filters);
                $search_results = qdrant_search($collection, $query_embedding, $top_k, $filter_must);
                
                foreach ($search_results as $result) {
                    if ($result['score'] >= $this->CI->config->item('RAG_SIMILARITY_THRESHOLD')) {
                        $results[] = $result['payload'];
                    }
                }
                
                // Fallback to database search if no good vector results
                if (empty($results)) {
                    $db_results = $this->CI->Business_model->search_businesses($query, $top_k);
                    foreach ($db_results as $business) {
                        $results[] = [
                            'type' => 'business',
                            'id' => $business['id'],
                            'name' => $business['name'],
                            'category' => $business['category'],
                            'cuisine' => $business['cuisine'],
                            'city' => $business['city'],
                            'rating' => $business['rating'],
                            'delivery' => $business['delivery'],
                            'snippet' => !empty($business['description']) ? 
                                substr($business['description'], 0, 200) : 
                                "{$business['category']} in {$business['city']}"
                        ];
                    }
                }
            } else {
                // Search knowledge base
                $collection = $this->CI->config->item('QDRANT_COLLECTION_KNOWLEDGE');
                $search_results = qdrant_search($collection, $query_embedding, $top_k);
                
                foreach ($search_results as $result) {
                    if ($result['score'] >= $this->CI->config->item('RAG_SIMILARITY_THRESHOLD')) {
                        $results[] = $result['payload'];
                    }
                }
                
                // Fallback to database search if no good vector results
                if (empty($results)) {
                    $db_results = $this->CI->Knowledge_model->search_knowledge($query, $top_k);
                    foreach ($db_results as $knowledge) {
                        $results[] = [
                            'type' => 'knowledge',
                            'id' => $knowledge['id'],
                            'title' => $knowledge['title'],
                            'snippet' => substr($knowledge['body'], 0, 200),
                            'tags' => $knowledge['tags']
                        ];
                    }
                }
            }
            
            return ['success' => true, 'results' => $results];
            
        } catch (Exception $e) {
            log_message('error', 'Vector search error: ' . $e->getMessage());
            
            // Fallback to database search
            if ($intent === 'lookup') {
                $results = $this->CI->Business_model->search_businesses($query, $top_k);
                $formatted_results = [];
                foreach ($results as $business) {
                    $formatted_results[] = [
                        'type' => 'business',
                        'id' => $business['id'],
                        'name' => $business['name'],
                        'category' => $business['category'],
                        'cuisine' => $business['cuisine'],
                        'city' => $business['city'],
                        'rating' => $business['rating'],
                        'delivery' => $business['delivery'],
                        'snippet' => !empty($business['description']) ? 
                            substr($business['description'], 0, 200) : 
                            "{$business['category']} in {$business['city']}"
                    ];
                }
                return ['success' => true, 'results' => $formatted_results, 'fallback' => true];
            } else {
                $results = $this->CI->Knowledge_model->search_knowledge($query, $top_k);
                $formatted_results = [];
                foreach ($results as $knowledge) {
                    $formatted_results[] = [
                        'type' => 'knowledge',
                        'id' => $knowledge['id'],
                        'title' => $knowledge['title'],
                        'snippet' => substr($knowledge['body'], 0, 200),
                        'tags' => $knowledge['tags']
                    ];
                }
                return ['success' => true, 'results' => $formatted_results, 'fallback' => true];
            }
        }
    }
    
    /**
     * Build Qdrant filters from search filters
     */
    private function _build_qdrant_filters($filters) {
        $filter_must = [];
        
        if (!empty($filters['city'])) {
            $filter_must[] = [
                'key' => 'city',
                'match' => ['text' => $filters['city']]
            ];
        }
        
        if (!empty($filters['cuisine'])) {
            $filter_must[] = [
                'key' => 'cuisine',
                'match' => ['text' => $filters['cuisine']]
            ];
        }
        
        if (!empty($filters['category'])) {
            $filter_must[] = [
                'key' => 'category',
                'match' => ['text' => $filters['category']]
            ];
        }
        
        if (!empty($filters['rating'])) {
            $filter_must[] = [
                'key' => 'rating',
                'range' => ['gte' => (float)$filters['rating']]
            ];
        }
        
        if (isset($filters['delivery']) && $filters['delivery'] !== null) {
            $filter_must[] = [
                'key' => 'delivery',
                'match' => ['value' => (bool)$filters['delivery']]
            ];
        }
        
        return $filter_must;
    }
    
    /**
     * Generate response using RAG
     */
    public function generate_response($user_query) {
        try {
            // 1. Detect intent
            $intent = detect_intent($user_query);
            log_message('info', "Detected intent: {$intent} for query: {$user_query}");
            
            // 2. Parse query for filters (if lookup)
            $filters = [];
            if ($intent === 'lookup') {
                $filters = parse_query($user_query);
                log_message('info', 'Parsed filters: ' . json_encode($filters));
            }
            
            // 3. Search for relevant context
            $search_result = $this->search_context($user_query, $intent, $filters);
            
            if (!$search_result['success']) {
                return [
                    'success' => false,
                    'error' => 'Failed to search context',
                    'answer' => 'I apologize, but I encountered an error while searching for information. Please try again.'
                ];
            }
            
            // 4. Generate response using LLM
            $context_items = $search_result['results'];
            $answer = generate_llm_response($user_query, $context_items, $intent);
            
            return [
                'success' => true,
                'answer' => $answer,
                'intent' => $intent,
                'context_count' => count($context_items),
                'fallback_used' => isset($search_result['fallback']) ? $search_result['fallback'] : false
            ];
            
        } catch (Exception $e) {
            log_message('error', 'RAG response generation error: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'answer' => 'I apologize, but I encountered an error while processing your request. Please try again.'
            ];
        }
    }
}