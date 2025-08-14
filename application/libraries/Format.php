<?php

defined('BASEPATH') OR exit('No direct script access allowed');

class Format {

    protected $_data = array();
    protected $_from_type = null;

    public function __construct($data = null, $from_type = null)
    {
        get_instance()->load->helper('inflector');
        $this->_data = $data;
        $this->_from_type = $from_type;
    }

    public function factory($data, $from_type = null)
    {
        return new static($data, $from_type);
    }

    public function to_array()
    {
        return (array) $this->_data;
    }

    public function to_json()
    {
        return json_encode($this->_data);
    }

    public function to_serialized()
    {
        return serialize($this->_data);
    }

    public function to_xml($xml = null, $node_name = 'root')
    {
        if ($xml === null) {
            $xml = new SimpleXMLElement('<?xml version="1.0"?><'.$node_name.' />');
        }

        foreach ((array) $this->_data as $key => $value) {
            $key = is_numeric($key) ? 'item'.$key : $key;

            if (is_array($value) || is_object($value)) {
                $node = $xml->addChild($key);
                $node = self::to_xml($value, $node);
            } else {
                $xml->addChild($key, htmlspecialchars((string) $value));
            }
        }

        return $xml->asXML();
    }
}