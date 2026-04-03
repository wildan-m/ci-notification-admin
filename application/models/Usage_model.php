<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Usage_model extends CI_Model
{
    /** @var string */
    private $_table = 'notification_usage_logs';

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    // ------------------------------------------------------------------
    //  Message / Token Counts
    // ------------------------------------------------------------------

    /**
     * Total messages (rows) within a period.
     *
     * @param string $period  'today' or 'month'
     * @return int
     */
    public function get_message_count($period = 'month')
    {
        $this->_apply_period_filter($period);
        return (int) $this->db->count_all_results($this->_table);
    }

    /**
     * Sum of tokens_used within a period.
     *
     * @param string $period
     * @return int
     */
    public function get_tokens_used($period = 'month')
    {
        $this->_apply_period_filter($period);
        $row = $this->db->select_sum('tokens_used')
            ->from($this->_table)
            ->get()
            ->row();

        return (int) ($row->tokens_used ?? 0);
    }

    // ------------------------------------------------------------------
    //  Failure Counts
    // ------------------------------------------------------------------

    /**
     * Count of failed requests within a period.
     *
     * @param string $period
     * @return int
     */
    public function get_failure_count($period = 'month')
    {
        $this->_apply_period_filter($period);
        $this->db->where('success', 0);
        return (int) $this->db->count_all_results($this->_table);
    }

    // ------------------------------------------------------------------
    //  Response Time
    // ------------------------------------------------------------------

    /**
     * Average response time in milliseconds within a period.
     *
     * @param string $period
     * @return float
     */
    public function get_avg_response_time($period = 'month')
    {
        $this->_apply_period_filter($period);
        $row = $this->db->select_avg('response_time_ms', 'avg_ms')
            ->from($this->_table)
            ->get()
            ->row();

        return round((float) ($row->avg_ms ?? 0), 1);
    }

    // ------------------------------------------------------------------
    //  Breakdowns
    // ------------------------------------------------------------------

    /**
     * Get usage breakdown by provider.
     *
     * @param string $period
     * @return array  Each element: { provider, total, success_count, failure_count, avg_ms }
     */
    public function get_breakdown_by_provider($period = 'month')
    {
        $this->_apply_period_filter($period);

        return $this->db
            ->select('provider')
            ->select('COUNT(*) AS total', FALSE)
            ->select('SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) AS success_count', FALSE)
            ->select('SUM(CASE WHEN success = 0 THEN 1 ELSE 0 END) AS failure_count', FALSE)
            ->select('ROUND(AVG(response_time_ms), 1) AS avg_ms', FALSE)
            ->from($this->_table)
            ->group_by('provider')
            ->get()
            ->result();
    }

    /**
     * Get usage breakdown by user.
     *
     * @param string $period
     * @param int    $limit
     * @return array
     */
    public function get_breakdown_by_user($period = 'month', $limit = 20)
    {
        $this->_apply_period_filter($period);

        return $this->db
            ->select('user_id')
            ->select('COUNT(*) AS total', FALSE)
            ->select('SUM(tokens_used) AS tokens', FALSE)
            ->from($this->_table)
            ->group_by('user_id')
            ->order_by('total', 'DESC')
            ->limit($limit)
            ->get()
            ->result();
    }

    /**
     * Get daily message counts for the current month.
     *
     * @return array  Each element: { day, total }
     */
    public function get_daily_breakdown()
    {
        return $this->db
            ->select('DATE(created_at) AS day', FALSE)
            ->select('COUNT(*) AS total', FALSE)
            ->from($this->_table)
            ->where('MONTH(created_at) = MONTH(CURDATE())', NULL, FALSE)
            ->where('YEAR(created_at) = YEAR(CURDATE())', NULL, FALSE)
            ->group_by('DATE(created_at)')
            ->order_by('day', 'ASC')
            ->get()
            ->result();
    }

    /**
     * Get total request count within a period.
     *
     * @param string $period
     * @return int
     */
    public function get_request_count($period = 'month')
    {
        return $this->get_message_count($period);
    }

    // ------------------------------------------------------------------
    //  Private Helpers
    // ------------------------------------------------------------------

    /**
     * Apply a date filter on created_at to the active query builder.
     *
     * @param string $period  'today' or 'month'
     */
    private function _apply_period_filter($period)
    {
        switch ($period) {
            case 'today':
                $this->db->where('DATE(created_at) = CURDATE()', NULL, FALSE);
                break;

            case 'month':
            default:
                $this->db->where('MONTH(created_at) = MONTH(CURDATE())', NULL, FALSE);
                $this->db->where('YEAR(created_at) = YEAR(CURDATE())', NULL, FALSE);
                break;
        }
    }
}
