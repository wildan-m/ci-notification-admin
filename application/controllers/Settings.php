<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Settings extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(['session', 'form_validation']);
        $this->load->helper(['url', 'form']);
        $this->load->model(['Settings_model', 'Usage_model']);
        $this->config->load('notification', TRUE);

        $this->_require_auth();
    }

    // ------------------------------------------------------------------
    //  Dashboard
    // ------------------------------------------------------------------

    /**
     * Usage metrics dashboard.
     */
    public function index()
    {
        $monthly_cap = (int) $this->Settings_model->get_setting('monthly_message_cap')
            ?: $this->config->item('default_monthly_message_cap', 'notification');

        $alert_pct = (int) $this->Settings_model->get_setting('alert_threshold_pct')
            ?: $this->config->item('default_alert_threshold_pct', 'notification');

        $messages_today = $this->Usage_model->get_message_count('today');
        $messages_month = $this->Usage_model->get_message_count('month');

        $data = [
            'title'            => 'Dashboard',
            'messages_today'   => $messages_today,
            'messages_month'   => $messages_month,
            'failures_today'   => $this->Usage_model->get_failure_count('today'),
            'failures_month'   => $this->Usage_model->get_failure_count('month'),
            'avg_response'     => $this->Usage_model->get_avg_response_time('month'),
            'by_provider'      => $this->Usage_model->get_breakdown_by_provider('month'),
            'monthly_cap'      => $monthly_cap,
            'alert_pct'        => $alert_pct,
            'near_cap'         => ($monthly_cap > 0 && $messages_month >= ($monthly_cap * $alert_pct / 100)),
            'cap_exceeded'     => ($monthly_cap > 0 && $messages_month >= $monthly_cap),
        ];

        $this->load->view('settings/dashboard', $data);
    }

    // ------------------------------------------------------------------
    //  API Keys
    // ------------------------------------------------------------------

    /**
     * Display API key management page.
     */
    public function api_keys()
    {
        $data = [
            'title' => 'API Keys',
            'keys'  => [
                'twilio_account_sid' => [
                    'label'        => 'Twilio Account SID',
                    'masked_value' => $this->Settings_model->get_masked_setting('twilio_account_sid'),
                    'updated_at'   => $this->Settings_model->get_setting_updated_at('twilio_account_sid'),
                ],
                'twilio_auth_token' => [
                    'label'        => 'Twilio Auth Token',
                    'masked_value' => $this->Settings_model->get_masked_setting('twilio_auth_token'),
                    'updated_at'   => $this->Settings_model->get_setting_updated_at('twilio_auth_token'),
                ],
                'sendgrid_api_key' => [
                    'label'        => 'SendGrid API Key',
                    'masked_value' => $this->Settings_model->get_masked_setting('sendgrid_api_key'),
                    'updated_at'   => $this->Settings_model->get_setting_updated_at('sendgrid_api_key'),
                ],
            ],
            'success' => $this->session->flashdata('key_success'),
            'error'   => $this->session->flashdata('key_error'),
        ];

        $this->load->view('settings/api_keys', $data);
    }

    /**
     * Store an encrypted API key.
     */
    public function save_key()
    {
        $this->_require_role('admin');

        $this->form_validation->set_rules('key_name', 'Key Name', 'required|in_list[twilio_account_sid,twilio_auth_token,sendgrid_api_key]');
        $this->form_validation->set_rules('key_value', 'Key Value', 'required|min_length[8]|max_length[512]');

        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('key_error', validation_errors());
            redirect('settings/api_keys');
            return;
        }

        $key_name  = $this->input->post('key_name', TRUE);
        $key_value = $this->input->post('key_value');

        $old_masked = $this->Settings_model->get_masked_setting($key_name);

        $this->Settings_model->save_encrypted_setting($key_name, $key_value);

        $new_masked = $this->Settings_model->get_masked_setting($key_name);
        $this->Settings_model->write_audit_log(
            $this->session->userdata('user_id'),
            $key_name,
            $old_masked ?: '(empty)',
            $new_masked
        );

        $this->session->set_flashdata('key_success', 'Key updated successfully.');
        redirect('settings/api_keys');
    }

    /**
     * AJAX: Test provider connection. Returns JSON with success/failure only.
     */
    public function test_connection()
    {
        if ( ! $this->input->is_ajax_request()) {
            show_404();
            return;
        }

        $provider = $this->input->post('provider', TRUE);

        if ( ! in_array($provider, ['twilio', 'sendgrid'], TRUE)) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode(['success' => FALSE, 'message' => 'Unknown provider.']));
            return;
        }

        $result = $this->_test_provider_connection($provider);

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'success' => $result['success'],
                'message' => $result['success'] ? 'Connection successful.' : 'Connection failed.',
            ]));
    }

    // ------------------------------------------------------------------
    //  Feature Toggles
    // ------------------------------------------------------------------

    /**
     * Display feature toggles page.
     */
    public function toggles()
    {
        $data = [
            'title'             => 'Feature Toggles',
            'global_kill_switch' => (bool) $this->Settings_model->get_setting('global_kill_switch'),
            'sms_enabled'       => (bool) $this->Settings_model->get_setting('sms_enabled'),
            'email_enabled'     => (bool) $this->Settings_model->get_setting('email_enabled'),
            'success'           => $this->session->flashdata('toggle_success'),
        ];

        $this->load->view('settings/toggles', $data);
    }

    /**
     * Save toggle states.
     */
    public function save_toggles()
    {
        $this->_require_role('admin');

        $toggles = [
            'global_kill_switch' => $this->input->post('global_kill_switch') ? '1' : '0',
            'sms_enabled'        => $this->input->post('sms_enabled') ? '1' : '0',
            'email_enabled'      => $this->input->post('email_enabled') ? '1' : '0',
        ];

        $admin_id = $this->session->userdata('user_id');

        foreach ($toggles as $key => $new_value) {
            $old_value = $this->Settings_model->get_setting($key) ?: '0';

            if ($old_value !== $new_value) {
                $this->Settings_model->save_setting($key, $new_value);
                $this->Settings_model->write_audit_log($admin_id, $key, $old_value, $new_value);
            }
        }

        $this->session->set_flashdata('toggle_success', 'Toggles updated.');
        redirect('settings/toggles');
    }

    // ------------------------------------------------------------------
    //  Rate Limits
    // ------------------------------------------------------------------

    /**
     * Display rate limits and caps page.
     */
    public function limits()
    {
        $defaults = $this->config->item('notification');

        $data = [
            'title'              => 'Rate Limits',
            'monthly_message_cap' => $this->Settings_model->get_setting('monthly_message_cap')
                ?: $defaults['default_monthly_message_cap'],
            'per_user_rate_limit' => $this->Settings_model->get_setting('per_user_rate_limit')
                ?: $defaults['default_per_user_rate_limit'],
            'alert_threshold_pct' => $this->Settings_model->get_setting('alert_threshold_pct')
                ?: $defaults['default_alert_threshold_pct'],
            'success' => $this->session->flashdata('limits_success'),
            'error'   => $this->session->flashdata('limits_error'),
        ];

        $this->load->view('settings/limits', $data);
    }

    /**
     * Save rate limit settings.
     */
    public function save_limits()
    {
        $this->_require_role('admin');

        $this->form_validation->set_rules('monthly_message_cap', 'Monthly Cap', 'required|integer|greater_than[0]');
        $this->form_validation->set_rules('per_user_rate_limit', 'Per-User Rate Limit', 'required|integer|greater_than[0]');
        $this->form_validation->set_rules('alert_threshold_pct', 'Alert Threshold', 'required|integer|greater_than[0]|less_than_equal_to[100]');

        if ($this->form_validation->run() === FALSE) {
            $this->session->set_flashdata('limits_error', validation_errors());
            redirect('settings/limits');
            return;
        }

        $fields = ['monthly_message_cap', 'per_user_rate_limit', 'alert_threshold_pct'];
        $admin_id = $this->session->userdata('user_id');

        foreach ($fields as $field) {
            $new_value = $this->input->post($field, TRUE);
            $old_value = $this->Settings_model->get_setting($field);

            if ($old_value !== $new_value) {
                $this->Settings_model->save_setting($field, $new_value);
                $this->Settings_model->write_audit_log($admin_id, $field, $old_value ?: '(empty)', $new_value);
            }
        }

        $this->session->set_flashdata('limits_success', 'Limits updated.');
        redirect('settings/limits');
    }

    // ------------------------------------------------------------------
    //  Private Helpers
    // ------------------------------------------------------------------

    /**
     * Redirect unauthenticated users to login.
     */
    private function _require_auth()
    {
        if ($this->session->userdata('logged_in') !== TRUE) {
            redirect('auth');
        }
    }

    /**
     * Abort if the current user does not hold the required role.
     *
     * @param string $role
     */
    private function _require_role($role)
    {
        if ($this->session->userdata('role') !== $role) {
            show_error('You do not have permission to perform this action.', 403);
        }
    }

    /**
     * Test connectivity to a notification provider.
     *
     * @param string $provider  'twilio' or 'sendgrid'
     * @return array  ['success' => bool]
     */
    private function _test_provider_connection($provider)
    {
        if ($provider === 'twilio') {
            return $this->_test_twilio();
        }

        if ($provider === 'sendgrid') {
            return $this->_test_sendgrid();
        }

        return ['success' => FALSE];
    }

    /**
     * Verify Twilio credentials by calling the account endpoint.
     *
     * @return array
     */
    private function _test_twilio()
    {
        $sid   = $this->Settings_model->get_decrypted_setting('twilio_account_sid');
        $token = $this->Settings_model->get_decrypted_setting('twilio_auth_token');

        if (empty($sid) || empty($token)) {
            return ['success' => FALSE];
        }

        $base = $this->config->item('twilio_api_base', 'notification');
        $url  = rtrim($base, '/') . '/Accounts/' . urlencode($sid) . '.json';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_USERPWD        => $sid . ':' . $token,
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => TRUE,
        ]);

        $response = curl_exec($ch);
        $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ['success' => ($code === 200)];
    }

    /**
     * Verify SendGrid credentials by calling the user profile endpoint.
     *
     * @return array
     */
    private function _test_sendgrid()
    {
        $api_key = $this->Settings_model->get_decrypted_setting('sendgrid_api_key');

        if (empty($api_key)) {
            return ['success' => FALSE];
        }

        $base = $this->config->item('sendgrid_api_base', 'notification');
        $url  = rtrim($base, '/') . '/user/profile';

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $api_key],
            CURLOPT_RETURNTRANSFER => TRUE,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => TRUE,
        ]);

        $response = curl_exec($ch);
        $code     = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return ['success' => ($code === 200)];
    }
}
