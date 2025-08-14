<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Knowledge_model extends CI_Model {

    public function __construct() {
        parent::__construct();
        $this->load->database();
    }

    /**
     * Get all knowledge base entries
     */
    public function get_knowledge_entries($limit = 100, $offset = 0) {
        $this->db->select('*');
        $this->db->from('knowledge_base');
        $this->db->order_by('created_at', 'DESC');
        $this->db->limit($limit, $offset);
        
        return $this->db->get()->result_array();
    }

    /**
     * Get a single knowledge entry by ID
     */
    public function get_knowledge_entry($id) {
        return $this->db->get_where('knowledge_base', ['id' => $id])->row_array();
    }

    /**
     * Insert new knowledge entry
     */
    public function insert_knowledge($data) {
        return $this->db->insert('knowledge_base', $data);
    }

    /**
     * Update knowledge entry
     */
    public function update_knowledge($id, $data) {
        $this->db->where('id', $id);
        return $this->db->update('knowledge_base', $data);
    }

    /**
     * Delete knowledge entry
     */
    public function delete_knowledge($id) {
        return $this->db->delete('knowledge_base', ['id' => $id]);
    }

    /**
     * Search knowledge base by text (for fallback when vector search fails)
     */
    public function search_knowledge($query, $limit = 10) {
        $this->db->select('*');
        $this->db->from('knowledge_base');
        $this->db->group_start();
        $this->db->like('title', $query);
        $this->db->or_like('body', $query);
        $this->db->or_like('tags', $query);
        $this->db->group_end();
        $this->db->order_by('created_at', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result_array();
    }

    /**
     * Get knowledge entries for vector embedding
     */
    public function get_knowledge_for_embedding() {
        $this->db->select('id, title, body, tags');
        $this->db->from('knowledge_base');
        return $this->db->get()->result_array();
    }

    /**
     * Get knowledge entry count
     */
    public function get_knowledge_count() {
        return $this->db->count_all('knowledge_base');
    }

    /**
     * Get unique tags
     */
    public function get_tags() {
        $this->db->select('tags');
        $this->db->from('knowledge_base');
        $this->db->where('tags IS NOT NULL');
        $query = $this->db->get();
        
        $all_tags = [];
        foreach ($query->result_array() as $row) {
            if (!empty($row['tags'])) {
                $tags = explode(',', $row['tags']);
                foreach ($tags as $tag) {
                    $tag = trim($tag);
                    if (!empty($tag) && !in_array($tag, $all_tags)) {
                        $all_tags[] = $tag;
                    }
                }
            }
        }
        
        sort($all_tags);
        return $all_tags;
    }

    /**
     * Search by tags
     */
    public function get_by_tags($tags, $limit = 10) {
        if (empty($tags)) {
            return [];
        }
        
        $this->db->select('*');
        $this->db->from('knowledge_base');
        
        if (is_array($tags)) {
            $this->db->group_start();
            foreach ($tags as $tag) {
                $this->db->or_like('tags', trim($tag));
            }
            $this->db->group_end();
        } else {
            $this->db->like('tags', trim($tags));
        }
        
        $this->db->order_by('created_at', 'DESC');
        $this->db->limit($limit);
        
        return $this->db->get()->result_array();
    }

    /**
     * Batch insert knowledge entries
     */
    public function batch_insert_knowledge($data) {
        if (empty($data)) {
            return false;
        }
        
        return $this->db->insert_batch('knowledge_base', $data);
    }
}