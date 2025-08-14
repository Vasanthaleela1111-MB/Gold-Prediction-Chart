<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| Custom Configuration for Food Chatbot RAG System
|--------------------------------------------------------------------------
*/

// OpenAI Configuration
$config['OPENAI_API_KEY'] = 'your-openai-api-key-here';
$config['OPENAI_CHAT_MODEL'] = 'gpt-4o-mini';
$config['OPENAI_EMB_MODEL'] = 'text-embedding-3-small';

// Qdrant Vector Database Configuration
$config['QDRANT_URL'] = 'http://localhost:6333';
$config['QDRANT_TIMEOUT'] = 30;
$config['QDRANT_COLLECTION_KNOWLEDGE'] = 'food_knowledge';
$config['QDRANT_COLLECTION_BUSINESSES'] = 'food_businesses';

// RAG System Configuration
$config['RAG_TOP_K_RESULTS'] = 5;
$config['RAG_SIMILARITY_THRESHOLD'] = 0.7;
$config['RAG_MAX_CONTEXT_LENGTH'] = 2000;

// Embedding dimensions for text-embedding-3-small
$config['EMBEDDING_DIMENSIONS'] = 1536;