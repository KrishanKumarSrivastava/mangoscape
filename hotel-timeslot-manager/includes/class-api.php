<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * API Class - Handles REST API endpoints
 */
class HTM_API {
    private $namespace = 'htm/v1';
    private $base = 'timeslots';

    public function __construct() {
        add_action('rest_api_init', array($this, 'register_routes'));
    }

    public function register_routes() {
        // List and create timeslots
        register_rest_route($this->namespace, '/' . $this->base, array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_timeslots'),
                'permission_callback' => array($this, 'check_permission')
            ),
            array(
                'methods' => 'POST',
                'callback' => array($this, 'create_timeslot'),
                'permission_callback' => array($this, 'check_permission')
            )
        ));

        // Get, update, delete single timeslot
        register_rest_route($this->namespace, '/' . $this->base . '/(?P<id>\d+)', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_timeslot'),
                'permission_callback' => array($this, 'check_permission')
            ),
            array(
                'methods' => 'POST',
                'callback' => array($this, 'update_timeslot'),
                'permission_callback' => array($this, 'check_permission')
            ),
            array(
                'methods' => 'DELETE',
                'callback' => array($this, 'delete_timeslot'),
                'permission_callback' => array($this, 'check_permission')
            )
        ));

        // Get timeslot history
        register_rest_route($this->namespace, '/' . $this->base . '/(?P<id>\d+)/history', array(
            array(
                'methods' => 'GET',
                'callback' => array($this, 'get_timeslot_history'),
                'permission_callback' => array($this, 'check_permission')
            )
        ));
    }

    public function check_permission() {
        return current_user_can('manage_options');
    }

    public function get_timeslots($request) {
        $params = $request->get_query_params();
        
        $args = array(
            'property_id' => intval($params['property_id'] ?? 0),
            'status' => sanitize_text_field($params['status'] ?? ''),
            'limit' => intval($params['limit'] ?? 50),
            'offset' => intval($params['offset'] ?? 0)
        );
        
        $timeslots = HTM_Database::get_timeslots($args);
        return new WP_REST_Response($timeslots, 200);
    }

    public function get_timeslot($request) {
        $id = intval($request['id']);
        $timeslot = HTM_Database::get_timeslot($id);
        
        if (!$timeslot) {
            return new WP_REST_Response(array('error' => 'Timeslot not found'), 404);
        }
        
        return new WP_REST_Response($timeslot, 200);
    }

    public function create_timeslot($request) {
        $params = $request->get_json_params();
        
        $data = array(
            'property_id' => intval($params['property_id'] ?? 0),
            'guest_name' => sanitize_text_field($params['guest_name'] ?? ''),
            'guest_email' => sanitize_email($params['guest_email'] ?? ''),
            'guest_phone' => sanitize_text_field($params['guest_phone'] ?? ''),
            'check_in_date' => sanitize_text_field($params['check_in_date'] ?? ''),
            'check_in_time' => sanitize_text_field($params['check_in_time'] ?? ''),
            'check_out_date' => sanitize_text_field($params['check_out_date'] ?? ''),
            'check_out_time' => sanitize_text_field($params['check_out_time'] ?? ''),
            'status' => sanitize_text_field($params['status'] ?? 'pending'),
            'notes' => sanitize_textarea_field($params['notes'] ?? '')
        );
        
        $id = HTM_Database::insert_timeslot($data);
        
        if ($id) {
            $timeslot = HTM_Database::get_timeslot($id);
            return new WP_REST_Response($timeslot, 201);
        }
        
        return new WP_REST_Response(array('error' => 'Failed to create timeslot'), 400);
    }

    public function update_timeslot($request) {
        $id = intval($request['id']);
        $params = $request->get_json_params();
        
        $data = array(
            'property_id' => intval($params['property_id'] ?? 0),
            'guest_name' => sanitize_text_field($params['guest_name'] ?? ''),
            'guest_email' => sanitize_email($params['guest_email'] ?? ''),
            'guest_phone' => sanitize_text_field($params['guest_phone'] ?? ''),
            'check_in_date' => sanitize_text_field($params['check_in_date'] ?? ''),
            'check_in_time' => sanitize_text_field($params['check_in_time'] ?? ''),
            'check_out_date' => sanitize_text_field($params['check_out_date'] ?? ''),
            'check_out_time' => sanitize_text_field($params['check_out_time'] ?? ''),
            'status' => sanitize_text_field($params['status'] ?? 'pending'),
            'notes' => sanitize_textarea_field($params['notes'] ?? '')
        );
        
        $result = HTM_Database::update_timeslot($id, $data);
        
        if ($result) {
            $timeslot = HTM_Database::get_timeslot($id);
            return new WP_REST_Response($timeslot, 200);
        }
        
        return new WP_REST_Response(array('error' => 'Failed to update timeslot'), 400);
    }

    public function delete_timeslot($request) {
        $id = intval($request['id']);
        $result = HTM_Database::delete_timeslot($id);
        
        if ($result) {
            return new WP_REST_Response(array('success' => 'Timeslot deleted'), 200);
        }
        
        return new WP_REST_Response(array('error' => 'Failed to delete timeslot'), 400);
    }

    public function get_timeslot_history($request) {
        $id = intval($request['id']);
        $history = HTM_Database::get_history($id);
        return new WP_REST_Response($history, 200);
    }
}
