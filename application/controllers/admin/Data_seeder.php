<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Data_seeder extends CI_Controller {
    
    public function __construct() {
        parent::__construct();
        $this->load->model(['Business_model', 'Knowledge_model']);
        $this->load->database();
        
        // Simple authentication check (you may want to implement proper auth)
        if (!$this->_is_admin()) {
            show_error('Access denied', 403);
        }
    }
    
    /**
     * Seed sample businesses
     */
    public function seed_businesses() {
        $sample_businesses = [
            [
                'name' => 'Pizza Palace',
                'category' => 'Restaurant',
                'cuisine' => 'Italian',
                'city' => 'Coimbatore',
                'address' => '123 RS Puram, Coimbatore',
                'rating' => 4.5,
                'open_days' => 'Mon-Sun',
                'delivery' => 1,
                'description' => 'Best authentic Italian pizza in Coimbatore. Wood-fired oven, fresh ingredients, and traditional recipes.'
            ],
            [
                'name' => 'Spice Garden',
                'category' => 'Restaurant',
                'cuisine' => 'Indian',
                'city' => 'Coimbatore',
                'address' => '456 Gandhipuram, Coimbatore',
                'rating' => 4.2,
                'open_days' => 'Mon-Sun',
                'delivery' => 1,
                'description' => 'Traditional South Indian cuisine with authentic spices and flavors. Family-friendly atmosphere.'
            ],
            [
                'name' => 'Burger Junction',
                'category' => 'Fast Food',
                'cuisine' => 'American',
                'city' => 'Coimbatore',
                'address' => '789 Race Course Road, Coimbatore',
                'rating' => 4.0,
                'open_days' => 'Mon-Sun',
                'delivery' => 1,
                'description' => 'Gourmet burgers made with fresh ingredients. Crispy fries and milkshakes available.'
            ],
            [
                'name' => 'Green Leaf Cafe',
                'category' => 'Cafe',
                'cuisine' => 'Continental',
                'city' => 'Coimbatore',
                'address' => '321 Peelamedu, Coimbatore',
                'rating' => 4.3,
                'open_days' => 'Mon-Sat',
                'delivery' => 0,
                'description' => 'Cozy cafe with organic coffee, fresh salads, and healthy options. Great for meetings.'
            ],
            [
                'name' => 'Tandoor Express',
                'category' => 'Restaurant',
                'cuisine' => 'Indian',
                'city' => 'Coimbatore',
                'address' => '654 Saibaba Colony, Coimbatore',
                'rating' => 4.4,
                'open_days' => 'Mon-Sun',
                'delivery' => 1,
                'description' => 'Authentic North Indian cuisine with tandoor specialties. Rich curries and fresh naan bread.'
            ],
            [
                'name' => 'Sushi Zen',
                'category' => 'Restaurant',
                'cuisine' => 'Japanese',
                'city' => 'Chennai',
                'address' => '789 T. Nagar, Chennai',
                'rating' => 4.6,
                'open_days' => 'Tue-Sun',
                'delivery' => 1,
                'description' => 'Fresh sushi and Japanese cuisine. Traditional preparation with modern presentation.'
            ],
            [
                'name' => 'Taco Fiesta',
                'category' => 'Restaurant',
                'cuisine' => 'Mexican',
                'city' => 'Bangalore',
                'address' => '123 Brigade Road, Bangalore',
                'rating' => 4.1,
                'open_days' => 'Mon-Sun',
                'delivery' => 1,
                'description' => 'Authentic Mexican flavors with fresh ingredients. Tacos, burritos, and nachos.'
            ],
            [
                'name' => 'Coffee Corner',
                'category' => 'Cafe',
                'cuisine' => 'Continental',
                'city' => 'Mumbai',
                'address' => '456 Bandra West, Mumbai',
                'rating' => 4.0,
                'open_days' => 'Mon-Sun',
                'delivery' => 0,
                'description' => 'Artisan coffee roastery with fresh pastries and light meals. Perfect for work and relaxation.'
            ]
        ];
        
        $inserted = 0;
        foreach ($sample_businesses as $business) {
            if ($this->Business_model->insert_business($business)) {
                $inserted++;
            }
        }
        
        echo "Seeded {$inserted} businesses successfully.\n";
    }
    
    /**
     * Seed sample knowledge base entries
     */
    public function seed_knowledge() {
        $sample_knowledge = [
            [
                'title' => 'What is Pizza?',
                'body' => 'Pizza is a dish of Italian origin consisting of a usually round, flat base of leavened wheat-based dough topped with tomatoes, cheese, and often various other ingredients (such as various types of sausage, anchovies, mushrooms, onions, olives, vegetables, meat, ham, etc.), which is then baked at a high temperature, traditionally in a wood-fired oven. A small pizza is sometimes called a pizzetta. In Italy, pizza served in formal settings, such as at a restaurant, is presented unsliced, and is eaten with a fork and knife.',
                'tags' => 'pizza, italian, food, history, ingredients'
            ],
            [
                'title' => 'Indian Spices and Their Benefits',
                'body' => 'Indian cuisine is renowned for its extensive use of spices, each offering unique flavors and health benefits. Turmeric contains curcumin, which has anti-inflammatory properties. Cumin aids digestion and is rich in iron. Coriander seeds help lower cholesterol and blood sugar levels. Cardamom is known as the "queen of spices" and aids in digestion. Cinnamon helps regulate blood sugar and has antioxidant properties. Ginger reduces nausea and has anti-inflammatory effects.',
                'tags' => 'spices, indian, health, turmeric, cumin, benefits'
            ],
            [
                'title' => 'How to Make Perfect Pasta',
                'body' => 'Making perfect pasta requires attention to detail. Use a large pot with plenty of salted water - about 4-6 quarts for 1 pound of pasta. Bring water to a rolling boil before adding pasta. Stir immediately and occasionally during cooking. Cook until al dente - firm to the bite. Reserve some pasta water before draining, as the starchy water helps bind sauces. Never rinse pasta unless making a cold dish. Toss immediately with sauce while hot.',
                'tags' => 'pasta, cooking, italian, recipe, technique'
            ],
            [
                'title' => 'Nutritional Benefits of Vegetables',
                'body' => 'Vegetables are essential for a healthy diet, providing vitamins, minerals, fiber, and antioxidants. Leafy greens like spinach and kale are rich in iron, folate, and vitamin K. Carrots provide beta-carotene for eye health. Broccoli contains vitamin C and cancer-fighting compounds. Bell peppers are high in vitamin C and antioxidants. Tomatoes contain lycopene, which may reduce cancer risk. Sweet potatoes provide vitamin A and fiber.',
                'tags' => 'vegetables, nutrition, health, vitamins, antioxidants'
            ],
            [
                'title' => 'Coffee Brewing Methods',
                'body' => 'Different brewing methods extract different flavors from coffee beans. Espresso uses high pressure to extract concentrated coffee quickly. French press uses immersion brewing for full-bodied coffee. Pour-over methods like V60 allow precise control over extraction. Cold brew uses time instead of heat for smooth, less acidic coffee. Turkish coffee is the oldest brewing method, creating thick, strong coffee. Each method requires different grind sizes and brewing times.',
                'tags' => 'coffee, brewing, espresso, methods, extraction'
            ],
            [
                'title' => 'Understanding Food Safety',
                'body' => 'Food safety is crucial for preventing foodborne illnesses. Keep hot foods hot (above 140°F) and cold foods cold (below 40°F). Wash hands thoroughly before handling food. Use separate cutting boards for raw meat and vegetables. Cook foods to proper internal temperatures: 165°F for poultry, 160°F for ground meat, 145°F for whole cuts of beef and pork. Store leftovers within 2 hours of cooking and consume within 3-4 days.',
                'tags' => 'food safety, temperature, hygiene, storage, cooking'
            ],
            [
                'title' => 'Healthy Cooking Techniques',
                'body' => 'Healthy cooking methods preserve nutrients while reducing added fats. Steaming retains vitamins and minerals without added oils. Grilling allows fat to drip away from food. Roasting brings out natural flavors without excessive oil. Sautéing uses minimal oil for quick cooking. Poaching cooks food gently in liquid. Stir-frying cooks quickly at high heat, preserving nutrients and texture.',
                'tags' => 'healthy cooking, techniques, nutrition, steaming, grilling'
            ],
            [
                'title' => 'Seasonal Eating Benefits',
                'body' => 'Eating seasonally provides numerous benefits for health, environment, and wallet. Seasonal produce is at peak nutrition and flavor. Local seasonal foods reduce environmental impact from transportation. Seasonal eating connects us with natural rhythms and provides variety throughout the year. Spring offers asparagus, peas, and early greens. Summer brings tomatoes, berries, and stone fruits. Fall provides squash, apples, and root vegetables. Winter offers citrus fruits and hardy greens.',
                'tags' => 'seasonal eating, local food, nutrition, environment, sustainability'
            ]
        ];
        
        $inserted = 0;
        foreach ($sample_knowledge as $knowledge) {
            if ($this->Knowledge_model->insert_knowledge($knowledge)) {
                $inserted++;
            }
        }
        
        echo "Seeded {$inserted} knowledge entries successfully.\n";
    }
    
    /**
     * Clear all data (use with caution)
     */
    public function clear_all() {
        $this->db->truncate('businesses');
        $this->db->truncate('knowledge_base');
        echo "All data cleared successfully.\n";
    }
    
    /**
     * Seed all sample data
     */
    public function seed_all() {
        echo "Starting data seeding...\n";
        $this->seed_businesses();
        $this->seed_knowledge();
        echo "Data seeding completed!\n";
    }
    
    /**
     * Import businesses from CSV file
     */
    public function import_businesses_csv($file_path = null) {
        if (!$file_path) {
            echo "Usage: /admin/data_seeder/import_businesses_csv/path_to_file.csv\n";
            return;
        }
        
        $full_path = FCPATH . $file_path;
        
        if (!file_exists($full_path)) {
            echo "File not found: {$full_path}\n";
            return;
        }
        
        $handle = fopen($full_path, 'r');
        if (!$handle) {
            echo "Could not open file: {$full_path}\n";
            return;
        }
        
        // Skip header row
        $header = fgetcsv($handle);
        
        $imported = 0;
        while (($data = fgetcsv($handle)) !== FALSE) {
            if (count($data) >= 8) { // Ensure minimum required columns
                $business = [
                    'name' => $data[0],
                    'category' => $data[1],
                    'cuisine' => $data[2],
                    'city' => $data[3],
                    'address' => $data[4],
                    'rating' => (float)$data[5],
                    'open_days' => $data[6],
                    'delivery' => (int)$data[7],
                    'description' => isset($data[8]) ? $data[8] : ''
                ];
                
                if ($this->Business_model->insert_business($business)) {
                    $imported++;
                }
            }
        }
        
        fclose($handle);
        echo "Imported {$imported} businesses from CSV.\n";
    }
    
    /**
     * Import knowledge from CSV file
     */
    public function import_knowledge_csv($file_path = null) {
        if (!$file_path) {
            echo "Usage: /admin/data_seeder/import_knowledge_csv/path_to_file.csv\n";
            return;
        }
        
        $full_path = FCPATH . $file_path;
        
        if (!file_exists($full_path)) {
            echo "File not found: {$full_path}\n";
            return;
        }
        
        $handle = fopen($full_path, 'r');
        if (!$handle) {
            echo "Could not open file: {$full_path}\n";
            return;
        }
        
        // Skip header row
        $header = fgetcsv($handle);
        
        $imported = 0;
        while (($data = fgetcsv($handle)) !== FALSE) {
            if (count($data) >= 2) { // Ensure minimum required columns
                $knowledge = [
                    'title' => $data[0],
                    'body' => $data[1],
                    'tags' => isset($data[2]) ? $data[2] : ''
                ];
                
                if ($this->Knowledge_model->insert_knowledge($knowledge)) {
                    $imported++;
                }
            }
        }
        
        fclose($handle);
        echo "Imported {$imported} knowledge entries from CSV.\n";
    }
    
    /**
     * Simple admin check (implement proper authentication in production)
     */
    private function _is_admin() {
        // For development - allow all access
        // In production, implement proper authentication
        return true;
    }
}