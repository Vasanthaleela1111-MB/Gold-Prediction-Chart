<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'libraries/REST_Controller.php';

class Chatbot extends REST_Controller {
    
    public function __construct() {
        parent::__construct();
        
        // Load required libraries and models
        $this->load->library('Rag_service');
        $this->load->model(['Business_model', 'Knowledge_model']);
        $this->load->helper(['llm', 'qdrant']);
        
        // Set CORS headers
        $this->_set_cors_headers();
    }
    
    /**
     * Main chat endpoint
     * POST /api/chatbot/chat
     */
    public function chat_post() {
        try {
            // Get the message from POST data
            $message = $this->post('message');
            
            if (empty($message)) {
                $this->response([
                    'success' => false,
                    'error' => 'Message is required',
                    'answer' => 'Please provide a message to get started.'
                ], REST_Controller::HTTP_BAD_REQUEST);
                return;
            }
            
            // Trim and validate message length
            $message = trim($message);
            if (strlen($message) > 1000) {
                $this->response([
                    'success' => false,
                    'error' => 'Message too long',
                    'answer' => 'Please keep your message under 1000 characters.'
                ], REST_Controller::HTTP_BAD_REQUEST);
                return;
            }
            
            // Generate response using RAG service
            $result = $this->rag_service->generate_response($message);
            
            // Log the interaction
            log_message('info', "Chat query: {$message} | Intent: {$result['intent']} | Success: " . ($result['success'] ? 'true' : 'false'));
            
            $this->response($result, REST_Controller::HTTP_OK);
            
        } catch (Exception $e) {
            log_message('error', 'Chat endpoint error: ' . $e->getMessage());
            $this->response([
                'success' => false,
                'error' => 'Internal server error',
                'answer' => 'I apologize, but I encountered an error. Please try again later.'
            ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    
    /**
     * Health check endpoint
     * GET /api/chatbot/health
     */
    public function health_get() {
        $health_data = [
            'status' => 'healthy',
            'timestamp' => date('Y-m-d H:i:s'),
            'version' => '1.0.0'
        ];
        
        // Check database connectivity
        try {
            $business_count = $this->Business_model->get_business_count();
            $knowledge_count = $this->Knowledge_model->get_knowledge_count();
            
            $health_data['database'] = [
                'connected' => true,
                'businesses' => $business_count,
                'knowledge_entries' => $knowledge_count
            ];
        } catch (Exception $e) {
            $health_data['database'] = [
                'connected' => false,
                'error' => $e->getMessage()
            ];
            $health_data['status'] = 'unhealthy';
        }
        
        // Check OpenAI API (optional - you may want to skip this to avoid unnecessary API calls)
        $health_data['openai'] = [
            'configured' => !empty($this->config->item('OPENAI_API_KEY'))
        ];
        
        // Check Qdrant (optional)
        $health_data['qdrant'] = [
            'configured' => !empty($this->config->item('QDRANT_URL'))
        ];
        
        $http_code = ($health_data['status'] === 'healthy') ? 
            REST_Controller::HTTP_OK : 
            REST_Controller::HTTP_SERVICE_UNAVAILABLE;
            
        $this->response($health_data, $http_code);
    }
    
    /**
     * Initialize the RAG system (admin endpoint)
     * POST /api/chatbot/init
     */
    public function init_post() {
        try {
            // Initialize Qdrant collections
            $init_result = $this->rag_service->init_collections();
            
            if (!$init_result['success']) {
                $this->response([
                    'success' => false,
                    'error' => $init_result['error'],
                    'step' => 'collection_creation'
                ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
                return;
            }
            
            // Index knowledge base
            $knowledge_result = $this->rag_service->index_knowledge_base();
            
            // Index businesses
            $business_result = $this->rag_service->index_businesses();
            
            $response = [
                'success' => true,
                'message' => 'RAG system initialized successfully',
                'results' => [
                    'collections' => $init_result,
                    'knowledge_indexing' => $knowledge_result,
                    'business_indexing' => $business_result
                ]
            ];
            
            $this->response($response, REST_Controller::HTTP_OK);
            
        } catch (Exception $e) {
            log_message('error', 'RAG initialization error: ' . $e->getMessage());
            $this->response([
                'success' => false,
                'error' => 'Failed to initialize RAG system',
                'details' => $e->getMessage()
            ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    
    /**
     * Get system statistics
     * GET /api/chatbot/stats
     */
    public function stats_get() {
        try {
            $stats = [
                'businesses' => [
                    'total' => $this->Business_model->get_business_count(),
                    'cities' => count($this->Business_model->get_cities()),
                    'cuisines' => count($this->Business_model->get_cuisines()),
                    'categories' => count($this->Business_model->get_categories())
                ],
                'knowledge' => [
                    'total' => $this->Knowledge_model->get_knowledge_count(),
                    'tags' => count($this->Knowledge_model->get_tags())
                ],
                'system' => [
                    'rag_enabled' => true,
                    'vector_search_enabled' => !empty($this->config->item('QDRANT_URL')),
                    'openai_configured' => !empty($this->config->item('OPENAI_API_KEY'))
                ]
            ];
            
            $this->response($stats, REST_Controller::HTTP_OK);
            
        } catch (Exception $e) {
            log_message('error', 'Stats endpoint error: ' . $e->getMessage());
            $this->response([
                'error' => 'Failed to retrieve statistics'
            ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    
    /**
     * Test intent detection
     * POST /api/chatbot/test-intent
     */
    public function test_intent_post() {
        $message = $this->post('message');
        
        if (empty($message)) {
            $this->response([
                'error' => 'Message is required'
            ], REST_Controller::HTTP_BAD_REQUEST);
            return;
        }
        
        try {
            $intent = detect_intent($message);
            $filters = [];
            
            if ($intent === 'lookup') {
                $filters = parse_query($message);
            }
            
            $this->response([
                'message' => $message,
                'intent' => $intent,
                'filters' => $filters
            ], REST_Controller::HTTP_OK);
            
        } catch (Exception $e) {
            $this->response([
                'error' => 'Failed to detect intent: ' . $e->getMessage()
            ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    
    /**
     * Search endpoint for testing
     * POST /api/chatbot/search
     */
    public function search_post() {
        $query = $this->post('query');
        $intent = $this->post('intent') ?: 'knowledge';
        $filters = $this->post('filters') ?: [];
        
        if (empty($query)) {
            $this->response([
                'error' => 'Query is required'
            ], REST_Controller::HTTP_BAD_REQUEST);
            return;
        }
        
        try {
            $result = $this->rag_service->search_context($query, $intent, $filters);
            $this->response($result, REST_Controller::HTTP_OK);
            
        } catch (Exception $e) {
            $this->response([
                'error' => 'Search failed: ' . $e->getMessage()
            ], REST_Controller::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
    
    /**
     * Set CORS headers for cross-origin requests
     */
    private function _set_cors_headers() {
        // Allow from any origin
        $this->output->set_header('Access-Control-Allow-Origin: *');
        $this->output->set_header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization');
        $this->output->set_header('Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE');
        
        // Handle preflight OPTIONS request
        if ($this->input->method() === 'options') {
            $this->response(null, REST_Controller::HTTP_OK);
            return;
        }
    }
}