<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

if (!function_exists('scholar_h')) {
    function scholar_h($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('scholar_money')) {
    function scholar_money($value)
    {
        return 'PHP ' . number_format((float) $value, 2);
    }
}

if (!function_exists('scholar_date')) {
    function scholar_date($value)
    {
        if (empty($value)) {
            return 'Not set';
        }

        return date('M d, Y', strtotime((string) $value));
    }
}

if (!function_exists('scholar_datetime')) {
    function scholar_datetime($value)
    {
        if (empty($value)) {
            return 'Not set';
        }

        return date('M d, Y g:i A', strtotime((string) $value));
    }
}

if (!function_exists('scholar_url')) {
    function scholar_url($path = '')
    {
        $path = trim((string) $path, '/');
        return $path === '' ? url('index.php') : url('index.php/' . $path);
    }
}

if (!function_exists('scholar_asset')) {
    function scholar_asset($path)
    {
        return url('public/' . ltrim((string) $path, '/'));
    }
}

if (!function_exists('scholar_external_url')) {
    function scholar_external_url($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }

        if (!preg_match('/^[a-z][a-z0-9+.-]*:\/\//i', $url)) {
            $url = 'https://' . ltrim($url, '/');
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $url : '';
    }
}

if (!function_exists('show_404')) {
    function show_404()
    {
        http_response_code(404);
        include APP_DIR . 'views/errors/404.php';
        exit;
    }
}

if (!function_exists('scholar_status_badge')) {
    function scholar_status_badge($status)
    {
        $classes = [
            'open' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'closed' => 'bg-zinc-100 text-zinc-700 ring-zinc-200',
            'archived' => 'bg-zinc-100 text-zinc-700 ring-zinc-200',
            'draft' => 'bg-zinc-100 text-zinc-700 ring-zinc-200',
            'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'submitted' => 'bg-cyan-50 text-cyan-700 ring-cyan-200',
            'under_review' => 'bg-sky-50 text-sky-700 ring-sky-200',
            'shortlisted' => 'bg-indigo-50 text-indigo-700 ring-indigo-200',
            'approved' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'rejected' => 'bg-rose-50 text-rose-700 ring-rose-200',
            'cancelled' => 'bg-zinc-100 text-zinc-700 ring-zinc-200',
            'withdrawn' => 'bg-zinc-100 text-zinc-700 ring-zinc-200',
            'active' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'inactive' => 'bg-zinc-100 text-zinc-700 ring-zinc-200',
            'banned' => 'bg-rose-50 text-rose-700 ring-rose-200',
            'published' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'not_submitted' => 'bg-zinc-100 text-zinc-700 ring-zinc-200',
            'verified' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'accepted' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        ];

        $class = $classes[$status] ?? 'bg-zinc-100 text-zinc-700 ring-zinc-200';

        return '<span class="uusf-badge ' . $class . '">' . scholar_h(ucwords(str_replace('_', ' ', (string) $status))) . '</span>';
    }
}

if (!function_exists('scholar_match_badge')) {
    function scholar_match_badge($match)
    {
        $label = $match['label'] ?? 'Not Eligible';
        $classes = [
            'Eligible' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
            'Possibly Eligible' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'Not Eligible' => 'bg-rose-50 text-rose-700 ring-rose-200',
        ];
        $class = $classes[$label] ?? $classes['Not Eligible'];

        return '<span class="uusf-badge ' . $class . '">' . scholar_h($label) . ' ' . scholar_h($match['percent'] ?? 0) . '%</span>';
    }
}

if (!function_exists('scholar_file_size')) {
    function scholar_file_size($bytes)
    {
        $bytes = (int) $bytes;
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1024 * 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }

        return number_format($bytes / 1024 / 1024, 1) . ' MB';
    }
}

if (!function_exists('scholar_initials')) {
    function scholar_initials($name)
    {
        $parts = preg_split('/\s+/', trim((string) $name));
        $letters = '';

        foreach ($parts as $part) {
            if ($part !== '') {
                $letters .= strtoupper(substr($part, 0, 1));
            }
            if (strlen($letters) === 2) {
                break;
            }
        }

        return $letters ?: 'SM';
    }
}

if (!function_exists('scholar_admin_review_actions')) {
    function scholar_admin_review_actions($status = null)
    {
        $actions = [
            'approve' => ['label' => 'Approve', 'target_status' => 'open'],
            'reject' => ['label' => 'Reject', 'target_status' => 'rejected'],
            'close' => ['label' => 'Close', 'target_status' => 'closed'],
            'archive' => ['label' => 'Archive', 'target_status' => 'archived'],
        ];

        $current_status = (string) ($status ?? '');

        foreach ($actions as &$action) {
            $action['disabled'] = $current_status !== '' && $current_status === $action['target_status'];
        }
        unset($action);

        return $actions;
    }
}

if (!function_exists('scholar_admin_action_status')) {
    function scholar_admin_action_status($action)
    {
        $actions = scholar_admin_review_actions();
        return $actions[(string) $action]['target_status'] ?? null;
    }
}

if (!function_exists('scholar_audit_action_badge')) {
    function scholar_audit_action_badge($action)
    {
        $action = (string) $action;
        $normalized = strtolower($action);
        $class = 'bg-zinc-100 text-zinc-700 ring-zinc-200';

        if (str_contains($normalized, 'login') || str_contains($normalized, 'logout')) {
            $class = 'bg-sky-50 text-sky-700 ring-sky-200';
        } elseif (str_contains($normalized, 'created') || str_contains($normalized, 'approved') || str_contains($normalized, 'registered')) {
            $class = 'bg-emerald-50 text-emerald-700 ring-emerald-200';
        } elseif (str_contains($normalized, 'reviewed') || str_contains($normalized, 'updated') || str_contains($normalized, 'submitted')) {
            $class = 'bg-amber-50 text-amber-700 ring-amber-200';
        } elseif (str_contains($normalized, 'deleted') || str_contains($normalized, 'rejected') || str_contains($normalized, 'banned')) {
            $class = 'bg-rose-50 text-rose-700 ring-rose-200';
        }

        return '<span class="uusf-badge ' . $class . '">' . scholar_h($action) . '</span>';
    }
}
