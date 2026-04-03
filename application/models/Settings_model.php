<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Settings_model extends CI_Model
{
    /** @var string */
    private $_table = 'notification_settings';

    /** @var string */
    private $_audit_table = 'settings_audit_log';

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->config->load('notification', TRUE);
    }

    // ------------------------------------------------------------------
    //  Read
    // ------------------------------------------------------------------

    /**
     * Get a plain-text setting value (non-encrypted settings only).
     *
     * @param string $key
     * @return string|null
     */
    public function get_setting($key)
    {
        $row = $this->db->select('setting_value, is_encrypted')
            ->from($this->_table)
            ->where('setting_key', $key)
            ->limit(1)
            ->get()
            ->row();

        if ($row === NULL) {
            return NULL;
        }

        // Never return encrypted values through the plain getter.
        if ((int) $row->is_encrypted === 1) {
            return NULL;
        }

        return $row->setting_value;
    }

    /**
     * Get a masked version of an encrypted setting (e.g., "ACxx****xxAf").
     *
     * @param string $key
     * @return string|null
     */
    public function get_masked_setting($key)
    {
        $decrypted = $this->get_decrypted_setting($key);

        if ($decrypted === NULL || $decrypted === '') {
            return NULL;
        }

        return $this->_mask_value($decrypted);
    }

    /**
     * Return the `updated_at` timestamp for a setting.
     *
     * @param string $key
     * @return string|null
     */
    public function get_setting_updated_at($key)
    {
        $row = $this->db->select('updated_at')
            ->from($this->_table)
            ->where('setting_key', $key)
            ->limit(1)
            ->get()
            ->row();

        return $row ? $row->updated_at : NULL;
    }

    /**
     * Decrypt and return a stored encrypted setting.
     * This should only be used internally for operations like connection testing.
     *
     * @param string $key
     * @return string|null
     */
    public function get_decrypted_setting($key)
    {
        $row = $this->db->select('setting_value, is_encrypted')
            ->from($this->_table)
            ->where('setting_key', $key)
            ->limit(1)
            ->get()
            ->row();

        if ($row === NULL || $row->setting_value === NULL) {
            return NULL;
        }

        if ((int) $row->is_encrypted === 1) {
            return $this->_decrypt($row->setting_value);
        }

        return $row->setting_value;
    }

    // ------------------------------------------------------------------
    //  Write
    // ------------------------------------------------------------------

    /**
     * Save a plain-text setting value.
     *
     * @param string $key
     * @param string $value
     * @return bool
     */
    public function save_setting($key, $value)
    {
        $exists = $this->db->where('setting_key', $key)->count_all_results($this->_table) > 0;

        $data = [
            'setting_value' => $value,
            'is_encrypted'  => 0,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        if ($exists) {
            return $this->db->where('setting_key', $key)->update($this->_table, $data);
        }

        $data['setting_key'] = $key;
        $data['created_at']  = date('Y-m-d H:i:s');
        return $this->db->insert($this->_table, $data);
    }

    /**
     * Encrypt and store an API key.
     *
     * @param string $key
     * @param string $plain_value
     * @return bool
     */
    public function save_encrypted_setting($key, $plain_value)
    {
        $encrypted = $this->_encrypt($plain_value);
        $exists    = $this->db->where('setting_key', $key)->count_all_results($this->_table) > 0;

        $data = [
            'setting_value' => $encrypted,
            'is_encrypted'  => 1,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        if ($exists) {
            return $this->db->where('setting_key', $key)->update($this->_table, $data);
        }

        $data['setting_key'] = $key;
        $data['created_at']  = date('Y-m-d H:i:s');
        return $this->db->insert($this->_table, $data);
    }

    // ------------------------------------------------------------------
    //  Audit Log
    // ------------------------------------------------------------------

    /**
     * Write an entry to the settings audit log.
     *
     * @param int    $admin_user_id
     * @param string $setting_key
     * @param string $old_value
     * @param string $new_value
     * @return bool
     */
    public function write_audit_log($admin_user_id, $setting_key, $old_value, $new_value)
    {
        return $this->db->insert($this->_audit_table, [
            'admin_user_id' => (int) $admin_user_id,
            'setting_key'   => $setting_key,
            'old_value'     => $old_value,
            'new_value'     => $new_value,
            'changed_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Get recent audit log entries.
     *
     * @param int $limit
     * @return array
     */
    public function get_audit_log($limit = 50)
    {
        return $this->db->select('a.*, u.username')
            ->from("{$this->_audit_table} a")
            ->join('users u', 'u.id = a.admin_user_id', 'left')
            ->order_by('a.changed_at', 'DESC')
            ->limit($limit)
            ->get()
            ->result();
    }

    // ------------------------------------------------------------------
    //  Encryption Helpers
    // ------------------------------------------------------------------

    /**
     * Encrypt a value using AES-256-CBC.
     *
     * @param string $plain
     * @return string  Base64-encoded IV + ciphertext
     */
    private function _encrypt($plain)
    {
        $key    = $this->_get_encryption_key();
        $cipher = $this->config->item('notification_encryption_cipher', 'notification');
        $iv_len = openssl_cipher_iv_length($cipher);
        $iv     = openssl_random_pseudo_bytes($iv_len);

        $encrypted = openssl_encrypt($plain, $cipher, $key, OPENSSL_RAW_DATA, $iv);

        // Store IV + ciphertext together, base64-encoded.
        return base64_encode($iv . $encrypted);
    }

    /**
     * Decrypt a stored value.
     *
     * @param string $stored  Base64-encoded IV + ciphertext
     * @return string|null
     */
    private function _decrypt($stored)
    {
        $key    = $this->_get_encryption_key();
        $cipher = $this->config->item('notification_encryption_cipher', 'notification');
        $raw    = base64_decode($stored, TRUE);

        if ($raw === FALSE) {
            return NULL;
        }

        $iv_len    = openssl_cipher_iv_length($cipher);
        $iv        = substr($raw, 0, $iv_len);
        $encrypted = substr($raw, $iv_len);

        $decrypted = openssl_decrypt($encrypted, $cipher, $key, OPENSSL_RAW_DATA, $iv);

        return ($decrypted !== FALSE) ? $decrypted : NULL;
    }

    /**
     * Derive a binary key from the configured hex key.
     *
     * @return string
     */
    private function _get_encryption_key()
    {
        $hex_key = $this->config->item('notification_encryption_key', 'notification');
        return hex2bin($hex_key) ?: hash('sha256', $hex_key, TRUE);
    }

    /**
     * Mask a value, showing only a short prefix and suffix.
     * Example: "ACe1234567890abcdef" => "ACe1************cdef"
     *
     * @param string $value
     * @return string
     */
    private function _mask_value($value)
    {
        $prefix_len = (int) $this->config->item('key_mask_prefix_len', 'notification') ?: 4;
        $suffix_len = (int) $this->config->item('key_mask_suffix_len', 'notification') ?: 4;
        $total      = mb_strlen($value);

        if ($total <= ($prefix_len + $suffix_len)) {
            return str_repeat('*', $total);
        }

        $prefix  = mb_substr($value, 0, $prefix_len);
        $suffix  = mb_substr($value, -$suffix_len);
        $masked  = str_repeat('*', $total - $prefix_len - $suffix_len);

        return $prefix . $masked . $suffix;
    }
}
