<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Business_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->database();
    }

    /**
     * Get all businesses with optional filters
     */
    public function get_businesses($filters = []) {
        $this->db->select('*');
        $this->db->from('businesses');
        
        // Apply filters
        if (!empty($filters['city'])) {
            $this->db->like('city', $filters['city'], 'both');
        }
        
        if (!empty($filters['cuisine'])) {
            $this->db->like('cuisine', $filters['cuisine'], 'both');
        }
        
        if (!empty($filters['category'])) {
            $this->db->like('category', $filters['category'], 'both');
        }
        
        if (!empty($filters['rating'])) {
            $this->db->where('rating >=', $filters['rating']);
        }
        
        if (isset($filters['delivery']) && $filters['delivery'] !== null) {
            $this->db->where('delivery', $filters['delivery']);
        }
        
        $this->db->order_by('rating', 'DESC');
        $this->db->limit(20); // Limit results
        
        return $this->db->get()->result_array();
    }

    /**
     * Get a single business by ID
     */
    public function get_business($id) {
        return $this->db->get_where('businesses', ['id' => $id])->row_array();
    }

    /**
     * Insert new business
     */
    public function insert_business($data) {
        return $this->db->insert('businesses', $data);
    }

    /**
     * Update business
     */
    public function update_business($id, $data) {
        $this->db->where('id', $id);
        return $this->db->update('businesses', $data);
    }

    /**
     * Delete business
     */
    public function delete_business($id) {
        return $this->db->delete('businesses', ['id' => $id]);
    }

    /**
     * Search businesses by text (for fallback when vector search fails)
     */
    public function search_businesses($query, $limit = 10) {
        $this->db->select('*');
        $this->db->from('businesses');
        $this->db->group_start();
        $this->db->like('name', $query);
        $this->db->or_like('description', $query);
        $this->db->or_like('cuisine', $query);
        $this->db->or_like('category', $query);
        $this->db->group_end();
        $this->db->order_by('rating', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result_array();
    }

    /**
     * Get businesses for vector embedding (with text content)
     */
    public function get_businesses_for_embedding() {
        $this->db->select('id, name, category, cuisine, city, address, rating, description, delivery');
        $this->db->from('businesses');
        return $this->db->get()->result_array();
    }

    /**
     * Get business count
     */
    public function get_business_count() {
        return $this->db->count_all('businesses');
    }

    /**
     * Get unique cities
     */
    public function get_cities() {
        $this->db->select('DISTINCT city');
        $this->db->from('businesses');
        $this->db->where('city IS NOT NULL');
        $this->db->order_by('city');
        $query = $this->db->get();
        return array_column($query->result_array(), 'city');
    }

    /**
     * Get unique cuisines
     */
    public function get_cuisines() {
        $this->db->select('DISTINCT cuisine');
        $this->db->from('businesses');
        $this->db->where('cuisine IS NOT NULL');
        $this->db->order_by('cuisine');
        $query = $this->db->get();
        return array_column($query->result_array(), 'cuisine');
    }

    /**
     * Get unique categories
     */
    public function get_categories() {
        $this->db->select('DISTINCT category');
        $this->db->from('businesses');
        $this->db->where('category IS NOT NULL');
        $this->db->order_by('category');
        $query = $this->db->get();
        return array_column($query->result_array(), 'category');
    }
}