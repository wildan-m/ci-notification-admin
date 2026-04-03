<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library('session');
        $this->load->helper(['url', 'form']);
        $this->load->library('form_validation');
        $this->load->model('Settings_model');
    }

    /**
     * Display login form.
     */
    public function index()
    {
        if ($this->_is_logged_in()) {
            redirect('settings');
            return;
        }

        $data = [
            'title' => 'Login',
            'error' => $this->session->flashdata('login_error'),
        ];

        $this->load->view('auth/login', $data);
    }

    /**
     * Process login submission.
     */
    public function login()
    {
        if ($this->_is_logged_in()) {
            redirect('settings');
            return;
        }

        $this->form_validation->set_rules('username', 'Username', 'required|trim|max_length[100]');
        $this->form_validation->set_rules('password', 'Password', 'required|max_length[255]');

        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('login_error', 'Please enter your username and password.');
            redirect('auth');
            return;
        }

        $username = $this->input->post('username', TRUE);
        $password = $this->input->post('password');

        // Check lockout
        $attempts_key = 'login_attempts_' . md5($username);
        $lockout_key = 'login_lockout_' . md5($username);

        if ($this->session->userdata($lockout_key)) {
            $lockout_until = $this->session->userdata($lockout_key);
            if (time() < $lockout_until) {
                $remaining = ceil(($lockout_until - time()) / 60);
                $this->session->set_flashdata('login_error', "Account locked. Try again in {$remaining} minute(s).");
                redirect('auth');
                return;
            }
            // Lockout expired
            $this->session->unset_userdata([$attempts_key, $lockout_key]);
        }

        $user = $this->_authenticate($username, $password);

        if ($user === NULL) {
            $attempts = (int) $this->session->userdata($attempts_key) + 1;
            $this->session->set_userdata($attempts_key, $attempts);

            $this->config->load('notification', TRUE);
            $max_attempts = $this->config->item('max_login_attempts', 'notification') ?: 5;
            $lockout_duration = $this->config->item('lockout_duration', 'notification') ?: 900;

            if ($attempts >= $max_attempts) {
                $this->session->set_userdata($lockout_key, time() + $lockout_duration);
                $this->session->set_flashdata('login_error', 'Too many failed attempts. Account locked temporarily.');
            } else {
                $this->session->set_flashdata('login_error', 'Invalid username or password.');
            }

            redirect('auth');
            return;
        }

        // Clear attempt counters
        $this->session->unset_userdata([$attempts_key, $lockout_key]);

        // Set session
        $this->session->set_userdata([
            'user_id'   => (int) $user->id,
            'username'  => $user->username,
            'role'      => $user->role,
            'logged_in' => TRUE,
        ]);

        $this->session->sess_regenerate(TRUE);

        redirect('settings');
    }

    /**
     * Destroy session and redirect to login.
     */
    public function logout()
    {
        $this->session->sess_destroy();
        redirect('auth');
    }

    /**
     * Authenticate username/password against the database.
     *
     * @param string $username
     * @param string $password
     * @return object|null
     */
    private function _authenticate($username, $password)
    {
        $this->load->database();

        $query = $this->db->select('id, username, password_hash, role')
            ->from('users')
            ->where('username', $username)
            ->limit(1)
            ->get();

        if ($query->num_rows() !== 1) {
            // Run password_verify anyway to prevent timing attacks
            password_verify($password, '$2y$10$dummyhashtopreventtimingattackpadding000000000000000');
            return NULL;
        }

        $user = $query->row();

        if ( ! password_verify($password, $user->password_hash)) {
            return NULL;
        }

        return $user;
    }

    /**
     * Check whether the current session is authenticated.
     *
     * @return bool
     */
    private function _is_logged_in()
    {
        return $this->session->userdata('logged_in') === TRUE;
    }
}
