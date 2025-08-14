# Food Chatbot RAG System

A comprehensive food domain chatbot built with CodeIgniter 3, OpenAI GPT, and Qdrant vector database. The system uses Retrieval-Augmented Generation (RAG) to provide accurate answers about restaurants, recipes, cooking tips, and food-related queries.

## Features

- **Intent Detection**: Automatically classifies queries as "lookup" (restaurant search) or "knowledge" (food information)
- **Vector Search**: Uses OpenAI embeddings and Qdrant for semantic similarity search
- **Hybrid Search**: Falls back to traditional database search when vector search fails
- **Restaurant Finder**: Search restaurants by cuisine, location, rating, delivery options
- **Knowledge Base**: Comprehensive food and cooking information
- **RESTful API**: Clean API endpoints for integration
- **Modern UI**: Responsive chat interface

## Architecture

```
User Query → Intent Detection → Query Parsing → Vector Search → LLM Response
                ↓                    ↓              ↓            ↓
            OpenAI GPT         Filter Extraction   Qdrant    OpenAI GPT
```

## Requirements

- PHP 7.4+
- MySQL 5.7+
- CodeIgniter 3.x
- OpenAI API Key
- Qdrant Vector Database
- Composer (optional)

## Installation

### 1. Clone the Repository

```bash
git clone <repository-url>
cd food-chatbot-rag
```

### 2. Database Setup

```bash
# Create database and tables
mysql -u root -p < database/schema.sql
```

### 3. Configuration

Edit `application/config/custom.php`:

```php
// OpenAI Configuration
$config['OPENAI_API_KEY'] = 'your-openai-api-key-here';
$config['OPENAI_CHAT_MODEL'] = 'gpt-4o-mini';
$config['OPENAI_EMB_MODEL'] = 'text-embedding-3-small';

// Qdrant Vector Database Configuration
$config['QDRANT_URL'] = 'http://localhost:6333';
```

Edit `application/config/database.php`:

```php
$db['default'] = array(
    'hostname' => 'localhost',
    'username' => 'your_username',
    'password' => 'your_password',
    'database' => 'food_chatbot',
    // ... other settings
);
```

### 4. Install Qdrant

Using Docker:

```bash
docker run -p 6333:6333 -p 6334:6334 qdrant/qdrant
```

Or download from: https://qdrant.tech/documentation/guides/installation/

### 5. Initialize the System

```bash
# Seed sample data
curl -X GET "http://localhost/admin/data_seeder/seed_all"

# Initialize RAG system (create collections and index data)
curl -X POST "http://localhost/api/chatbot/init"
```

## Usage

### Web Interface

Open `index.html` in your browser and start chatting!

### API Endpoints

#### Chat Endpoint
```bash
POST /api/chatbot/chat
Content-Type: application/x-www-form-urlencoded

message=which is the best pizza restaurant in coimbatore
```

Response:
```json
{
  "success": true,
  "answer": "Based on the available information, Pizza Palace appears to be highly rated...",
  "intent": "lookup",
  "context_count": 3,
  "fallback_used": false
}
```

#### Health Check
```bash
GET /api/chatbot/health
```

#### System Stats
```bash
GET /api/chatbot/stats
```

#### Test Intent Detection
```bash
POST /api/chatbot/test-intent
Content-Type: application/x-www-form-urlencoded

message=how to make pasta
```

## Example Queries

### Restaurant Lookup Queries
- "Best pizza restaurants in Coimbatore"
- "Indian restaurants with delivery near me"
- "Cafes open on Sunday in Chennai"
- "High-rated Mexican food in Bangalore"

### Knowledge Queries
- "How to make perfect pasta?"
- "What are the benefits of turmeric?"
- "Different coffee brewing methods"
- "Food safety tips for cooking"

## Data Management

### Adding Businesses

```bash
# Add via seeder
GET /admin/data_seeder/seed_businesses

# Import from CSV
GET /admin/data_seeder/import_businesses_csv/path/to/file.csv
```

CSV Format for businesses:
```
name,category,cuisine,city,address,rating,open_days,delivery,description
Pizza Palace,Restaurant,Italian,Coimbatore,123 RS Puram,4.5,Mon-Sun,1,Best pizza in town
```

### Adding Knowledge

```bash
# Add via seeder
GET /admin/data_seeder/seed_knowledge

# Import from CSV
GET /admin/data_seeder/import_knowledge_csv/path/to/file.csv
```

CSV Format for knowledge:
```
title,body,tags
How to Cook Rice,Detailed instructions for cooking perfect rice,rice,cooking,tips
```

## System Components

### Models
- `Business_model`: Handles restaurant data operations
- `Knowledge_model`: Manages knowledge base entries

### Libraries
- `Rag_service`: Core RAG functionality with vector search
- `REST_Controller`: API request handling
- `Format`: Data formatting for API responses

### Helpers
- `llm_helper`: OpenAI integration functions
- `qdrant_helper`: Vector database operations

### Controllers
- `api/Chatbot`: Main API endpoints
- `admin/Data_seeder`: Data management utilities

## Configuration Options

```php
// RAG System Configuration
$config['RAG_TOP_K_RESULTS'] = 5;              // Number of results to retrieve
$config['RAG_SIMILARITY_THRESHOLD'] = 0.7;      // Minimum similarity score
$config['RAG_MAX_CONTEXT_LENGTH'] = 2000;       // Maximum context length

// Embedding dimensions for text-embedding-3-small
$config['EMBEDDING_DIMENSIONS'] = 1536;

// Qdrant settings
$config['QDRANT_TIMEOUT'] = 30;                 // Request timeout in seconds
$config['QDRANT_COLLECTION_KNOWLEDGE'] = 'food_knowledge';
$config['QDRANT_COLLECTION_BUSINESSES'] = 'food_businesses';
```

## Troubleshooting

### Common Issues

1. **OpenAI API Errors**
   - Check API key validity
   - Verify sufficient credits
   - Check rate limits

2. **Qdrant Connection Issues**
   - Ensure Qdrant is running on specified port
   - Check firewall settings
   - Verify collection exists

3. **Database Connection**
   - Check MySQL credentials
   - Verify database exists
   - Check table permissions

### Logs

Check CodeIgniter logs in `application/logs/` for detailed error information.

### Testing

```bash
# Test health endpoint
curl -X GET "http://localhost/api/chatbot/health"

# Test chat functionality
curl -X POST "http://localhost/api/chatbot/chat" \
  -H "Content-Type: application/x-www-form-urlencoded" \
  -d "message=hello"
```

## Performance Optimization

1. **Database Indexing**: Tables include proper indexes for fast queries
2. **Batch Processing**: Vector indexing processes data in batches
3. **Caching**: Consider adding Redis for API response caching
4. **Connection Pooling**: Use persistent database connections

## Security Considerations

1. **API Authentication**: Implement proper authentication for production
2. **Input Validation**: All user inputs are validated and sanitized
3. **Rate Limiting**: Consider implementing rate limiting for API endpoints
4. **CORS**: Configure CORS settings for your domain

## Deployment

### Production Checklist

1. Set proper database credentials
2. Configure OpenAI API key
3. Set up Qdrant with persistence
4. Enable CodeIgniter production mode
5. Configure web server (Apache/Nginx)
6. Set up SSL certificates
7. Configure backup strategy
8. Set up monitoring and logging

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests if applicable
5. Submit a pull request

## License

This project is licensed under the MIT License.

## Support

For support, please create an issue in the GitHub repository or contact the development team.