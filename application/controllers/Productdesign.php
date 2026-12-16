<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Productdesign extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Productdesignmodel');
        $this->load->model('Base');
        $this->load->model('Company');
    }

    public function index()
    {
        $this->list_all();
    }

    public function add($id = 0)
    {
        $id = (int)$id;
        $data = [
            'edit_id'       => $id,
            'design'        => $id > 0 ? $this->Productdesignmodel->get_design($id) : null,
            'fg_products'   => $this->Productdesignmodel->get_fg_products(),
            'rm_wires'      => $this->Productdesignmodel->get_rm_wires(),
            'grades'        => $this->Productdesignmodel->get_active_grades(),
            'machine_types' => $this->Productdesignmodel->get_machine_types(),
            'sub_designs'   => $this->Productdesignmodel->get_sub_designs(2, $id),
            'next_codes'    => [
                1 => $this->Productdesignmodel->next_design_code(1),
                2 => $this->Productdesignmodel->next_design_code(2),
                3 => $this->Productdesignmodel->next_design_code(3),
            ],
            'prefill_fg_id' => (int)$this->input->get('fg_id'),
        ];
        $this->load->view('productdesign/entry', $data);
    }

    public function save()
    {
        $edit_id = (int)$this->input->post('edit_id');
        $res = $this->Productdesignmodel->save_design($this->input->post(), $edit_id);
        header('Content-Type: application/json');
        echo json_encode($res);
    }

    public function list_all()
    {
        $filters = [
            'tab'           => $this->input->get('tab') ?: 'all',
            'material_type' => $this->input->get('material_type') ?: '',
            'grade_id'      => $this->input->get('grade_id') ?: '',
            'status'        => $this->input->get('status') ?: '',
            'search'        => $this->input->get('search') ?: '',
        ];
        $data = [
            'designs' => $this->Productdesignmodel->list_designs($filters),
            'kpis'    => $this->Productdesignmodel->get_summary_kpis(),
            'grades'  => $this->Productdesignmodel->get_active_grades(),
            'filters' => $filters,
        ];
        $this->load->view('productdesign/show', $data);
    }

    public function list_ajax()
    {
        $filters = [
            'tab'           => $this->input->post('tab') ?: 'all',
            'material_type' => $this->input->post('material_type') ?: '',
            'grade_id'      => $this->input->post('grade_id') ?: '',
            'status'        => $this->input->post('status') ?: '',
            'search'        => $this->input->post('search') ?: '',
        ];
        $data = [
            'designs' => $this->Productdesignmodel->list_designs($filters),
        ];
        $this->load->view('productdesign/show_table', $data);
    }

    public function view($id = 0)
    {
        $exploded = $this->Productdesignmodel->explode_design((int)$id);
        if (empty($exploded)) {
            echo '<div class="alert alert-danger m-3">Product Design not found.</div>';
            return;
        }
        $this->load->view('productdesign/view_detail', $exploded);
    }

    public function modal_view($id = 0)
    {
        $exploded = $this->Productdesignmodel->explode_design((int)$id);
        if (empty($exploded)) {
            echo '<div style="padding:20px; text-align:center; color:#ef4444; font-weight:700;">Product Design not found.</div>';
            return;
        }
        $this->load->view('productdesign/modal_view', $exploded);
    }

    public function print_design($id = 0)
    {
        $exploded = $this->Productdesignmodel->explode_design((int)$id);
        if (empty($exploded)) {
            show_error('Product Design not found.', 404);
            return;
        }
        $cid = $this->Productdesignmodel->get_company_id();
        $company = $this->db->where('company_id', $cid)->get('company')->row_array();
        if (empty($company)) {
            $company = $this->db->limit(1)->get('company')->row_array();
        }
        $exploded['company'] = $company ?: [];
        $this->load->view('productdesign/print', $exploded);
    }

    public function delete($id = 0)
    {
        $res = $this->Productdesignmodel->delete_design((int)$id);
        header('Content-Type: application/json');
        echo json_encode($res);
    }

    public function toggle_status($id = 0)
    {
        $res = $this->Productdesignmodel->toggle_status((int)$id);
        header('Content-Type: application/json');
        echo json_encode($res);
    }

    public function get_design_json($id = 0)
    {
        $exploded = $this->Productdesignmodel->explode_design((int)$id);
        header('Content-Type: application/json');
        echo json_encode($exploded ?: ['error' => 'Not found']);
    }
}
