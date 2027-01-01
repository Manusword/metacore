<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Metalcore ERP — Start-to-Finish Lot & Order Traceability Explorer Controller
 * Accessible via showPage('Traceability/index') or Welcome/home?Traceability/index
 */
class Traceability extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->session->userdata('login_emp_id')) {
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json');
                echo json_encode(array('status' => 'error', 'message' => 'Session expired. Please login again.'));
                exit;
            }
            redirect('Welcome/index');
        }
        $this->load->model('Traceabilitymodel');
    }

    private function ensure_spa($route)
    {
        if (!$this->input->is_ajax_request() && !isset($_REQUEST['standalone'])) {
            redirect('Welcome/home?' . $route);
            exit;
        }
    }

    /**
     * Main Traceability Explorer View
     */
    public function index()
    {
        $q         = trim((string)$this->input->get_post('q'));
        $seed_type = trim((string)$this->input->get_post('seed_type'));
        $seed_id   = intval($this->input->get_post('seed_id'));

        $route = 'Traceability/index';
        if ($q !== '') {
            $route .= '?q=' . rawurlencode($q);
        } elseif ($seed_type !== '' && $seed_id > 0) {
            $route .= '?seed_type=' . rawurlencode($seed_type) . '&seed_id=' . $seed_id;
        }
        $this->ensure_spa($route);

        $data = array();
        $data['company']       = $this->Traceabilitymodel->get_company_info();
        $data['recent_chips']  = $this->Traceabilitymodel->get_recent_chips();
        $data['initial_query'] = $q;
        $data['is_default']    = false;
        $data['candidates']    = array();
        $data['selected']      = null;
        $data['chain']         = null;

        if ($seed_type !== '' && $seed_id > 0) {
            $data['selected'] = array('seed_type' => $seed_type, 'seed_id' => $seed_id, 'query' => $q);
            $data['chain']    = $this->Traceabilitymodel->build_trace_chain($seed_type, $seed_id);
        } elseif ($q !== '') {
            $cands = $this->Traceabilitymodel->search_candidates($q);
            $data['candidates'] = $cands;
            if (!empty($cands)) {
                $top = $cands[0];
                $data['selected'] = $top;
                $data['chain']    = $this->Traceabilitymodel->build_trace_chain($top['seed_type'], $top['seed_id']);
            }
        } else {
            $def = $this->Traceabilitymodel->get_default_seed();
            if (!empty($def)) {
                $data['is_default']    = true;
                $data['initial_query'] = $def['query'];
                $data['selected']      = $def;
                $data['chain']         = $this->Traceabilitymodel->build_trace_chain($def['seed_type'], $def['seed_id']);
            }
        }

        $this->load->view('traceability/index', $data);
    }

    /**
     * AJAX Search & Trace Resolver
     * Accepts either (seed_type + seed_id) for exact chip/candidate click, or (q) for omni-search.
     */
    public function search_ajax()
    {
        header('Content-Type: application/json');

        $q         = trim((string)$this->input->get_post('q'));
        $seed_type = trim((string)$this->input->get_post('seed_type'));
        $seed_id   = intval($this->input->get_post('seed_id'));

        $allowed_types = array('order', 'plan', 'po', 'grn', 'rm_qc', 'issue', 'prod', 'spool', 'fg_qc', 'dispatch');
        if ($seed_type !== '' && !in_array($seed_type, $allowed_types, true)) {
            $seed_type = '';
            $seed_id = 0;
        }

        $candidates = array();
        if ($q !== '') {
            $candidates = $this->Traceabilitymodel->search_candidates($q);
        }

        $selected = null;
        $chain    = null;

        if ($seed_type !== '' && $seed_id > 0) {
            $selected = array('seed_type' => $seed_type, 'seed_id' => $seed_id, 'query' => $q);
            $chain    = $this->Traceabilitymodel->build_trace_chain($seed_type, $seed_id);
        } elseif (!empty($candidates)) {
            $selected = $candidates[0];
            $chain    = $this->Traceabilitymodel->build_trace_chain($selected['seed_type'], $selected['seed_id']);
        } elseif ($q === '') {
            $def = $this->Traceabilitymodel->get_default_seed();
            if (!empty($def)) {
                $selected = $def;
                $chain    = $this->Traceabilitymodel->build_trace_chain($def['seed_type'], $def['seed_id']);
            }
        }

        echo json_encode(array(
            'status'     => 'success',
            'query'      => $q,
            'candidates' => $candidates,
            'selected'   => $selected,
            'chain'      => $chain,
        ));
    }

    /**
     * AJAX Repeat-Order & Shopfloor Recipe Advisor (used by Customer Order & Production Entry forms)
     */
    public function product_recipe_ajax()
    {
        header('Content-Type: application/json');
        $fg_product_id = intval($this->input->get_post('product_id'));
        $grade_id      = intval($this->input->get_post('grade_id'));
        $customer_id   = intval($this->input->get_post('customer_id'));
        $design_id     = intval($this->input->get_post('design_id'));

        $advisor = $this->Traceabilitymodel->get_product_recipe_advisor($fg_product_id, $grade_id, $customer_id, $design_id);
        echo json_encode(array(
            'status'  => 'success',
            'advisor' => $advisor,
        ));
    }
}
